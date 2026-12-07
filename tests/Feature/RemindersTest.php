<?php

namespace Tests\Feature;

use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RemindersTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 10:00:00');

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        $this->task = $this->user->tasks()->create(['title' => 'Pay bills', 'priority' => 'low']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function url(): string
    {
        return "/tasks/{$this->task->id}/reminders";
    }

    public function test_once_reminder(): void
    {
        $this->post($this->url(), ['kind' => 'once', 'remind_at' => '2026-12-08T09:00'])
            ->assertRedirect("/tasks/{$this->task->id}");

        $r = Reminder::firstOrFail();
        $this->assertSame('2026-12-08 09:00:00', $r->next_at->toDateTimeString());

        $r->markSent(Carbon::parse('2026-12-08 09:00'));
        $this->assertTrue($r->fresh()->isFinished());
        $this->assertSame(1, $r->fresh()->sent_count);
    }

    public function test_once_reminder_must_be_in_the_future(): void
    {
        $this->post($this->url(), ['kind' => 'once', 'remind_at' => '2026-12-06T09:00'])
            ->assertSessionHasErrors('remind_at');
        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_every_reminder_repeats(): void
    {
        $this->post($this->url(), [
            'kind' => 'every', 'every_value' => 2, 'every_unit' => 'day', 'every_from' => '2026-12-07T18:00',
        ]);

        $r = Reminder::firstOrFail();
        $this->assertSame('2026-12-07 18:00:00', $r->next_at->toDateTimeString());

        $r->markSent(Carbon::parse('2026-12-07 18:00'));
        $this->assertSame('2026-12-09 18:00:00', $r->fresh()->next_at->toDateTimeString());

        $r->fresh()->markSent(Carbon::parse('2026-12-09 18:00'));
        $this->assertSame('2026-12-11 18:00:00', $r->fresh()->next_at->toDateTimeString());
    }

    public function test_every_without_start_begins_one_period_from_now(): void
    {
        $this->post($this->url(), ['kind' => 'every', 'every_value' => 3, 'every_unit' => 'hour']);

        $this->assertSame('2026-12-07 13:00:00', Reminder::first()->next_at->toDateTimeString());
    }

    public function test_every_with_start_in_the_past_skips_to_the_next_time(): void
    {
        $this->post($this->url(), [
            'kind' => 'every', 'every_value' => 1, 'every_unit' => 'day', 'every_from' => '2026-12-01T08:00',
        ]);

        $this->assertSame('2026-12-08 08:00:00', Reminder::first()->next_at->toDateTimeString());
    }

    public function test_every_skips_missed_times_instead_of_sending_many(): void
    {
        $this->post($this->url(), ['kind' => 'every', 'every_value' => 1, 'every_unit' => 'hour', 'every_from' => '2026-12-07T11:00']);
        $r = Reminder::firstOrFail();

        // The app was off for a while; sent late at 15:30.
        $r->markSent(Carbon::parse('2026-12-07 15:30'));

        $this->assertSame('2026-12-07 16:00:00', $r->fresh()->next_at->toDateTimeString());
    }

    public function test_in_and_in_reminder(): void
    {
        $this->post($this->url(), [
            'kind' => 'in_and_in',
            'offsets' => [
                ['value' => 1, 'unit' => 'day'],
                ['value' => 2, 'unit' => 'hour'],
                ['value' => '', 'unit' => 'hour'],   // empty row is ignored
            ],
        ]);

        $r = Reminder::firstOrFail();
        $this->assertSame(['2026-12-07 12:00:00', '2026-12-08 10:00:00'], $r->times);
        $this->assertSame('2026-12-07 12:00:00', $r->next_at->toDateTimeString());
        $this->assertStringContainsString('In 1 day and in 2 hours', $r->describe());

        $r->markSent(Carbon::parse('2026-12-07 12:00'));
        $this->assertSame('2026-12-08 10:00:00', $r->fresh()->next_at->toDateTimeString());

        $r->fresh()->markSent(Carbon::parse('2026-12-08 10:00'));
        $this->assertTrue($r->fresh()->isFinished());
        $this->assertSame(2, $r->fresh()->sent_count);
    }

    public function test_in_and_in_needs_at_least_one_time(): void
    {
        $this->post($this->url(), ['kind' => 'in_and_in', 'offsets' => [['value' => '', 'unit' => 'hour']]])
            ->assertSessionHasErrors('offsets');
    }

    public function test_bad_kind_and_bad_unit_are_rejected(): void
    {
        $this->post($this->url(), ['kind' => 'sometimes'])->assertSessionHasErrors('kind');
        $this->post($this->url(), ['kind' => 'every', 'every_value' => 1, 'every_unit' => 'year'])
            ->assertSessionHasErrors('every_unit');
        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_task_page_and_list_show_the_reminder(): void
    {
        $this->post($this->url(), ['kind' => 'once', 'remind_at' => '2026-12-07T12:00']);

        $this->get("/tasks/{$this->task->id}")->assertSee('Once, at Dec 7, 12:00')->assertSee('2 hours from now');
        $this->get('/tasks')->assertSee('2 hours from now');
    }

    public function test_reminder_can_be_removed(): void
    {
        $this->post($this->url(), ['kind' => 'once', 'remind_at' => '2026-12-08T09:00']);
        $r = Reminder::firstOrFail();

        $this->delete("{$this->url()}/{$r->id}")->assertRedirect("/tasks/{$this->task->id}");
        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_reminders_are_deleted_when_task_is_deleted_for_good(): void
    {
        $this->post($this->url(), ['kind' => 'once', 'remind_at' => '2026-12-08T09:00']);

        $this->delete("/tasks/{$this->task->id}");          // to the trash: reminder kept
        $this->assertDatabaseCount('reminders', 1);

        $this->delete("/trash/{$this->task->id}");          // for good: reminder gone
        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_other_users_reminders_are_protected(): void
    {
        $other = User::factory()->create();
        $theirTask = $other->tasks()->create(['title' => 'Theirs', 'priority' => 'low']);
        $theirReminder = $theirTask->reminders()->create(['kind' => 'once', 'remind_at' => now()->addDay(), 'next_at' => now()->addDay()]);

        $this->post("/tasks/{$theirTask->id}/reminders", ['kind' => 'once', 'remind_at' => '2026-12-08T09:00'])->assertNotFound();
        $this->delete("/tasks/{$theirTask->id}/reminders/{$theirReminder->id}")->assertNotFound();
        // Their reminder through MY task's URL must not work either.
        $this->delete("{$this->url()}/{$theirReminder->id}")->assertNotFound();

        $this->assertDatabaseHas('reminders', ['id' => $theirReminder->id]);
    }

    public function test_a_task_has_at_most_ten_reminders(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->post($this->url(), ['kind' => 'every', 'every_value' => $i, 'every_unit' => 'day']);
        }
        $this->post($this->url(), ['kind' => 'every', 'every_value' => 1, 'every_unit' => 'hour'])
            ->assertSessionHasErrors('kind');

        $this->assertDatabaseCount('reminders', 10);
    }
}
