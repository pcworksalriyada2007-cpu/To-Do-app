@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="auth-box">
        <header><h1>Log in</h1></header>

        <div class="card">
            @include('auth._errors')

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <div class="check" style="margin-top:12px">
                    <input type="checkbox" id="remember" name="remember" value="1">
                    <label for="remember">Remember me</label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">Log in</button>
                </div>
            </form>
        </div>

        <p>No account yet? <a href="{{ route('register') }}">Create one</a>.</p>
    </div>
@endsection
