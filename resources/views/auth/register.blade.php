@extends('layouts.app')

@section('title', 'Create account')

@section('content')
    <div class="auth-box">
        <header><h1>Create account</h1></header>

        <div class="card">
            @include('auth._errors')

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>

                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>

                <label for="password">Password (8+ characters)</label>
                <input type="password" id="password" name="password" required>

                <label for="password_confirmation">Repeat password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required>

                <div class="form-actions">
                    <button type="submit" class="btn">Create account</button>
                </div>
            </form>
        </div>

        <p>Already have an account? <a href="{{ route('login') }}">Log in</a>.</p>
    </div>
@endsection
