<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_to_tasks(): void
    {
        $this->get('/')->assertRedirect('/tasks');
    }

    public function test_tasks_can_be_listed_created_updated_and_deleted(): void
    {
        $this->get('/tasks')->assertOk()->assertSee('No tasks yet');

        $this->post('/tasks', ['title' => 'Buy milk', 'priority' => 'high', 'due_date' => '2026-12-31'])
            ->assertRedirect('/tasks');
        $task = Task::firstOrFail();
        $this->get('/tasks')->assertSee('Buy milk');

        $this->put("/tasks/{$task->id}", ['title' => 'Buy bread', 'priority' => 'low', 'is_done' => '1'])
            ->assertRedirect('/tasks');
        $this->assertTrue($task->fresh()->is_done);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertFalse($task->fresh()->is_done);

        $this->delete("/tasks/{$task->id}")->assertRedirect('/tasks');
        $this->assertDatabaseCount('tasks', 0);
    }
}
