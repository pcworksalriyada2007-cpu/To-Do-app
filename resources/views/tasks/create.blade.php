@extends('layouts.app')

@section('title', 'New Task')

@section('content')
    <header>
        <h1>New task</h1>
        <a href="{{ route('tasks.index') }}">&larr; Back to list</a>
    </header>

    <div class="card">
        <form method="POST" action="{{ route('tasks.store') }}">
            @csrf
            @include('tasks._form')
            <div class="form-actions">
                <button type="submit" class="btn">Create task</button>
                <a href="{{ route('tasks.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
