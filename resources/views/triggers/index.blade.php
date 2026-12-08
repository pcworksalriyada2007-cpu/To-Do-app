@extends('layouts.app')

@section('title', 'Triggers')

@php($onlyThisComputer = str_contains(config('app.url'), '127.0.0.1') || str_contains(config('app.url'), 'localhost'))

@section('content')
    <header>
        <div>
            <h1>Triggers</h1>
            <div class="sub">Get a reminder when you do something on your phone.</div>
        </div>
    </header>

    <div class="card">
        <h2>How it works</h2>
        <ol class="how">
            <li>
                <b>Make a task</b> and fill in <b>"Remind me when…"</b>, for example <i>I open Claude</i>.
                It appears below with its own link.
            </li>
            <li>
                <b>Once only:</b> put that link in your phone's automation app
                (iPhone: <b>Shortcuts</b>, Android: <b>MacroDroid</b>). Steps are at the bottom of this page.
            </li>
            <li>
                <b>Done.</b> Every time you open Claude, your phone opens the link by itself,
                and To Do reminds you of your task.
            </li>
        </ol>
        <div class="hint">
            Tip: <b>"I open this app"</b> needs no link. The task simply shows at the top when you open To Do.
        </div>
    </div>

    <div class="section-label">Your triggers</div>
    @forelse ($triggers as $trigger)
        <div class="card">
            <div class="list-head" style="margin-bottom:4px">
                <span style="color:var(--zap);display:flex"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></span>
                <span class="title" style="font-size:17px;font-weight:700">When {{ $trigger->name }}</span>
            </div>
            <div class="sub">
                {{ $trigger->open_tasks_count }} open / {{ $trigger->tasks_count }} {{ str('task')->plural($trigger->tasks_count) }}
                &middot;
                @if ($trigger->last_fired_at)
                    last used {{ $trigger->last_fired_at->diffForHumans() }} ({{ $trigger->fire_count }}&times;)
                @else
                    never used yet
                @endif
            </div>

            <label for="link-{{ $trigger->id }}">The link for your phone</label>
            <div class="add-item" style="margin-top:0">
                <input type="text" id="link-{{ $trigger->id }}" readonly value="{{ $trigger->url() }}" onclick="this.select()" style="font-size:14px">
                <button type="button" class="btn btn-light"
                        onclick="navigator.clipboard.writeText(this.previousElementSibling.value); this.textContent='Copied ✓'">Copy</button>
            </div>

            <div class="actions" style="margin-top:12px">
                <form method="POST" action="{{ route('triggers.test', $trigger) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm">Test now</button>
                </form>
                <form method="POST" action="{{ route('triggers.regenerate', $trigger) }}"
                      onsubmit="return confirm('Make a new link? The old link will stop working, so you must put the new one in your phone.')">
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
            <div class="hint">
                <b>Test now</b> sends the reminder right away, to check that it works.
                <b>New link</b> is only needed if someone else got your link.
            </div>
        </div>
    @empty
        <div class="card empty">
            No triggers yet. <a href="{{ route('tasks.create') }}">Make a task</a> and fill in "Remind me when…", for example "I open Claude".
        </div>
    @endforelse

    @if ($onlyThisComputer)
        <div class="card" style="border:1px solid var(--p-medium)">
            <b>For now, these links only work on this computer.</b>
            <div class="hint" style="margin-top:4px">
                Your phone can't open <code>127.0.0.1</code>. The links will work from your phone once the app is on a real server.
                <details style="margin-top:6px">
                    <summary><u>Test from your phone at home now</u></summary>
                    <ol style="margin:6px 0 0;padding-inline-start:20px">
                        <li>Run <code>php artisan serve --host=0.0.0.0 --port=8010</code>.</li>
                        <li>Find your computer's Wi-Fi address (e.g. <code>192.168.1.20</code>) and set <code>APP_URL=http://192.168.1.20:8010</code> in <code>.env</code>.</li>
                        <li>Connect the phone to the same Wi-Fi.</li>
                    </ol>
                </details>
            </div>
        </div>
    @endif

    <div class="section-label">Put the link in your phone (once)</div>
    <div class="card">
        <h3>iPhone: Shortcuts app</h3>
        <ol class="how">
            <li>Open <b>Shortcuts</b> &rarr; <b>Automation</b> &rarr; <b>+</b> &rarr; <b>App</b>.</li>
            <li>Choose the app (e.g. Claude), tick <b>Is Opened</b>, and choose <b>Run Immediately</b>.</li>
            <li>Add the action <b>Get Contents of URL</b> and paste the link.</li>
        </ol>

        <h3 style="margin-top:16px">Android: MacroDroid app (free)</h3>
        <ol class="how">
            <li><b>Add macro</b> &rarr; Trigger: <b>Application Launched/Closed</b> &rarr; <b>Launched</b> &rarr; choose the app.</li>
            <li>Action: <b>HTTP Request</b> (GET) &rarr; paste the link.</li>
        </ol>
        <div class="hint">Keep the links secret: anyone with a link can send you that reminder.</div>
    </div>
@endsection
