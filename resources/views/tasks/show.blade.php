@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <a href="{{ route('tasks.index') }}" class="sub" style="display:inline-flex;align-items:center;gap:4px;margin-bottom:8px">
        <svg class="chev" aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="transform:scaleX(-1);color:var(--accent)"><path d="M9 18l6-6-6-6"/></svg>Back to list
    </a>
    <header>
        <h1>{{ $task->title }}</h1>
    </header>

    @if ($justMarkedDone)
        <div class="status">Marked as done because you opened it ("When I see it").</div>
    @endif

    <div class="card" style="margin-bottom:16px">
        <div class="meta" style="margin-top:0">
            <span class="badge t-{{ $task->type }}">{{ $task->typeName() }}</span>
            <span class="badge p-{{ $task->priority }}">{{ ucfirst($task->priority) }}</span>
            @if ($task->due_date)
                &nbsp;Due {{ $task->due_date->format('M j, Y') }}
            @endif
        </div>

        @if ($task->isTodo() && $task->verb)
            <p><strong>Remind me when:</strong> {{ $task->verb }}</p>
        @endif

        @if ($task->description)
            <div class="note">{{ $task->description }}</div>
        @endif

        @if ($task->isTodo())
            <div style="margin-top:12px">
                <strong>Items</strong>
                <span class="meta">({{ $task->items->where('is_done', true)->count() }} / {{ $task->items->count() }} done)</span>

                <ul class="items">
                    @forelse ($task->items as $item)
                        <li class="{{ $item->is_done ? 'done' : '' }}">
                            <form method="POST" action="{{ route('tasks.items.toggle', [$task, $item]) }}" style="flex:1">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="item-btn {{ $item->is_done ? 'done' : '' }}" aria-pressed="{{ $item->is_done ? 'true' : 'false' }}">
                                    <span class="box" aria-hidden="true"></span><span class="label">{{ $item->title }}</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('tasks.items.destroy', [$task, $item]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-light btn-sm" title="Remove item" aria-label="Remove {{ $item->title }}">&times;</button>
                            </form>
                        </li>
                    @empty
                        <li class="meta">No items yet.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('tasks.items.store', $task) }}" class="add-item">
                    @csrf
                    <input type="text" name="title" placeholder="New item" required maxlength="255">
                    <button type="submit" class="btn btn-sm">Add</button>
                </form>
            </div>
        @endif
    </div>

    @include('tasks._reminders')

    @include('tasks._help')

    @include('tasks._share')

    <div class="card done-box {{ $task->is_done ? 'is-done' : '' }}">
        <div>
            <strong>{{ $task->is_done ? 'Done' : 'Not done yet' }}</strong>
            @if ($task->is_done && $task->done_at)
                <span class="meta">&middot; {{ $task->done_at->diffForHumans() }}</span>
            @endif
            <div class="meta">Mark done: {{ $task->doneModeName() }}</div>
            <div class="meta">Auto delete: {{ $task->deleteRuleText() }}
                @if ($task->delete_rule === 'after_reminders') ({{ $task->reminded_count }} sent so far) @endif
                @if (in_array($task->delete_rule, ['once_read', 'after_readings'])) (read {{ $task->read_count }} {{ str('time')->plural($task->read_count) }}) @endif
            </div>
        </div>
        <form method="POST" action="{{ route('tasks.toggle', $task) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn {{ $task->is_done ? 'btn-light' : '' }}">
                {{ $task->is_done ? 'Mark as not done' : ($task->items->isNotEmpty() ? 'Mark whole list done' : 'Mark done') }}
            </button>
        </form>
    </div>

    <div class="form-actions">
        <a href="{{ route('tasks.edit', $task) }}" class="btn btn-light">Edit</a>
        <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Move this task to the trash?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Delete</button>
        </form>
    </div>
@endsection
