<?php

namespace Tests\Feature;

use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DeleteRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 10:00:00');
        Notification::fake();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeTask(array $attrs = []): Task
    {
        return $this->user->tasks()->create($attrs + ['title' => 'Task', 'priority' => 'low']);
    }

    private function cleanup(): void
    {
        $this->artisan('tasks:cleanup')->assertSuccessful();
    }

    // ----- Defaults and validation -----

    public function test_each_type_gets_its_default_delete_rule(): void
    {
        $this->post('/tasks', ['type' => 'todo', 'title' => 'A', 'priority' => 'low']);
        $this->post('/tasks', ['type' => 'blank_sheet', 'title' => 'C', 'priority' => 'low']);

        $this->assertSame(['after_done', null], [Task::firstWhere('title', 'A')->delete_rule, Task::firstWhere('title', 'A')->delete_count]);
        $this->assertSame('once_read', Task::firstWhere('title', 'C')->delete_rule);
    }

    public function test_rule_must_fit_the_type(): void
    {
        // "once read" is for blank sheets only
        $this->post('/tasks', ['type' => 'todo', 'title' => 'A', 'priority' => 'low', 'delete_rule' => 'once_read'])
            ->assertSessionHasErrors('delete_rule');
        // "after done" and "after N reminders" are for to do lists only
        $this->post('/tasks', ['type' => 'blank_sheet', 'title' => 'B', 'priority' => 'low', 'delete_rule' => 'after_done'])
            ->assertSessionHasErrors('delete_rule');
        $this->post('/tasks', ['type' => 'blank_sheet', 'title' => 'B', 'priority' => 'low', 'delete_rule' => 'after_reminders', 'delete_count' => 2])
            ->assertSessionHasErrors('delete_rule');
        $this->assertDatabaseCount('tasks', 0);

        // A to do list can use all of its rules (it took the rules of Menu and Have to do).
        foreach (['after_done', 'never'] as $rule) {
            $this->post('/tasks', ['type' => 'todo', 'title' => $rule, 'priority' => 'low', 'delete_rule' => $rule])->assertSessionHasNoErrors();
        }
        $this->post('/tasks', ['type' => 'todo', 'title' => 'n', 'priority' => 'low', 'delete_rule' => 'after_reminders', 'delete_count' => 3])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tasks', 3);
    }

    public function test_n_is_required_for_counting_rules(): void
    {
        $this->post('/tasks', ['type' => 'blank_sheet', 'title' => 'A', 'priority' => 'low', 'delete_rule' => 'after_readings'])
            ->assertSessionHasErrors('delete_count');
    }

    public function test_timer_on_a_date(): void
    {
        $this->post('/tasks', [
            'type' => 'todo', 'title' => 'A', 'priority' => 'low',
            'delete_rule' => 'timer', 'delete_timer' => 'date', 'delete_on' => '2026-12-10T08:00',
        ]);

        $this->assertSame('2026-12-10 08:00:00', Task::first()->delete_at->toDateTimeString());
    }

    public function test_timer_after_a_period_counts_from_creation(): void
    {
        $this->post('/tasks', [
            'type' => 'todo', 'title' => 'A', 'priority' => 'low',
            'delete_rule' => 'timer', 'delete_timer' => 'period', 'delete_after_value' => 3, 'delete_after_unit' => 'day',
        ]);
        $task = Task::first();
        $this->assertSame('2026-12-10 10:00:00', $task->delete_at->toDateTimeString());

        // Editing two days later still counts from creation.
        Carbon::setTestNow('2026-12-09 10:00:00');
        $this->put("/tasks/{$task->id}", [
            'title' => 'A', 'priority' => 'low',
            'delete_rule' => 'timer', 'delete_timer' => 'period', 'delete_after_value' => 4, 'delete_after_unit' => 'day',
        ]);
        $this->assertSame('2026-12-11 10:00:00', $task->fresh()->delete_at->toDateTimeString());
    }

    public function test_timer_date_must_be_in_the_future(): void
    {
        $this->post('/tasks', [
            'type' => 'todo', 'title' => 'A', 'priority' => 'low',
            'delete_rule' => 'timer', 'delete_timer' => 'date', 'delete_on' => '2026-12-01T08:00',
        ])->assertSessionHasErrors('delete_on');
    }

    public function test_editing_without_delete_rule_keeps_it(): void
    {
        $task = $this->makeTask(['type' => 'blank_sheet', 'delete_rule' => 'after_readings', 'delete_count' => 3]);

        $this->put("/tasks/{$task->id}", ['title' => 'New', 'priority' => 'low']);

        $this->assertSame(['after_readings', 3], [$task->fresh()->delete_rule, $task->fresh()->delete_count]);
    }

    // ----- Each rule -----

    public function test_have_to_do_after_done(): void
    {
        $task = $this->makeTask(['delete_rule' => 'after_done']);

        $this->cleanup();
        $this->assertNotSoftDeleted($task);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->cleanup();
        $this->assertSoftDeleted($task);
        $this->assertTrue(Task::withTrashed()->find($task->id)->auto_deleted);
    }

    public function test_timer(): void
    {
        $task = $this->makeTask(['delete_rule' => 'timer', 'delete_at' => '2026-12-07 12:00:00']);

        $this->cleanup();
        $this->assertNotSoftDeleted($task);

        Carbon::setTestNow('2026-12-07 12:00:00');
        $this->cleanup();
        $this->assertSoftDeleted($task);
    }

    public function test_menu_after_n_reminders(): void
    {
        $task = $this->makeTask(['type' => 'todo', 'delete_rule' => 'after_reminders', 'delete_count' => 2]);
        $task->reminders()->create(['kind' => 'every', 'every_value' => 1, 'every_unit' => 'hour',
            'remind_at' => now(), 'next_at' => now()]);

        $this->artisan('reminders:send');
        $this->cleanup();
        $this->assertSame(1, $task->fresh()->reminded_count);
        $this->assertNotSoftDeleted($task);

        Carbon::setTestNow('2026-12-07 11:00:00');
        $this->artisan('reminders:send');
        $this->cleanup();
        $this->assertSoftDeleted($task);

        // No more reminders for a task in the trash.
        Carbon::setTestNow('2026-12-07 12:00:00');
        $this->artisan('reminders:send')->expectsOutputToContain('Reminders sent: 0');
    }

    public function test_blank_sheet_once_read(): void
    {
        $task = $this->makeTask(['type' => 'blank_sheet', 'delete_rule' => 'once_read']);

        $this->get('/tasks');                          // the list is not reading
        $this->get("/tasks/{$task->id}/edit");         // editing is not reading
        $this->cleanup();
        $this->assertNotSoftDeleted($task);

        $this->get("/tasks/{$task->id}")->assertOk();  // reading it shows it normally
        $this->cleanup();
        $this->assertSoftDeleted($task);
    }

    public function test_blank_sheet_after_n_readings(): void
    {
        $task = $this->makeTask(['type' => 'blank_sheet', 'delete_rule' => 'after_readings', 'delete_count' => 3]);

        $this->get("/tasks/{$task->id}");
        $this->get("/tasks/{$task->id}");
        $this->cleanup();
        $this->assertNotSoftDeleted($task);
        $this->get("/tasks/{$task->id}")->assertSee('read 3 times');

        $this->get("/tasks/{$task->id}");
        $this->cleanup();
        $this->assertSoftDeleted($task);
    }

    public function test_never_keeps_the_task(): void
    {
        $task = $this->makeTask(['delete_rule' => 'never', 'is_done' => true]);
        $task->forceFill(['read_count' => 99, 'reminded_count' => 99])->save();

        $this->cleanup();

        $this->assertNotSoftDeleted($task);
    }

    // ----- Trash -----

    public function test_deleting_moves_to_trash_and_trash_lists_it(): void
    {
        $task = $this->makeTask(['title' => 'Old plan']);

        $this->delete("/tasks/{$task->id}");

        $this->get('/tasks')->assertDontSee('Old plan');
        $this->get('/trash')->assertOk()->assertSee('Old plan')->assertSee('Deleted by you');
        $this->get("/tasks/{$task->id}")->assertNotFound();
    }

    public function test_restore_by_hand_deleted_task(): void
    {
        $task = $this->makeTask(['title' => 'Old plan', 'delete_rule' => 'after_done']);
        $this->delete("/tasks/{$task->id}");

        $this->patch("/trash/{$task->id}/restore")->assertRedirect("/tasks/{$task->id}");

        $this->assertNotSoftDeleted($task);
        $this->assertSame('after_done', $task->fresh()->delete_rule); // rule kept
    }

    public function test_restore_auto_deleted_task_turns_auto_delete_off(): void
    {
        $task = $this->makeTask(['delete_rule' => 'after_done', 'is_done' => true]);
        $this->cleanup();
        $this->assertSoftDeleted($task);

        $this->patch("/trash/{$task->id}/restore");
        $this->cleanup();

        $this->assertNotSoftDeleted($task); // not sent straight back to the trash
        $this->assertSame('never', $task->fresh()->delete_rule);
    }

    public function test_restore_moves_missed_reminders_forward(): void
    {
        $task = $this->makeTask();
        $reminder = $task->reminders()->create(['kind' => 'every', 'every_value' => 1, 'every_unit' => 'day',
            'remind_at' => '2026-12-07 12:00:00', 'next_at' => '2026-12-07 12:00:00']);
        $this->delete("/tasks/{$task->id}");

        Carbon::setTestNow('2026-12-09 09:00:00');
        $this->patch("/trash/{$task->id}/restore");

        $this->assertSame('2026-12-09 12:00:00', $reminder->fresh()->next_at->toDateTimeString());
    }

    public function test_delete_for_good(): void
    {
        $task = $this->makeTask(['type' => 'todo']);
        $task->items()->create(['title' => 'Milk']);
        $this->delete("/tasks/{$task->id}");

        $this->delete("/trash/{$task->id}")->assertRedirect('/trash');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->assertDatabaseCount('task_items', 0);
    }

    public function test_only_trashed_tasks_can_be_restored_or_deleted_for_good(): void
    {
        $task = $this->makeTask();

        $this->patch("/trash/{$task->id}/restore")->assertNotFound();
        $this->delete("/trash/{$task->id}")->assertNotFound();
        $this->assertNotSoftDeleted($task);
    }

    public function test_trash_is_emptied_after_seven_days(): void
    {
        $task = $this->makeTask();
        $this->delete("/tasks/{$task->id}");

        Carbon::setTestNow('2026-12-14 09:59:00');
        $this->cleanup();
        $this->assertSoftDeleted($task);

        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->cleanup();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_other_users_trash_is_protected(): void
    {
        $other = User::factory()->create();
        $theirs = $other->tasks()->create(['title' => 'Their secret', 'priority' => 'low']);
        $theirs->delete();

        $this->get('/trash')->assertDontSee('Their secret');
        $this->patch("/trash/{$theirs->id}/restore")->assertNotFound();
        $this->delete("/trash/{$theirs->id}")->assertNotFound();
        $this->assertSoftDeleted($theirs);
    }

    public function test_cleanup_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command ?? '', 'tasks:cleanup'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
    }
}
