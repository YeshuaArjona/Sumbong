@extends('layouts.app')

@section('title', 'My Profile')
@section('subtitle', 'Keep your contact details up to date so responders can reach you.')

@section('content')
    <section class="card profile-head">
        <span class="avatar avatar--lg">{{ $user->initials() }}</span>
        <div>
            <h2>{{ $user->name }}</h2>
            <p class="muted">{{ $user->userID }} &middot; {{ $user->email }}</p>
        </div>
        <dl class="profile-facts">
            <div><dt>Birthdate</dt><dd>{{ $user->birthdate->format('F j, Y') }} ({{ $user->birthdate->age }} years old)</dd></div>
            <div><dt>Contact</dt><dd>{{ $user->contactNo }}</dd></div>
            <div><dt>Address</dt><dd>{{ $user->address }}</dd></div>
        </dl>
    </section>

    <div class="two-col">
        <form method="POST" action="{{ route('profile.update') }}" class="card" novalidate>
            @csrf
            @method('PUT')
            <div class="card__head"><h3>Personal information</h3></div>

            <div class="form-grid">
                <div class="field field--full">
                    <label for="name">Full name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="64" required>
                    @error('name') <span class="field__error">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="64" required>
                    @error('email') <span class="field__error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="contactNo">Contact number</label>
                    <input id="contactNo" type="tel" name="contactNo" value="{{ old('contactNo', $user->contactNo) }}" maxlength="13" required>
                    @error('contactNo') <span class="field__error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="birthdate">Birthdate</label>
                    <input id="birthdate" type="text" value="{{ $user->birthdate->format('F j, Y') }}" readonly>
                </div>
                <div class="field field--full">
                    <label for="address">Address</label>
                    <input id="address" type="text" name="address" value="{{ old('address', $user->address) }}" maxlength="128" required>
                    @error('address') <span class="field__error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Save changes</button>
            </div>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card" novalidate>
            @csrf
            @method('PUT')
            <div class="card__head"><h3>Change password</h3></div>

            <div class="form-grid">
                <div class="field field--full">
                    <label for="current_password">Current password</label>
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                    @error('current_password', 'updatePassword') <span class="field__error">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="password">New password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" placeholder="At least 8 characters" required>
                    @error('password', 'updatePassword') <span class="field__error">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Update password</button>
            </div>
                </form>
    </div>

    <form method="POST" action="{{ route('profile.destroy') }}" class="card" style="margin-top:24px; border:1px solid #fecaca" novalidate
          onsubmit="return confirm('Permanently delete your account and all your complaints? This cannot be undone.')">
        @csrf
        @method('DELETE')
        <div class="card__head"><h3 style="color:#dc2626">Delete account</h3></div>
        <p class="muted">This permanently deletes your account and every complaint you filed. This cannot be undone.</p>

        <div class="form-grid">
            <div class="field field--full">
                <label for="delete_password">Confirm your password</label>
                <input id="delete_password" type="password" name="delete_password" autocomplete="current-password" required>
                @error('delete_password', 'deleteAccount') <span class="field__error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary" style="background:#dc2626; border-color:#dc2626">Delete account</button>
        </div>
    </form>
@endsection
