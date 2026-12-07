@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <header>
        <h1>{{ $task->title }}</h1>
    </header>

    <p class="meta">{{ $task->user->name }} asked you, {{ $share->contact->name }}, to remind them about this.</p>

    <div class="card done-box {{ $task->is_done ? 'is-done' : '' }}">
        <div>
            @if ($task->is_done)
                <strong>&#10003; Done</strong>
                <div class="meta">No need to remind them{{ $task->done_at ? ' (done '.$task->done_at->diffForHumans().')' : '' }}.</div>
            @else
                <strong>Not done yet</strong>
                <div class="meta">Please remind {{ $task->user->name }}.</div>
            @endif
        </div>
        @if (! $task->is_done)
            @if ($share->answered_at)
                <span class="meta">&#10003; You said you will remind them.</span>
            @else
                <form method="POST" action="{{ route('shared.answer', $share->token) }}">
                    @csrf
                    <button type="submit" class="btn">OK, I'll remind {{ $task->user->name }}</button>
                </form>
            @endif
        @endif
    </div>

    <div class="card">
        <div class="meta" style="margin-top:0">
            <span class="badge t-{{ $task->type }}">{{ $task->typeName() }}</span>
            @if ($task->due_date) &nbsp;Due {{ $task->due_date->format('D M j, Y') }} @endif
        </div>
        @if ($task->isHaveToDo() && $task->verb && ! $task->verbIsThisApp())
            <p><strong>When:</strong> {{ $task->verb }}</p>
        @endif
        @if ($task->isMenu() && $task->items->isNotEmpty())
            <ul class="items">
                @foreach ($task->items as $item)
                    <li class="{{ $item->is_done ? 'done' : '' }}"><span>{{ $item->is_done ? '✓' : '○' }} {{ $item->title }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>

    <p class="hint">Shared with the To Do app. You don't need an account.</p>
@endsection
