<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** The reminder for a task: push notification and/or email. Sent in the background (queue). */
class TaskReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task, public ?string $reason = null)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $channels = [];

        if ($notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }
        if ($notifiable->email_reminders ?? true) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /** Short text for the notification body. */
    public function summary(): string
    {
        $task = $this->task;
        $parts = [];

        if ($this->reason) {
            $parts[] = $this->reason;
        } elseif ($task->isTodo() && $task->verb) {
            $parts[] = 'When: '.$task->verb;
        }

        if ($task->items()->exists()) {
            $left = $task->items()->where('is_done', false)->pluck('title');
            $parts[] = $left->isEmpty() ? 'All items are done.' : 'Left: '.$left->take(5)->join(', ').($left->count() > 5 ? ' …' : '');
        }

        if ($task->description) {
            $parts[] = Str::limit($task->description, 100);
        }

        if ($task->done_mode === Task::DONE_AFTER_REMIND) {
            $parts[] = '(Marked as done.)';
        }

        return implode("\n", $parts) ?: $task->typeName();
    }

    public function toWebPush(object $notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('Reminder: '.$this->task->title)
            ->body($this->summary())
            ->icon(asset('icons/icon-192.png'))
            ->badge(asset('icons/badge-72.png'))
            ->tag('task-'.$this->task->id) // a new reminder for the same task replaces the old one
            ->data(['url' => route('tasks.show', $this->task)])
            ->options(['TTL' => 6 * 60 * 60]); // try for up to 6 hours if the phone is offline
    }

    public function toMail(object $notifiable): MailMessage
    {
        $task = $this->task;

        $mail = (new MailMessage)
            ->subject('Reminder: '.$task->title)
            ->greeting('Hi '.$notifiable->name.',')
            ->line('This is your reminder for: **'.$task->title.'** ('.$task->typeName().')');

        if ($this->reason) {
            $mail->line($this->reason);
        } elseif ($task->isTodo() && $task->verb) {
            $mail->line('When: '.$task->verb);
        }

        if ($task->items()->exists()) {
            $left = $task->items()->where('is_done', false)->pluck('title');
            $mail->line($left->isEmpty()
                ? 'All items are done.'
                : 'Items left: '.$left->take(10)->join(', ').($left->count() > 10 ? ' …' : ''));
        }

        if ($task->description) {
            $mail->line(Str::limit($task->description, 300));
        }

        if ($task->due_date) {
            $mail->line('Due: '.$task->due_date->format('D M j, Y'));
        }

        $mail->action('Open task', route('tasks.show', $task));

        if ($task->done_mode === Task::DONE_AFTER_REMIND) {
            $mail->line('This task is now marked as done ("After remind").');
        } elseif ($task->done_mode === Task::DONE_ON_SEE) {
            $mail->line('Opening the task will mark it as done ("When I see it").');
        }

        return $mail;
    }
}
