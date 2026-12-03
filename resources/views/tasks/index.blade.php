@extends('layouts.app')

@section('title', 'My Tasks')

@section('content')
    <header>
        <h1>{{ config('app.name') }}</h1>
        <a href="{{ route('tasks.create') }}" class="btn">+ New task</a>
    </header>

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
                    <div class="task-title">{{ $task->title }}</div>
                    @if ($task->description)
                        <div class="meta">{{ $task->description }}</div>
                    @endif
                    <div class="meta">
                        <span class="badge p-{{ $task->priority }}">{{ ucfirst($task->priority) }}</span>
                        @if ($task->due_date)
                            &nbsp;Due {{ $task->due_date->format('M j, Y') }}
                        @endif
                    </div>
                </div>

                <div class="actions">
                    <a href="{{ route('tasks.edit', $task) }}" class="btn btn-light btn-sm">Edit</a>
                    <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                          onsubmit="return confirm('Delete this task?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p>No tasks yet. <a href="{{ route('tasks.create') }}">Create your first one</a>.</p>
        @endforelse
    </div>
@endsection
