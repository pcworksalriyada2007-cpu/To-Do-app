<?php

namespace Tests\Feature;

use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendRemindersTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 10:00:00');
        Notification::fake();
        $this->user = User::factory()->create(['name' => 'Ammar']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function taskWithReminder(array $task = [], array $reminder = []): array
    {
        $t = $this->user->tasks()->create($task + ['title' => 'Pay bills', 'priority' => 'low']);
        $at = Carbon::parse('2026-12-07 10:00');
        $r = $t->reminders()->create($reminder + ['kind' => 'once', 'remind_at' => $at, 'next_at' => $at]);

        return [$t, $r];
    }

    public function test_due_reminder_is_sent_by_email(): void
    {
        [$task, $reminder] = $this->taskWithReminder();

        $this->artisan('reminders:send')->expectsOutputToContain('Reminders sent: 1')->assertSuccessful();

        Notification::assertSentTo($this->user, TaskReminder::class, fn ($n) => $n->task->is($task));
        $this->assertSame(1, $reminder->fresh()->sent_count);
        $this->assertTrue($reminder->fresh()->isFinished());
    }

    public function test_reminder_not_due_yet_is_not_sent(): void
    {
        $at = Carbon::parse('2026-12-07 10:01');
        $this->taskWithReminder([], ['remind_at' => $at, 'next_at' => $at]);

        $this->artisan('reminders:send')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_reminder_is_not_sent_twice(): void
    {
        $this->taskWithReminder();

        $this->artisan('reminders:send');
        $this->artisan('reminders:send');

        Notification::assertSentToTimes($this->user, TaskReminder::class, 1);
    }

    public function test_every_reminder_is_sent_again_next_time(): void
    {
        $at = Carbon::parse('2026-12-07 10:00');
        [, $reminder] = $this->taskWithReminder([], [
            'kind' => 'every', 'every_value' => 1, 'every_unit' => 'hour', 'remind_at' => $at, 'next_at' => $at,
        ]);

        $this->artisan('reminders:send');
        $this->assertSame('2026-12-07 11:00:00', $reminder->fresh()->next_at->toDateTimeString());

        Carbon::setTestNow('2026-12-07 11:00:00');
        $this->artisan('reminders:send');

        Notification::assertSentToTimes($this->user, TaskReminder::class, 2);
        $this->assertSame(2, $reminder->fresh()->sent_count);
    }

    public function test_done_tasks_are_skipped_but_move_forward(): void
    {
        $at = Carbon::parse('2026-12-07 10:00');
        [, $reminder] = $this->taskWithReminder(['is_done' => true], [
            'kind' => 'every', 'every_value' => 1, 'every_unit' => 'day', 'remind_at' => $at, 'next_at' => $at,
        ]);

        $this->artisan('reminders:send')->expectsOutputToContain('skipped (task done): 1');

        Notification::assertNothingSent();
        $this->assertSame(0, $reminder->fresh()->sent_count);
        $this->assertSame('2026-12-08 10:00:00', $reminder->fresh()->next_at->toDateTimeString());
    }

    public function test_after_remind_task_becomes_done_when_sent(): void
    {
        [$task] = $this->taskWithReminder(['done_mode' => Task::DONE_AFTER_REMIND]);
        [$other] = $this->taskWithReminder(['title' => 'Other', 'done_mode' => Task::DONE_ON_CLICK]);

        $this->artisan('reminders:send');

        $this->assertTrue($task->fresh()->is_done);
        $this->assertFalse($other->fresh()->is_done);
    }

    public function test_each_user_gets_only_their_own_reminders(): void
    {
        $other = User::factory()->create();
        $theirTask = $other->tasks()->create(['title' => 'Theirs', 'priority' => 'low']);
        $theirTask->reminders()->create(['kind' => 'once', 'remind_at' => now(), 'next_at' => now()]);

        $this->artisan('reminders:send');

        Notification::assertSentTo($other, TaskReminder::class, fn ($n) => $n->task->is($theirTask));
        Notification::assertNotSentTo($this->user, TaskReminder::class);
    }

    public function test_email_content(): void
    {
        $task = $this->user->tasks()->create([
            'type' => 'menu', 'title' => 'Shopping', 'priority' => 'low', 'done_mode' => 'after_remind',
        ]);
        $task->items()->create(['title' => 'Milk']);
        $task->items()->create(['title' => 'Bread', 'is_done' => true]);

        $mail = (new TaskReminder($task))->toMail($this->user);
        $text = implode("\n", array_merge($mail->introLines, $mail->outroLines));

        $this->assertSame('Reminder: Shopping', $mail->subject);
        $this->assertStringContainsString('Items left: Milk', $text);
        $this->assertStringNotContainsString('Bread', $text);
        $this->assertStringContainsString('marked as done', $text);
        $this->assertSame(route('tasks.show', $task), $mail->actionUrl);
    }

    public function test_reminder_email_is_queued(): void
    {
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, new TaskReminder(new Task()));
    }

    public function test_command_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command ?? '', 'reminders:send'));

        $this->assertNotNull($event, 'reminders:send is not scheduled');
        $this->assertSame('* * * * *', $event->expression);
    }
}
