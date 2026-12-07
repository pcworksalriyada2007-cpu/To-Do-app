<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** "To do list" = the old Menu and Have to do in one type. */
class TodoListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function listWith(array $items, array $attrs = []): Task
    {
        $task = $this->user->tasks()->create($attrs + ['type' => 'todo', 'title' => 'Shopping', 'priority' => 'low']);
        foreach ($items as $i => $title) {
            $task->items()->create(['title' => $title, 'position' => $i]);
        }

        return $task;
    }

    private function toggle(Task $task, string $title): void
    {
        $item = $task->items()->where('title', $title)->firstOrFail();
        $this->patch("/tasks/{$task->id}/items/{$item->id}/toggle");
    }

    public function test_a_todo_without_items_works_like_the_old_have_to_do(): void
    {
        $this->post('/tasks', ['type' => 'todo', 'title' => 'Call mom', 'priority' => 'low', 'verb' => 'I open Claude']);
        $task = Task::firstOrFail();

        $this->assertSame(0, $task->items()->count());
        $this->assertNotNull($task->trigger_id);
        $this->get("/tasks/{$task->id}")->assertSee('Mark done')->assertDontSee('Mark whole list done');
    }

    public function test_a_list_can_have_items_and_a_verb_together(): void
    {
        Notification::fake();
        $this->post('/tasks', [
            'type' => 'todo', 'title' => 'Shopping', 'priority' => 'low',
            'verb' => 'I open the shop app', 'items' => "Milk\nBread",
        ]);
        $task = Task::firstOrFail();
        $this->assertSame(2, $task->items()->count());

        auth()->logout();
        $this->get('/hook/'.$task->trigger->token)->assertJson(['sent' => 1]);

        Notification::assertSentTo($this->user, TaskReminder::class,
            fn ($n) => str_contains($n->summary(), 'Because: I open the shop app') && str_contains($n->summary(), 'Left: Milk, Bread'));
    }

    public function test_ticking_the_last_item_marks_the_list_done(): void
    {
        $task = $this->listWith(['Milk', 'Bread']);

        $this->toggle($task, 'Milk');
        $this->assertFalse($task->fresh()->is_done);

        $this->toggle($task, 'Bread');
        $this->assertTrue($task->fresh()->is_done);
        $this->assertNotNull($task->fresh()->done_at);
    }

    public function test_unticking_an_item_opens_the_list_again(): void
    {
        $task = $this->listWith(['Milk', 'Bread']);
        $this->toggle($task, 'Milk');
        $this->toggle($task, 'Bread');

        $this->toggle($task, 'Bread');

        $this->assertFalse($task->fresh()->is_done);
    }

    public function test_list_marked_done_by_hand_stays_done_when_ticking_another_item(): void
    {
        $task = $this->listWith(['Milk', 'Bread', 'Eggs']);
        $this->patch("/tasks/{$task->id}/toggle"); // whole list done, items left
        $this->assertTrue($task->fresh()->is_done);

        $this->toggle($task, 'Milk'); // still one open item: nothing changes

        $this->assertTrue($task->fresh()->is_done);
    }

    public function test_removing_the_last_open_item_finishes_the_list(): void
    {
        $task = $this->listWith(['Milk', 'Bread']);
        $this->toggle($task, 'Milk');

        $bread = $task->items()->where('title', 'Bread')->first();
        $this->delete("/tasks/{$task->id}/items/{$bread->id}");

        $this->assertTrue($task->fresh()->is_done);
    }

    public function test_list_done_by_its_items_follows_after_done_delete_rule(): void
    {
        $task = $this->listWith(['Milk'], ['delete_rule' => 'after_done']);

        $this->toggle($task, 'Milk');
        $this->artisan('tasks:cleanup');

        $this->assertSoftDeleted($task);
    }

    public function test_old_menu_and_have_to_do_tasks_become_todo(): void
    {
        // Simulate rows written before the merge.
        $menu = $this->listWith(['Milk']);
        $have = $this->user->tasks()->create(['title' => 'Old', 'priority' => 'low']);
        $have->reminders()->create(['kind' => 'once', 'next_at' => now()->addDay()]);
        \DB::table('tasks')->where('id', $menu->id)->update(['type' => 'menu']);
        \DB::table('tasks')->where('id', $have->id)->update(['type' => 'have_to_do']);

        $migration = require database_path('migrations/2026_12_07_114154_merge_menu_and_have_to_do_into_todo.php');
        $migration->up();

        $this->assertSame('todo', $menu->fresh()->type);
        $this->assertSame('todo', $have->fresh()->type);
        $this->assertSame(1, $menu->fresh()->items()->count()); // items kept
        $this->assertSame(1, $have->fresh()->reminders()->count()); // reminders kept
    }
}
