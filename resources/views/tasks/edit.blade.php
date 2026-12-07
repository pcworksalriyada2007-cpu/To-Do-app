@extends('layouts.app')

@section('title', 'Edit Task')

@section('content')
    <header>
        <h1>{{ $task->isMenu() ? $task->title : 'Edit task' }}</h1>
        <a href="{{ route('tasks.index') }}">&larr; Back to list</a>
    </header>

    @if ($task->isMenu())
        <div class="card" style="margin-bottom:16px">
            <strong>Items</strong>
            <span class="meta">({{ $task->items->where('is_done', true)->count() }} / {{ $task->items->count() }} done)</span>

            <ul class="items">
                @forelse ($task->items as $item)
                    <li class="{{ $item->is_done ? 'done' : '' }}">
                        <form method="POST" action="{{ route('tasks.items.toggle', [$task, $item]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="checkbox" onchange="this.form.submit()" @checked($item->is_done)>
                        </form>
                        <span>{{ $item->title }}</span>
                        <form method="POST" action="{{ route('tasks.items.destroy', [$task, $item]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-light btn-sm" title="Remove item">&times;</button>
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
            <div class="hint">You can mark the whole menu as done below, even if some items are not done.</div>
        </div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('tasks.update', $task) }}">
            @csrf
            @method('PUT')
            @include('tasks._form')
            <div class="form-actions">
                <button type="submit" class="btn">Save changes</button>
                <a href="{{ route('tasks.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
