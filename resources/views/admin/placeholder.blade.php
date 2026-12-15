<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Admin | SUMBONG</title>
</head>
<body style="font-family: sans-serif; padding: 40px;">
    <h1>Admin area works</h1>
    <p>Logged in as {{ auth()->user()->name }} ({{ auth()->user()->role }}).</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sign out</button>
    </form>
</body>
</html>@extends('layouts.admin')

@section('title', 'Dashboard')

@section('subtitle')
    Welcome back, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}. The admin layout is ready.
@endsection

@section('content')
    <section class="gl-card empty">
        <x-icon name="check-circle" :size="36" />
        <h3>Admin layout is working</h3>
        <p>The dashboard, complaint management and the other admin pages will appear here as we build them.</p>
    </section>
@endsection