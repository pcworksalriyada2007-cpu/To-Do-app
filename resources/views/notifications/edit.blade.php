@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <header>
        <h1>Notifications</h1>
        <a href="{{ route('tasks.index') }}">&larr; Back to list</a>
    </header>

    <div class="card" style="margin-bottom:16px" id="push-box"
         data-vapid="{{ $vapidPublicKey }}"
         data-subscribe-url="{{ route('push.subscribe') }}"
         data-unsubscribe-url="{{ route('push.unsubscribe') }}">
        <strong>Push notifications on this device</strong>
        <p class="meta" id="push-status">Checking&hellip;</p>
        <div class="form-actions" style="margin-top:8px">
            <button type="button" class="btn" id="push-on" hidden>Turn on for this device</button>
            <button type="button" class="btn btn-light" id="push-off" hidden>Turn off for this device</button>
        </div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <strong>Your devices</strong>
        @if ($devices->isEmpty())
            <p class="meta">No device has push notifications turned on yet.</p>
        @else
            <ul class="device-list">
                @foreach ($devices as $device)
                    <li>
                        <span>{{ parse_url($device->endpoint, PHP_URL_HOST) }} &middot; added {{ $device->created_at?->diffForHumans() }}</span>
                        <form method="POST" action="{{ route('notifications.devices.destroy', $device->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-light btn-sm">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('notifications.test') }}" style="margin-top:10px">
                @csrf
                <button type="submit" class="btn btn-sm">Send a test notification</button>
            </form>
        @endif
    </div>

    <div class="card" style="margin-bottom:16px">
        <strong>Email</strong>
        <form method="POST" action="{{ route('notifications.email') }}" class="check" style="margin-top:8px">
            @csrf
            @method('PATCH')
            <input type="hidden" name="email_reminders" value="0">
            <input type="checkbox" id="email_reminders" name="email_reminders" value="1"
                   onchange="this.form.submit()" @checked($user->email_reminders)>
            <label for="email_reminders">Also send reminders to {{ $user->email }}</label>
        </form>
        @if (! $user->email_reminders && $devices->isEmpty())
            <div class="errors" style="margin-top:10px">Email is off and no device has push on: you will get no reminders.</div>
        @endif
    </div>

    <div class="card">
        <strong>Install To Do on your phone</strong>
        <p><b>Android (Chrome):</b> menu &#8942; &rarr; <b>Install app</b> (or "Add to Home screen"). Then turn on notifications above.</p>
        <p><b>iPhone (Safari, iOS 16.4+):</b> Share &rarr; <b>Add to Home Screen</b>. Open To Do from the Home Screen, come to this page, and turn on notifications.</p>
        <p class="hint">
            Phones need <b>https</b>. On this computer, <code>http://127.0.0.1</code> works for testing.
            To test on a phone before the app is on a real server, use a tunnel, e.g.
            <code>cloudflared tunnel --url http://127.0.0.1:8000</code>, and put the https address it gives you in <code>APP_URL</code>.
        </p>
    </div>
@endsection
