@extends('layouts.app')

@section('title', 'My Tasks')

@php
    $open = $tasks->where('is_done', false);
    $done = $tasks->where('is_done', true);
    $total = $tasks->count();
    $pct = $total ? round($done->count() / $total * 100) : 0;
    // To do lists with items get their own card (items can be ticked here). The rest go in one grouped list.
    $listCards = $open->filter(fn ($t) => $t->items_count > 0);
    $rows = $open->reject(fn ($t) => $t->items_count > 0);
    $chevron = '<svg class="chev" aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>';
@endphp

@section('content')
    <div class="home-head">
        <div class="ring" style="--pct: {{ $pct }}%" role="img" aria-label="{{ $done->count() }} of {{ $total }} done">
            <span>{{ $done->count() }}/{{ $total }}</span>
        </div>
        <div class="grow">
            <h1>Tasks</h1>
            <div class="sub">{{ $open->count() }} open &middot; {{ $done->count() }} done</div>
        </div>
        <a href="{{ route('tasks.create', $type ? ['type' => $type] : []) }}" class="icon-btn accent" aria-label="New task" title="New task">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        </a>
    </div>

    @foreach ($openAppTasks as $t)
        <div class="banner">
            <div class="banner-icon"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg></div>
            <div class="grow">
                <div class="sub">You opened the app, so remember:</div>
                <a href="{{ route('tasks.show', $t) }}" class="banner-title">{{ $t->title }}</a>
                @if ($t->is_done) <div class="sub">(marked done: after remind)</div> @endif
            </div>
            @unless ($t->is_done)
                <form method="POST" action="{{ route('tasks.toggle', $t) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm">Done</button>
                </form>
            @endunless
        </div>
    @endforeach

    <nav class="segmented" aria-label="Filter by type">
        <a href="{{ route('tasks.index') }}" class="{{ $type ? '' : 'active' }}">All</a>
        @foreach (\App\Models\Task::TYPES as $key => $name)
            <a href="{{ route('tasks.index', ['type' => $key]) }}" class="{{ $type === $key ? 'active' : '' }}">{{ $name }}</a>
        @endforeach
    </nav>

    @if ($total === 0)
        <div class="card empty">
            No tasks here yet. <a href="{{ route('tasks.create', $type ? ['type' => $type] : []) }}">Create one</a>.
        </div>
    @endif

    @foreach ($listCards as $task)
        @php($itemsPct = round($task->done_items_count / $task->items_count * 100))
        <article class="card list-card">
            <div class="list-head">
                <a href="{{ route('tasks.show', $task) }}" class="title">{{ $task->title }}</a>
                @if ($task->priority !== 'low')
                    <span class="badge p-{{ $task->priority }}">{{ ucfirst($task->priority) }}</span>
                @endif
                <span class="count" title="{{ $task->done_items_count }} / {{ $task->items_count }} items done">
                    <span class="sr-only">{{ $task->done_items_count }} / {{ $task->items_count }} items done</span>
                    <span aria-hidden="true">{{ $task->done_items_count }}/{{ $task->items_count }}</span>
                </span>
                <a href="{{ route('tasks.edit', $task) }}" class="icon-btn small" aria-label="Edit {{ $task->title }}" title="Edit">
                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                </a>
                <a href="{{ route('tasks.show', $task) }}" class="icon-btn small" aria-label="Open {{ $task->title }}" title="Open">{!! $chevron !!}</a>
            </div>

            <div class="item-grid">
                @foreach ($task->items->take(8) as $item)
                    <form method="POST" action="{{ route('tasks.items.toggle', [$task, $item]) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="item-btn {{ $item->is_done ? 'done' : '' }}"
                                aria-pressed="{{ $item->is_done ? 'true' : 'false' }}">
                            <span class="box" aria-hidden="true"></span><span class="label">{{ $item->title }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
            @if ($task->items_count > 8)
                <a href="{{ route('tasks.show', $task) }}" class="sub">+ {{ $task->items_count - 8 }} more</a>
            @endif

            <div class="progress"><span style="width: {{ $itemsPct }}%"></span></div>
            @include('tasks._row_meta', ['task' => $task])
        </article>
    @endforeach

    @if ($rows->isNotEmpty())
        <div class="card group">
            @foreach ($rows as $task)
                <div class="row">
                    @if ($task->isBlankSheet())
                        <span class="type-icon" title="Blank sheet"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg></span>
                    @else
                        <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="tick" aria-label="Mark {{ $task->title }} done"></button>
                        </form>
                    @endif
                    <a href="{{ route('tasks.show', $task) }}" class="row-main">
                        <div class="row-title"><span class="text">{{ $task->title }}</span><span class="dot p-{{ $task->priority }}" title="{{ ucfirst($task->priority) }} priority"></span></div>
                        @include('tasks._row_meta', ['task' => $task])
                    </a>
                    {!! $chevron !!}
                </div>
            @endforeach
        </div>
    @endif

    @if ($done->isNotEmpty())
        <div class="section-label">Done &middot; {{ $done->count() }}</div>
        <div class="card group">
            @foreach ($done as $task)
                <div class="row done">
                    <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="tick on" aria-label="Mark {{ $task->title }} not done"></button>
                    </form>
                    <a href="{{ route('tasks.show', $task) }}" class="row-main">
                        <div class="row-title"><span class="text">{{ $task->title }}</span></div>
                        @if ($task->items_count > 0)
                            <div class="sub">{{ $task->done_items_count }} / {{ $task->items_count }} items done</div>
                        @endif
                    </a>
                    {!! $chevron !!}
                </div>
            @endforeach
        </div>
    @endif
@endsection
