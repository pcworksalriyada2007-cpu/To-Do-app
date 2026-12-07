@extends('layouts.app')

@section('title', 'Contacts')

@section('content')
    <header>
        <h1>Contacts</h1>
        <a href="{{ route('tasks.index') }}">&larr; Back to list</a>
    </header>

    <p class="meta">People who can remind you. Share a task with them from the task page. They don't need an account.</p>

    <div class="card" style="margin-bottom:16px">
        @forelse ($contacts as $c)
            <div class="task">
                <div class="task-body">
                    <div class="task-title">{{ $c->name }}</div>
                    <div class="meta">
                        @if ($c->phone) {{ $c->phoneForHumans() }} @endif
                        @if ($c->phone && $c->email) &middot; @endif
                        @if ($c->email) {{ $c->email }} @endif
                        &middot; {{ $c->shares_count }} {{ str('share')->plural($c->shares_count) }}
                    </div>
                </div>
                <div class="actions">
                    <a href="{{ route('contacts.edit', $c) }}" class="btn btn-light btn-sm">Edit</a>
                    <form method="POST" action="{{ route('contacts.destroy', $c) }}"
                          onsubmit="return confirm('Delete {{ $c->name }}? Their share links will stop working.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p>No contacts yet.</p>
        @endforelse
    </div>

    <div class="card">
        <strong>Add a contact</strong>
        <form method="POST" action="{{ route('contacts.store') }}">
            @csrf
            @include('contacts._form')
            <div class="form-actions">
                <button type="submit" class="btn">Add contact</button>
            </div>
        </form>
    </div>
@endsection
