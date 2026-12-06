@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
    <h1 class="auth__heading">Welcome back!</h1>
    <p class="auth__sub">Enter your email and password to sign in.</p>

    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   placeholder="Enter your email" autocomplete="email" required autofocus>
            @error('email') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password"
                   placeholder="Enter your password" autocomplete="current-password" required>
            @error('password') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="btn">Sign in</button>
    </form>

    <p class="auth__switch">Don't have an account? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
