<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home | SUMBONG</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="placeholder">
    {{-- Temporary page. Replace with layouts/app + the real dashboard later. --}}
    <div class="placeholder__box">
        <h1 class="auth__heading">Welcome, {{ auth()->user()->name }}!</h1>
        <p class="auth__sub">You are signed in as {{ auth()->user()->userID }}.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn">Sign out</button>
        </form>
    </div>
</body>
</html>
