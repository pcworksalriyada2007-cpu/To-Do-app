@extends('layouts.app')

@section('title', 'Triggers')

@section('content')
    <header>
        <h1>Triggers</h1>
        <a href="{{ route('tasks.index') }}">&larr; Back to list</a>
    </header>

    <p class="meta">
        A trigger is the "Remind me when&hellip;" of a <b>To do list</b> task, like "I open Claude".
        Each one has a secret link. When your phone opens the link, you get a reminder for every open task with that trigger.
        The link works at most once every {{ \App\Models\Trigger::COOLDOWN_MINUTES }} minutes.
    </p>

    <div class="card" style="margin-bottom:16px">
        @forelse ($triggers as $trigger)
            <div class="task">
                <div class="task-body">
                    <div class="task-title">When {{ $trigger->name }}</div>
                    <div class="meta">
                        {{ $trigger->open_tasks_count }} open / {{ $trigger->tasks_count }} {{ str('task')->plural($trigger->tasks_count) }}
                        &middot;
                        @if ($trigger->last_fired_at)
                            last used {{ $trigger->last_fired_at->diffForHumans() }} ({{ $trigger->fire_count }}&times;)
                        @else
                            never used yet
                        @endif
                    </div>
                    <div class="inline" style="margin-top:6px">
                        <input type="text" readonly value="{{ $trigger->url() }}" onclick="this.select()" style="font-size:.8rem">
                        <button type="button" class="btn btn-light btn-sm"
                                onclick="navigator.clipboard.writeText(this.previousElementSibling.value); this.textContent='Copied'">Copy</button>
                    </div>
                </div>
                <div class="actions" style="flex-direction:column">
                    <form method="POST" action="{{ route('triggers.test', $trigger) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm">Test now</button>
                    </form>
                    <form method="POST" action="{{ route('triggers.regenerate', $trigger) }}"
                          onsubmit="return confirm('Make a new link? The old link will stop working.')">
                        @csrf
                        <button type="submit" class="btn btn-light btn-sm">New link</button>
                    </form>
                    @if ($trigger->tasks_count === 0)
                        <form method="POST" action="{{ route('triggers.destroy', $trigger) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p>No triggers yet. Create a <b>To do list</b> task and fill in "Remind me when&hellip;", for example "I open Claude".</p>
        @endforelse
    </div>

    <div class="card">
        <strong>Set it up on your phone</strong>

        <p><b>iPhone</b> (Shortcuts app)</p>
        <ol>
            <li>Open <b>Shortcuts</b> &rarr; <b>Automation</b> &rarr; <b>+</b> &rarr; <b>App</b>.</li>
            <li>Choose the app (e.g. Claude), tick <b>Is Opened</b>, and choose <b>Run Immediately</b>.</li>
            <li>Add the action <b>Get Contents of URL</b> and paste the trigger's link.</li>
        </ol>

        <p><b>Android</b> (MacroDroid app, free)</p>
        <ol>
            <li>New macro &rarr; Trigger: <b>Application Launched/Closed</b> &rarr; <b>Launched</b> &rarr; choose the app.</li>
            <li>Action: <b>HTTP Request</b> (GET) &rarr; paste the trigger's link.</li>
        </ol>

        <p class="hint">
            Your phone must be able to reach this app. <b>127.0.0.1</b> only works on this computer.
            While testing at home: run <code>php artisan serve --host=0.0.0.0</code>, put your computer's Wi-Fi IP
            (e.g. <code>http://192.168.1.20:8000</code>) in <code>APP_URL</code> in <code>.env</code>, and use the same Wi-Fi on the phone.
            Later, the app will be on a real server (step 12).
        </p>
        <p class="hint">Keep the links secret: anyone with a link can send you that reminder. If a link leaks, press "New link".</p>
    </div>
@endsection
