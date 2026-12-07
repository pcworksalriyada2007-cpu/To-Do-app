@extends('layouts.app')

@section('title', 'Edit Task')

@section('content')
    <header>
        <h1>Edit task</h1>
        <a href="{{ route('tasks.show', $task) }}">&larr; Back to task</a>
    </header>

    <div class="card">
        <form method="POST" action="{{ route('tasks.update', $task) }}">
            @csrf
            @method('PUT')
            @include('tasks._form')
            <div class="form-actions">
                <button type="submit" class="btn">Save changes</button>
                <a href="{{ route('tasks.show', $task) }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
        @if ($task->isTodo())
            <p class="hint">To add, tick or remove items, go back to the task page.</p>
        @endif
    </div>
@endsection
