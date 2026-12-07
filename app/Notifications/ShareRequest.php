<?php

namespace App\Notifications;

use App\Models\Share;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email to a contact: "Ammar asked you to remind them: …" */
class ShareRequest extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Share $share)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $task = $this->share->task;
        $owner = $task->user->name;

        $mail = (new MailMessage)
            ->subject("{$owner} asked you to remind them: {$task->title}")
            ->greeting('Hi '.$this->share->contact->name.',')
            ->line("{$owner} uses the To Do app and asked you to remind them about:")
            ->line('**'.$task->title.'**');

        if ($task->isHaveToDo() && $task->verb && ! $task->verbIsThisApp()) {
            $mail->line('When: '.$task->verb);
        }
        if ($task->due_date) {
            $mail->line('Due: '.$task->due_date->format('D M j, Y'));
        }

        return $mail
            ->action('See the task', $this->share->url())
            ->line('The page shows whether it is done yet, so you know if you still need to remind them. You do not need an account.');
    }
}
