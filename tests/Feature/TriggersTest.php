<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\Trigger;
use App\Models\User;
use App\Notifications\TaskReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TriggersTest extends TestCase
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

    private function createHaveToDo(string $title, string $verb, array $extra = []): Task
    {
        $this->post('/tasks', $extra + ['type' => 'have_to_do', 'title' => $title, 'priority' => 'low', 'verb' => $verb]);

        return Task::where('title', $title)->firstOrFail();
    }

    // ----- Making triggers -----

    public function test_a_verb_makes_a_trigger_with_a_secret_link(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude');

        $trigger = $task->trigger;
        $this->assertNotNull($trigger);
        $this->assertSame('I open Claude', $trigger->name);
        $this->assertSame(40, strlen($trigger->token));
        $this->assertStringEndsWith('/hook/'.$trigger->token, $trigger->url());
    }

    public function test_same_verb_shares_one_trigger(): void
    {
        $a = $this->createHaveToDo('A', 'I open Claude');
        $b = $this->createHaveToDo('B', '  i open CLAUDE! ');

        $this->assertSame($a->trigger_id, $b->trigger_id);
        $this->assertDatabaseCount('triggers', 1);
    }

    public function test_this_app_verb_needs_no_trigger(): void
    {
        $task = $this->createHaveToDo('Drink water', 'I open this app');

        $this->assertNull($task->trigger_id);
        $this->assertTrue($task->verbIsThisApp());
    }

    public function test_changing_or_clearing_the_verb_updates_the_link(): void
    {
        $task = $this->createHaveToDo('A', 'I open Claude');

        $this->put("/tasks/{$task->id}", ['title' => 'A', 'priority' => 'low', 'verb' => 'I open WhatsApp']);
        $this->assertSame('I open WhatsApp', $task->fresh()->trigger->name);

        $this->put("/tasks/{$task->id}", ['title' => 'A', 'priority' => 'low', 'verb' => '']);
        $this->assertNull($task->fresh()->trigger_id);
    }

    public function test_each_user_has_their_own_triggers(): void
    {
        $mine = $this->createHaveToDo('Mine', 'I open Claude');

        $other = User::factory()->create();
        $theirs = $other->tasks()->create(['type' => 'have_to_do', 'title' => 'Theirs', 'priority' => 'low', 'verb' => 'I open Claude']);
        $theirs->syncTrigger();

        $this->assertNotSame($mine->trigger_id, $theirs->fresh()->trigger_id);
    }

    // ----- The phone link -----

    public function test_link_sends_reminders_for_open_tasks_of_the_trigger(): void
    {
        $a = $this->createHaveToDo('Check messages', 'I open Claude');
        $b = $this->createHaveToDo('Ask about plan', 'I open Claude');
        $done = $this->createHaveToDo('Old one', 'I open Claude');
        $done->update(['is_done' => true]);
        $otherVerb = $this->createHaveToDo('Other', 'I open WhatsApp');

        auth()->logout(); // the phone is not logged in
        $this->get('/hook/'.$a->trigger->token)->assertOk()->assertJson(['ok' => true, 'sent' => 2]);

        Notification::assertSentToTimes($this->user, TaskReminder::class, 2);
        Notification::assertSentTo($this->user, TaskReminder::class,
            fn ($n) => $n->task->is($a) && $n->reason === 'Because: I open Claude');
        Notification::assertNotSentTo($this->user, TaskReminder::class, fn ($n) => $n->task->is($otherVerb) || $n->task->is($done));
        $this->assertSame(1, $a->fresh()->reminded_count);
    }

    public function test_link_has_a_cooldown(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude');
        $url = '/hook/'.$task->trigger->token;

        $this->get($url)->assertJson(['sent' => 1]);
        Carbon::setTestNow('2026-12-07 10:09:00');
        $this->get($url)->assertJson(['sent' => 0, 'message' => 'Already reminded in the last 10 minutes.']);
        Carbon::setTestNow('2026-12-07 10:10:01');
        $this->get($url)->assertJson(['sent' => 1]);

        Notification::assertSentToTimes($this->user, TaskReminder::class, 2);
    }

    public function test_after_remind_task_is_done_after_the_link(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude', ['done_mode' => 'after_remind']);

        $this->get('/hook/'.$task->trigger->token);

        $this->assertTrue($task->fresh()->is_done);
    }

    public function test_unknown_link_is_404_and_tasks_in_trash_are_skipped(): void
    {
        $this->get('/hook/not-a-real-token')->assertNotFound()->assertJson(['ok' => false]);

        $task = $this->createHaveToDo('Check messages', 'I open Claude');
        $token = $task->trigger->token;
        $this->delete("/tasks/{$task->id}");

        $this->get('/hook/'.$token)->assertJson(['sent' => 0]);
        Notification::assertNothingSent();
    }

    // ----- "I open this app" -----

    public function test_this_app_tasks_show_at_the_top_when_opening_the_list(): void
    {
        $this->createHaveToDo('Drink water', 'I open this app');
        $this->createHaveToDo('Unrelated', 'I open Claude');

        $this->get('/tasks')->assertOk()
            ->assertSee('You opened the app')
            ->assertSeeInOrder(['You opened the app', 'Drink water', 'All']);

        $this->assertSame(1, Task::firstWhere('title', 'Drink water')->reminded_count);
    }

    public function test_this_app_after_remind_is_marked_done_once_shown(): void
    {
        $task = $this->createHaveToDo('Drink water', 'I open the app', ['done_mode' => 'after_remind']);

        $this->get('/tasks')->assertSee('marked done: after remind');
        $this->assertTrue($task->fresh()->is_done);

        $this->get('/tasks')->assertDontSee('You opened the app'); // done tasks don't show again
    }

    // ----- Triggers page -----

    public function test_triggers_page_lists_links(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude');

        $this->get('/triggers')->assertOk()
            ->assertSee('When I open Claude')
            ->assertSee($task->trigger->url())
            ->assertSee('1 open / 1 task');
    }

    public function test_test_button_ignores_cooldown(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude');
        $this->get('/hook/'.$task->trigger->token);

        $this->post("/triggers/{$task->trigger_id}/test")->assertSessionHas('status', 'Test done: 1 reminder sent.');

        Notification::assertSentToTimes($this->user, TaskReminder::class, 2);
    }

    public function test_new_link_replaces_the_old_one(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude');
        $old = $task->trigger->token;

        $this->post("/triggers/{$task->trigger_id}/regenerate");

        $this->get('/hook/'.$old)->assertNotFound();
        $this->get('/hook/'.$task->trigger->fresh()->token)->assertOk();
    }

    public function test_only_unused_triggers_can_be_deleted(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude');
        $id = $task->trigger_id;

        $this->delete("/triggers/{$id}")->assertStatus(422);

        $this->put("/tasks/{$task->id}", ['title' => 'x', 'priority' => 'low', 'verb' => '']);
        $this->delete("/triggers/{$id}")->assertRedirect();
        $this->assertDatabaseCount('triggers', 0);
    }

    public function test_other_users_triggers_are_protected(): void
    {
        $other = User::factory()->create();
        $theirTask = $other->tasks()->create(['type' => 'have_to_do', 'title' => 'Theirs', 'priority' => 'low', 'verb' => 'I open Secret']);
        $theirTask->syncTrigger();
        $trigger = $theirTask->fresh()->trigger;

        $this->get('/triggers')->assertDontSee('I open Secret')->assertDontSee($trigger->token);
        $this->post("/triggers/{$trigger->id}/test")->assertNotFound();
        $this->post("/triggers/{$trigger->id}/regenerate")->assertNotFound();
        $this->delete("/triggers/{$trigger->id}")->assertNotFound();
        Notification::assertNothingSent();
    }

    public function test_token_is_hidden_from_json(): void
    {
        $task = $this->createHaveToDo('Check messages', 'I open Claude');

        $this->assertArrayNotHasKey('token', $task->trigger->toArray());
    }
}
