@extends('layouts.auth')

@section('title', 'Create Account')

@section('content')
    <h1 class="auth__heading">Create Your Account</h1>
    <p class="auth__sub">Fill in the details to register for SUMBONG.</p>

    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <div class="field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   placeholder="Enter your full name" maxlength="64" autocomplete="name" required>
            @error('name') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="birthdate">Birthdate</label>
            <input id="birthdate" type="date" name="birthdate" value="{{ old('birthdate') }}"
                   max="{{ now()->toDateString() }}" required>
            @error('birthdate') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   placeholder="Enter your email" maxlength="64" autocomplete="email" required>
            @error('email') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="contactNo">Contact number</label>
            <input id="contactNo" type="tel" name="contactNo" value="{{ old('contactNo') }}"
                   placeholder="09123456789" maxlength="13" autocomplete="tel" required>
            @error('contactNo') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="address">Address</label>
            <input id="address" type="text" name="address" value="{{ old('address') }}"
                   placeholder="House no., street, barangay" maxlength="128" autocomplete="street-address" required>
            @error('address') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password"
                   placeholder="Create a password (min. 8 characters)" autocomplete="new-password" required>
            @error('password') <span class="field__error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   placeholder="Re-enter your password" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn">Register</button>
    </form>

    <p class="auth__switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
