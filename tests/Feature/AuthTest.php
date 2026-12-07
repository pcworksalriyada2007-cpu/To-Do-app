<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $this->post('/register', [
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/tasks');

        $this->assertAuthenticated();
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect('/tasks');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_only_see_their_own_tasks(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $task = $owner->tasks()->create(['title' => 'Secret plan', 'priority' => 'low']);

        $this->actingAs($other);

        $this->get('/tasks')->assertDontSee('Secret plan');
        $this->get("/tasks/{$task->id}/edit")->assertNotFound();
        $this->put("/tasks/{$task->id}", ['title' => 'Hacked', 'priority' => 'low'])->assertNotFound();
        $this->patch("/tasks/{$task->id}/toggle")->assertNotFound();
        $this->delete("/tasks/{$task->id}")->assertNotFound();

        $this->assertSame('Secret plan', $task->fresh()->title);
    }
}
