<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskReminder;
use App\Notifications\TestPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

class PushNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private array $subscription = [
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123',
        'keys' => ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg'],
        'contentEncoding' => 'aes128gcm',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_notifications_page_shows_the_public_key(): void
    {
        config(['webpush.vapid.public_key' => 'PUBLIC-KEY-123']);

        $this->get('/notifications')->assertOk()
            ->assertSee('data-vapid="PUBLIC-KEY-123"', false)
            ->assertSee('Turn on for this device');
    }

    public function test_device_can_subscribe_and_unsubscribe(): void
    {
        $this->postJson('/push/subscribe', $this->subscription)->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(1, $this->user->pushSubscriptions()->count());

        // Same device again: no duplicate.
        $this->postJson('/push/subscribe', $this->subscription)->assertOk();
        $this->assertSame(1, $this->user->pushSubscriptions()->count());

        $this->postJson('/push/unsubscribe', ['endpoint' => $this->subscription['endpoint']])->assertOk();
        $this->assertSame(0, $this->user->pushSubscriptions()->count());
    }

    public function test_subscribe_needs_valid_data(): void
    {
        $this->postJson('/push/subscribe', ['endpoint' => 'not a url'])->assertUnprocessable();
        $this->assertSame(0, $this->user->pushSubscriptions()->count());
    }

    public function test_guests_cannot_subscribe(): void
    {
        auth()->logout();
        $this->postJson('/push/subscribe', $this->subscription)->assertUnauthorized();
    }

    public function test_device_can_be_removed_but_not_another_users_device(): void
    {
        $this->postJson('/push/subscribe', $this->subscription);
        $other = User::factory()->create();
        $theirs = $other->updatePushSubscription('https://fcm.googleapis.com/fcm/send/theirs', 'k', 'a');

        $this->delete("/notifications/devices/{$theirs->id}");
        $this->assertSame(1, $other->pushSubscriptions()->count());

        $mine = $this->user->pushSubscriptions()->first();
        $this->delete("/notifications/devices/{$mine->id}")->assertRedirect();
        $this->assertSame(0, $this->user->pushSubscriptions()->count());
    }

    public function test_reminder_channels_follow_the_settings(): void
    {
        $task = $this->user->tasks()->create(['title' => 'Pay bills', 'priority' => 'low']);
        $reminder = new TaskReminder($task);

        // Default: email only (no device yet)
        $this->assertSame(['mail'], $reminder->via($this->user));

        // Device added: push + email
        $this->user->updatePushSubscription($this->subscription['endpoint'], 'k', 'a');
        $this->assertSame([WebPushChannel::class, 'mail'], $reminder->via($this->user->fresh()));

        // Email off: push only
        $this->patch('/notifications/email', ['email_reminders' => '0']);
        $this->assertSame([WebPushChannel::class], $reminder->via($this->user->fresh()));
    }

    public function test_email_can_be_turned_off_and_on(): void
    {
        $this->patch('/notifications/email', ['email_reminders' => '0'])->assertSessionHas('status', 'Email reminders are now off.');
        $this->assertFalse($this->user->fresh()->email_reminders);

        $this->get('/notifications')->assertSee('you will get no reminders');

        $this->patch('/notifications/email', ['email_reminders' => '1']);
        $this->assertTrue($this->user->fresh()->email_reminders);
    }

    public function test_push_message_content(): void
    {
        $task = $this->user->tasks()->create([
            'type' => 'todo', 'title' => 'Shopping', 'priority' => 'low', 'done_mode' => 'after_remind',
        ]);
        $task->items()->create(['title' => 'Milk']);
        $task->items()->create(['title' => 'Bread', 'is_done' => true]);

        $message = (new TaskReminder($task, 'Because: I open Claude'))->toWebPush($this->user, null)->toArray();

        $this->assertSame('Reminder: Shopping', $message['title']);
        $this->assertStringContainsString('Because: I open Claude', $message['body']);
        $this->assertStringContainsString('Left: Milk', $message['body']);
        $this->assertStringNotContainsString('Bread', $message['body']);
        $this->assertStringContainsString('(Marked as done.)', $message['body']);
        $this->assertSame(route('tasks.show', $task), $message['data']['url']);
        $this->assertSame('task-'.$task->id, $message['tag']);
    }

    public function test_test_button_sends_a_push(): void
    {
        Notification::fake();

        $this->post('/notifications/test')->assertSessionHas('status', 'No device has notifications turned on yet.');
        Notification::assertNothingSent();

        $this->user->updatePushSubscription($this->subscription['endpoint'], 'k', 'a');
        $this->post('/notifications/test')->assertSessionHas('status');
        Notification::assertSentTo($this->user, TestPush::class);
    }

    public function test_scheduled_reminders_use_push_when_a_device_is_on(): void
    {
        Notification::fake();
        $this->user->updatePushSubscription($this->subscription['endpoint'], 'k', 'a');
        $task = $this->user->tasks()->create(['title' => 'Pay bills', 'priority' => 'low']);
        $task->reminders()->create(['kind' => 'once', 'remind_at' => now(), 'next_at' => now()]);

        $this->artisan('reminders:send');

        Notification::assertSentTo($this->user, TaskReminder::class,
            fn ($n, $channels) => in_array(WebPushChannel::class, $channels) && in_array('mail', $channels));
    }

    public function test_pages_link_the_manifest_and_service_worker(): void
    {
        $this->get('/tasks')->assertSee('rel="manifest"', false)->assertSee('/js/push.js', false);

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
        $this->assertFileExists(public_path('sw.js'));
    }
}
