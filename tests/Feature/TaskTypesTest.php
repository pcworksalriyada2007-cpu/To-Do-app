<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTypesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_create_page_shows_the_two_types(): void
    {
        $this->get('/tasks/create')->assertOk()
            ->assertSee('To do list')->assertSee('Blank sheet')
            ->assertDontSee('value="menu"', false)->assertDontSee('value="have_to_do"', false);
    }

    public function test_menu_is_created_with_items_one_per_line(): void
    {
        $this->post('/tasks', [
            'type' => 'todo', 'title' => 'Shopping', 'priority' => 'medium',
            'items' => "Milk\r\n\r\nBread\n  Eggs  ",
        ])->assertRedirect('/tasks');

        $task = Task::firstOrFail();
        $this->assertTrue($task->isTodo());
        $this->assertSame(['Milk', 'Bread', 'Eggs'], $task->items->pluck('title')->all());

        $this->get('/tasks')->assertSee('0 / 3 items done');
    }

    public function test_have_to_do_keeps_its_verb_but_other_types_do_not(): void
    {
        $this->post('/tasks', [
            'type' => 'todo', 'title' => 'Read news', 'priority' => 'low',
            'verb' => 'I open Claude on my phone',
        ]);
        $this->post('/tasks', [
            'type' => 'blank_sheet', 'title' => 'Idea', 'priority' => 'low',
            'verb' => 'should be ignored', 'description' => 'Read this later',
        ]);

        $this->assertSame('I open Claude on my phone', Task::where('type', 'todo')->value('verb'));
        $this->assertNull(Task::where('type', 'blank_sheet')->value('verb'));
        $this->get('/tasks')->assertSee('When: I open Claude on my phone');
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->post('/tasks', ['type' => 'party', 'title' => 'X', 'priority' => 'low'])
            ->assertSessionHasErrors('type');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_type_cannot_be_changed_after_creation(): void
    {
        $task = $this->user->tasks()->create(['type' => 'blank_sheet', 'title' => 'Note', 'priority' => 'low']);

        $this->put("/tasks/{$task->id}", ['type' => 'todo', 'title' => 'Note 2', 'priority' => 'low']);

        $this->assertSame('blank_sheet', $task->fresh()->type);
        $this->assertSame('Note 2', $task->fresh()->title);
    }

    public function test_list_can_be_filtered_by_type(): void
    {
        $this->user->tasks()->create(['type' => 'todo', 'title' => 'Groceries', 'priority' => 'low']);
        $this->user->tasks()->create(['type' => 'blank_sheet', 'title' => 'Book idea', 'priority' => 'low']);

        $this->get('/tasks?type=todo')->assertSee('Groceries')->assertDontSee('Book idea');
        $this->get('/tasks?type=blank_sheet')->assertSee('Book idea')->assertDontSee('Groceries');
        $this->get('/tasks?type=nonsense')->assertSee('Groceries')->assertSee('Book idea');
    }

    public function test_menu_items_can_be_added_toggled_and_removed(): void
    {
        $task = $this->user->tasks()->create(['type' => 'todo', 'title' => 'Trip', 'priority' => 'low']);

        $this->post("/tasks/{$task->id}/items", ['title' => 'Passport'])->assertRedirect("/tasks/{$task->id}");
        $item = $task->items()->firstOrFail();

        $this->patch("/tasks/{$task->id}/items/{$item->id}/toggle");
        $this->assertTrue($item->fresh()->is_done);

        $this->get("/tasks/{$task->id}")->assertSee('Passport')->assertSee('1 / 1 done');

        $this->delete("/tasks/{$task->id}/items/{$item->id}");
        $this->assertDatabaseCount('task_items', 0);
    }

    public function test_whole_menu_can_be_marked_done_with_items_left(): void
    {
        $task = $this->user->tasks()->create(['type' => 'todo', 'title' => 'Trip', 'priority' => 'low']);
        $task->items()->create(['title' => 'Passport']);

        $this->patch("/tasks/{$task->id}/toggle");

        $this->assertTrue($task->fresh()->is_done);
        $this->assertFalse($task->items()->first()->is_done);
    }

    public function test_items_cannot_be_added_to_non_menu_tasks(): void
    {
        $task = $this->user->tasks()->create(['type' => 'blank_sheet', 'title' => 'Note', 'priority' => 'low']);

        $this->post("/tasks/{$task->id}/items", ['title' => 'X'])->assertNotFound();
    }

    public function test_items_of_other_users_are_protected(): void
    {
        $other = User::factory()->create();
        $theirTask = $other->tasks()->create(['type' => 'todo', 'title' => 'Theirs', 'priority' => 'low']);
        $theirItem = $theirTask->items()->create(['title' => 'Secret']);
        $myTask = $this->user->tasks()->create(['type' => 'todo', 'title' => 'Mine', 'priority' => 'low']);

        $this->post("/tasks/{$theirTask->id}/items", ['title' => 'X'])->assertNotFound();
        $this->patch("/tasks/{$theirTask->id}/items/{$theirItem->id}/toggle")->assertNotFound();
        // Their item through MY task's URL must not work either.
        $this->patch("/tasks/{$myTask->id}/items/{$theirItem->id}/toggle")->assertNotFound();
        $this->delete("/tasks/{$myTask->id}/items/{$theirItem->id}")->assertNotFound();

        $this->assertFalse($theirItem->fresh()->is_done);
        $this->assertDatabaseHas('task_items', ['id' => $theirItem->id]);
    }
}
