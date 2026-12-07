<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** "Send a test" button on the Notifications page. Sent right away (not queued). */
class TestPush extends Notification
{
    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('To Do: notifications work!')
            ->body('This is a test. Your reminders will look like this.')
            ->icon(asset('icons/icon-192.png'))
            ->badge(asset('icons/badge-72.png'))
            ->tag('test')
            ->data(['url' => route('notifications.edit')]);
    }
}
