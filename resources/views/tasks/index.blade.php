@extends('layouts.app')

@section('title', 'My Tasks')

@section('content')
    <header>
        <h1>{{ config('app.name') }}</h1>
        <div class="actions">
            <a href="{{ route('notifications.edit') }}" class="btn btn-light" title="Notifications">&#128276;</a>
            <a href="{{ route('contacts.index') }}" class="btn btn-light">Contacts</a>
            <a href="{{ route('triggers.index') }}" class="btn btn-light">Triggers</a>
            <a href="{{ route('tasks.trash') }}" class="btn btn-light">Trash</a>
            <a href="{{ route('tasks.create', $type ? ['type' => $type] : []) }}" class="btn">+ New task</a>
        </div>
    </header>

    @if ($openAppTasks->isNotEmpty())
        <div class="card open-app">
            <strong>&#128276; You opened the app &mdash; remember:</strong>
            <ul>
                @foreach ($openAppTasks as $t)
                    <li><a href="{{ route('tasks.show', $t) }}">{{ $t->title }}</a>
                        @if ($t->is_done) <span class="meta">(marked done: after remind)</span> @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <nav class="filters">
        <a href="{{ route('tasks.index') }}" class="{{ $type ? '' : 'active' }}">All</a>
        @foreach (\App\Models\Task::TYPES as $key => $name)
            <a href="{{ route('tasks.index', ['type' => $key]) }}" class="{{ $type === $key ? 'active' : '' }}">{{ $name }}</a>
        @endforeach
    </nav>

    <div class="card">
        @forelse ($tasks as $task)
            <div class="task {{ $task->is_done ? 'done' : '' }}">
                <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                    @csrf
                    @method('PATCH')
                    <input type="checkbox" onchange="this.form.submit()" {{ $task->is_done ? 'checked' : '' }}
                           title="Mark as {{ $task->is_done ? 'not done' : 'done' }}">
                </form>

                <div class="task-body">
                    <div class="task-title"><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a></div>

                    @if ($task->isTodo() && $task->verb)
                        <div class="meta">When: {{ $task->verb }}</div>
                    @endif
                    @if ($task->items_count > 0)
                        <div class="meta">{{ $task->done_items_count }} / {{ $task->items_count }} items done</div>
                    @endif
                    @if ($task->description)
                        <div class="meta">{{ \Illuminate\Support\Str::limit($task->description, 120) }}</div>
                    @endif

                    <div class="meta">
                        <span class="badge t-{{ $task->type }}">{{ $task->typeName() }}</span>
                        <span class="badge p-{{ $task->priority }}">{{ ucfirst($task->priority) }}</span>
                        @if ($task->done_mode !== \App\Models\Task::DONE_ON_CLICK)
                            <span class="badge t-blank_sheet">Done: {{ strtolower($task->doneModeName()) }}</span>
                        @endif
                        @if ($task->due_date)
                            &nbsp;Due {{ $task->due_date->format('M j, Y') }}
                        @endif
                        @if ($task->next_reminder_at && ! $task->is_done)
                            &nbsp;&#128276; {{ \Illuminate\Support\Carbon::parse($task->next_reminder_at)->diffForHumans() }}
                        @endif
                    </div>
                </div>

                <div class="actions">
                    <a href="{{ route('tasks.edit', $task) }}" class="btn btn-light btn-sm">Edit</a>
                    <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                          onsubmit="return confirm('Move this task to the trash?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p>No tasks here yet. <a href="{{ route('tasks.create', $type ? ['type' => $type] : []) }}">Create one</a>.</p>
        @endforelse
    </div>
@endsection
