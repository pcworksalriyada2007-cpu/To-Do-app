<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** Tells the user about help: "Sara will remind you" or "Nobody answered". */
class HelpChainUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task, public string $text)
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

    public function toWebPush(object $notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->task->title)
            ->body($this->text)
            ->icon(asset('icons/icon-192.png'))
            ->badge(asset('icons/badge-72.png'))
            ->tag('help-'.$this->task->id)
            ->data(['url' => route('tasks.show', $this->task)]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->text)
            ->line('Task: **'.$this->task->title.'**')
            ->line($this->text)
            ->action('Open task', route('tasks.show', $this->task));
    }
}
