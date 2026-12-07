<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_to_tasks(): void
    {
        $this->get('/')->assertRedirect('/tasks');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/tasks')->assertRedirect('/login');
    }

    public function test_tasks_can_be_listed_created_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/tasks')->assertOk()->assertSee('No tasks here yet');

        $this->post('/tasks', ['type' => 'have_to_do', 'title' => 'Buy milk', 'priority' => 'high', 'due_date' => '2026-12-31'])
            ->assertRedirect('/tasks');
        $task = Task::firstOrFail();
        $this->get('/tasks')->assertSee('Buy milk');

        $this->put("/tasks/{$task->id}", ['title' => 'Buy bread', 'priority' => 'low', 'is_done' => '1'])
            ->assertRedirect("/tasks/{$task->id}");
        $this->assertTrue($task->fresh()->is_done);

        $this->patch("/tasks/{$task->id}/toggle");
        $this->assertFalse($task->fresh()->is_done);

        $this->delete("/tasks/{$task->id}")->assertRedirect('/tasks');
        $this->assertSoftDeleted($task); // moved to the trash
        $this->get('/tasks')->assertDontSee('Buy bread');
    }
}
