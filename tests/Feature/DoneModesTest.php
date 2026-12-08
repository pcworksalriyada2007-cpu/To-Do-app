<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoneModesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function makeTask(array $attrs = []): Task
    {
        return $this->user->tasks()->create($attrs + ['title' => 'Task', 'priority' => 'low']);
    }

    public function test_each_type_gets_its_default_done_mode(): void
    {
        foreach (['todo' => 'on_click', 'todo' => 'on_click', 'blank_sheet' => 'on_see'] as $type => $mode) {
            $this->post('/tasks', ['type' => $type, 'title' => $type, 'priority' => 'low']);
            $this->assertSame($mode, Task::where('type', $type)->value('done_mode'), $type);
        }
    }

    public function test_user_can_choose_the_done_mode(): void
    {
        $this->post('/tasks', ['type' => 'todo', 'title' => 'Call mom', 'priority' => 'low', 'done_mode' => 'after_remind']);
        $this->assertSame('after_remind', Task::first()->done_mode);

        $this->post('/tasks', ['type' => 'todo', 'title' => 'Bad', 'priority' => 'low', 'done_mode' => 'magic'])
            ->assertSessionHasErrors('done_mode');
    }

    public function test_editing_without_done_mode_keeps_the_current_one(): void
    {
        $task = $this->makeTask(['done_mode' => 'on_see']);

        $this->put("/tasks/{$task->id}", ['title' => 'New title', 'priority' => 'low']);

        $this->assertSame('on_see', $task->fresh()->done_mode);
    }

    public function test_when_i_see_it_marks_done_on_opening_the_task(): void
    {
        $task = $this->makeTask(['type' => 'blank_sheet', 'done_mode' => 'on_see']);

        $this->get("/tasks/{$task->id}")->assertOk()->assertSee('Marked as done because you opened it');

        $task->refresh();
        $this->assertTrue($task->is_done);
        $this->assertNotNull($task->done_at);

        // Opening it again does not show the message again.
        $this->get("/tasks/{$task->id}")->assertDontSee('Marked as done because you opened it');
    }

    public function test_seeing_the_list_or_edit_page_does_not_count_as_seeing(): void
    {
        $task = $this->makeTask(['done_mode' => 'on_see']);

        $this->get('/tasks')->assertOk();
        $this->get("/tasks/{$task->id}/edit")->assertOk();

        $this->assertFalse($task->fresh()->is_done);
    }

    public function test_when_i_click_is_not_done_by_opening(): void
    {
        $task = $this->makeTask(['done_mode' => 'on_click']);

        $this->get("/tasks/{$task->id}")->assertOk();
        $this->assertFalse($task->fresh()->is_done);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertTrue($task->fresh()->is_done);
    }

    public function test_after_remind_is_done_when_reminded(): void
    {
        $task = $this->makeTask(['done_mode' => 'after_remind']);

        $this->get("/tasks/{$task->id}");
        $this->assertFalse($task->fresh()->is_done);

        $task->markReminded();
        $this->assertTrue($task->fresh()->is_done);

        // Other ways are not affected by reminders.
        $other = $this->makeTask(['done_mode' => 'on_click']);
        $other->markReminded();
        $this->assertFalse($other->fresh()->is_done);
    }

    public function test_done_at_is_set_and_cleared(): void
    {
        $task = $this->makeTask();

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertNotNull($task->fresh()->done_at);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertNull($task->fresh()->done_at);
    }

    public function test_any_task_can_still_be_marked_done_by_click(): void
    {
        $task = $this->makeTask(['done_mode' => 'after_remind']);

        $this->patch("/tasks/{$task->id}/toggle");

        $this->assertTrue($task->fresh()->is_done);
    }
    public function test_mark_as_not_done_works_for_when_i_see_it(): void
    {
        $task = $this->makeTask(['done_mode' => 'on_see']);
        $this->get("/tasks/{$task->id}");
        $this->assertTrue($task->fresh()->is_done);
        $reads = $task->fresh()->read_count;

        // Press "Mark as not done" on the task page: back on the same page, it stays open.
        $this->from("/tasks/{$task->id}")->patch("/tasks/{$task->id}/toggle")
            ->assertRedirect("/tasks/{$task->id}")
            ->assertSessionHas('status');
        $this->get("/tasks/{$task->id}")->assertOk()->assertSee('Not done yet');
        $this->assertFalse($task->fresh()->is_done);
        $this->assertSame($reads, $task->fresh()->read_count); // not counted as a new reading

        // Opening it again later is a real visit: done again.
        $this->get("/tasks/{$task->id}");
        $this->assertTrue($task->fresh()->is_done);
    }
}
