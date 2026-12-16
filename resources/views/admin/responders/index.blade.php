@extends('layouts.admin')

@section('title', 'Responders')
@section('subtitle', 'Switch responders online or offline. Only online responders can be assigned to complaints.')

@section('content')
@include('admin.partials.as-base')
@php
    $assignUrl = \Illuminate\Support\Facades\Route::has('admin.assignments.index') ? route('admin.assignments.index') : null;
    $pill = fn ($value) => route('admin.responders.index', array_filter(['q' => $term, 'show' => $value]));
@endphp

<div class="as-stats">
    <div class="as-stat"><p>Online now</p><strong>{{ $online }}</strong></div>
    <div class="as-stat"><p>Offline</p><strong>{{ $offline }}</strong></div>
    <div class="as-stat"><p>Total responders</p><strong>{{ $total }}</strong></div>
</div>

<section class="as-card">
    <h2>New responder</h2>
    <form method="POST" action="{{ route('admin.responders.store') }}" class="as-grid">
        @csrf
        <div class="as-field">
            <label for="n-code">Code (automatic)</label>
            <input id="n-code" type="text" class="as-in" value="{{ $nextCode }}" readonly>
        </div>
        <div class="as-field">
            <label for="n-name">Full name</label>
            <input id="n-name" type="text" name="responder_Name" class="as-in" maxlength="64" value="{{ old('responder_Name') }}" required>
        </div>
        <div class="as-field">
            <label for="n-pos">Position</label>
            <input id="n-pos" type="text" name="position" class="as-in" maxlength="32" value="{{ old('position') }}" required>
        </div>
        <div class="as-field">
            <label for="n-dept">Department</label>
            <select id="n-dept" name="department_Code" class="as-in" required>
                <option value="">Select department</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->department_Code }}" @selected(old('department_Code') === $d->department_Code)>{{ $d->department_Name }}</option>
                @endforeach
            </select>
        </div>
        <div class="as-field">
            <label for="n-contact">Contact number</label>
            <input id="n-contact" type="text" name="contactNo" class="as-in" maxlength="13" inputmode="tel"
                   placeholder="09171234567" value="{{ old('contactNo') }}" required>
        </div>
        <div class="as-field">
            <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.85rem;margin:0 0 10px">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1')) style="width:18px;height:18px"> Online right away
            </label>
            <button type="submit" class="as-btn">Add responder</button>
        </div>
    </form>
</section>

<section class="as-card">
    <div class="as-head">
        <h2>All responders ({{ $responders->count() }})</h2>
        @if ($assignUrl)
            <a href="{{ $assignUrl }}" class="as-btn as-btn--sm">Assign responders</a>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.responders.index') }}" class="as-grid">
        @if ($filter)<input type="hidden" name="show" value="{{ $filter }}">@endif
        <div class="as-field">
            <label for="r-q">Search</label>
            <input id="r-q" type="search" name="q" class="as-in" value="{{ $term }}" placeholder="Name or position">
        </div>
        <div class="as-field"><button type="submit" class="as-btn as-btn--sm">Search</button></div>
    </form>

    <nav class="as-pills" aria-label="Filter by availability">
        <a href="{{ $pill(null) }}" class="as-pill-link {{ $filter === null ? 'is-active' : '' }}">All</a>
        <a href="{{ $pill('online') }}" class="as-pill-link {{ $filter === 'online' ? 'is-active' : '' }}">Online</a>
        <a href="{{ $pill('offline') }}" class="as-pill-link {{ $filter === 'offline' ? 'is-active' : '' }}">Offline</a>
    </nav>

    <div class="as-wrap">
        <table class="as-table">
            <thead>
                <tr><th>Responder</th><th>Position</th><th>Department</th><th>Contact</th><th>Open complaints</th><th>Status</th><th>Availability</th></tr>
            </thead>
            <tbody>
            @forelse ($responders as $r)
                <tr>
                    <td><strong>{{ $r->responder_Name }}</strong></td>
                    <td>{{ $r->position ?: '—' }}</td>
                    <td>{{ $r->department->department_Name ?? '—' }}</td>
                    <td>{{ $r->contactNo ?: '—' }}</td>
                    <td>{{ (int) ($open[$r->getKey()] ?? 0) }}</td>
                    <td>
                        <span class="as-pill {{ $r->is_active ? 'as-pill--ok' : 'as-pill--off' }}">{{ $r->is_active ? 'Online' : 'Offline' }}</span>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.responders.availability', $r->getKey()) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="as-switch {{ $r->is_active ? 'is-on' : '' }}"
                                    role="switch" aria-checked="{{ $r->is_active ? 'true' : 'false' }}"
                                    aria-label="{{ $r->responder_Name }} is {{ $r->is_active ? 'online' : 'offline' }}. Toggle availability."></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="as-empty">No responders found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
