@extends('layouts.app')

@section('title', 'Trash')

@section('content')
    <header>
        <h1>Trash</h1>
        <a href="{{ route('tasks.index') }}">&larr; Back to list</a>
    </header>

    <p class="meta">Tasks stay here for {{ \App\Models\Task::TRASH_DAYS }} days, then they are removed for good.</p>

    <div class="card">
        @forelse ($tasks as $task)
            <div class="task">
                <div class="task-body">
                    <div class="task-title">{{ $task->title }}</div>
                    <div class="meta">
                        <span class="badge t-{{ $task->type }}">{{ $task->typeName() }}</span>
                        {{ $task->auto_deleted ? 'Auto-deleted ('.strtolower($task->deleteRuleText()).')' : 'Deleted by you' }}
                        {{ $task->deleted_at->diffForHumans() }}
                        &middot; removed for good {{ $task->purgeAt()->diffForHumans() }}
                    </div>
                </div>
                <div class="actions">
                    <form method="POST" action="{{ route('tasks.restore', $task) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm">Restore</button>
                    </form>
                    <form method="POST" action="{{ route('tasks.forceDestroy', $task) }}"
                          onsubmit="return confirm('Delete this task for good? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Delete for good</button>
                    </form>
                </div>
            </div>
        @empty
            <p>The trash is empty.</p>
        @endforelse
    </div>
@endsection
