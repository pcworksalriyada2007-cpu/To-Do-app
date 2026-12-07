<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** The reminder email for a task. Sent in the background (queue). */
class TaskReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task, public ?string $reason = null)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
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
        } elseif ($task->isHaveToDo() && $task->verb) {
            $mail->line('When: '.$task->verb);
        }

        if ($task->isMenu()) {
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
