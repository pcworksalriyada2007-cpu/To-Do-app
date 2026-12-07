@extends('layouts.app')

@section('title', 'Edit contact')

@section('content')
    <header>
        <h1>Edit contact</h1>
        <a href="{{ route('contacts.index') }}">&larr; Back to contacts</a>
    </header>

    <div class="card">
        <form method="POST" action="{{ route('contacts.update', $contact) }}">
            @csrf
            @method('PUT')
            @include('contacts._form')
            <div class="form-actions">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('contacts.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
