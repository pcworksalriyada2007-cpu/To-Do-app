@extends('layouts.app')

@section('title', 'Edit Task')

@section('content')
    <header>
        <h1>Edit task</h1>
        <a href="{{ route('tasks.index') }}">&larr; Back to list</a>
    </header>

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
