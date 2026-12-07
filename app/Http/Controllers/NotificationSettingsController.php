<?php

namespace App\Http\Controllers;

use App\Notifications\TestPush;
use Illuminate\Http\Request;

/** Push notifications (per device) and the email setting. */
class NotificationSettingsController extends Controller
{
    public function edit(Request $request)
    {
        return view('notifications.edit', [
            'user' => $request->user(),
            'devices' => $request->user()->pushSubscriptions()->latest()->get(),
            'vapidPublicKey' => config('webpush.vapid.public_key'),
        ]);
    }

    public function updateEmail(Request $request)
    {
        $request->user()->update(['email_reminders' => $request->boolean('email_reminders')]);

        return back()->with('status', 'Email reminders are now '.($request->boolean('email_reminders') ? 'on' : 'off').'.');
    }

    /** Called by the browser after the user allows notifications. */
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:20'],
        ]);

        // updatePushSubscription moves the endpoint to this user if another user had it.
        $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
            $data['contentEncoding'] ?? 'aes128gcm',
        );

        return response()->json(['ok' => true]);
    }

    /** Called by the browser when the user turns notifications off on this device. */
    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string']]);
        $request->user()->deletePushSubscription($data['endpoint']);

        return response()->json(['ok' => true]);
    }

    /** Remove a device from the list. */
    public function destroyDevice(Request $request, int $id)
    {
        $request->user()->pushSubscriptions()->whereKey($id)->delete();

        return back()->with('status', 'Device removed.');
    }

    public function test(Request $request)
    {
        if (! $request->user()->pushSubscriptions()->exists()) {
            return back()->with('status', 'No device has notifications turned on yet.');
        }

        $request->user()->notify(new TestPush);

        return back()->with('status', 'Test notification sent. It should appear in a few seconds.');
    }
}
