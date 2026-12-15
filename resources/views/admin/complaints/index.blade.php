@extends('layouts.admin')

@section('title', 'Complaints')
@section('subtitle', 'Review, track, and assign every complaint filed by residents.')

@section('content')
@include('admin.partials.as-base')
@php
    $routeHas = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
    $filtered = $term !== '' || $status !== null || $group !== null || $year !== null;
    $pill     = fn ($value) => route('admin.complaints.index', array_filter(['q' => $term, 'year' => $year, 'status' => $value]));
@endphp

<section class="gl-card" id="complaints">
    <form method="GET" action="{{ route('admin.complaints.index') }}" class="toolbar adm-toolbar">
        @if ($status || $group)<input type="hidden" name="status" value="{{ $status ?? $group }}">@endif

        <label class="toolbar__search">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" value="{{ $term }}" placeholder="Search by ticket ID, complainant, or location">
        </label>

        <select name="year" class="picker" aria-label="Filter by year" onchange="this.form.submit()">
            <option value="">All years</option>
            @foreach ($years as $y)
                <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn--primary">Search</button>

        @if ($filtered)
            <a class="btn btn--ghost" href="{{ route('admin.complaints.index') }}">Clear</a>
        @endif
    </form>

    <nav class="as-pills" aria-label="Filter by status">
        <a href="{{ $pill(null) }}" class="as-pill-link {{ $status === null && $group === null ? 'is-active' : '' }}">All<small>{{ $allCount }}</small></a>
        @if ($group)
            <a href="{{ $pill($group) }}" class="as-pill-link is-active"
               title="{{ implode(', ', \App\Models\Complaint::statusesIn($group)) }}">{{ $group }}<small>{{ collect(\App\Models\Complaint::statusesIn($group))->sum(fn ($st) => $counts[$st] ?? 0) }}</small></a>
        @endif
        @foreach ($stages as $stage)
            <a href="{{ $pill($stage) }}" class="as-pill-link {{ $status === $stage ? 'is-active' : '' }}">{{ $stage }}<small>{{ $counts[$stage] ?? 0 }}</small></a>
        @endforeach
    </nav>

    @if ($complaints->isEmpty())
        <div class="empty">
            <x-icon name="list" :size="36" />
            <h3>No complaints found</h3>
            <p>{{ $filtered ? 'Try a different search or filter.' : 'No complaints have been submitted yet.' }}</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ticket ID</th><th>Complainant</th><th>Category</th><th>Location</th>
                        <th>Date Submitted</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($complaints as $c)
                        @php
                            $assignUrl      = $routeHas('admin.complaints.assign') ? route('admin.complaints.assign', $c->complaintID) : null;
                            $needsResponder = $c->status !== 'Resolved' && (int) $c->active_responders_count === 0;
                        @endphp
                        <tr>
                            <td><a href="{{ route('admin.complaints.show', $c->complaintID) }}">{{ $c->complaintID }}</a></td>
                            <td>{{ $c->user->name ?? '-' }}</td>
                            <td>{{ $c->category->category_Name ?? '-' }}</td>
                            <td class="gl-ellipsis">{{ $c->location }}</td>
                            <td>{{ $c->date_submit->format('M j, Y') }}</td>
                            <td><x-status-badge :status="$c->status" /></td>
                            <td>
                                <div class="adm-actions">
                                    <a class="link-btn" href="{{ route('admin.complaints.show', $c->complaintID) }}">View Details</a>
                                    @if ($needsResponder)
                                        @if ($assignUrl)
                                            <a class="link-btn link-btn--accent" href="{{ $assignUrl }}">Assign Responder</a>
                                        @else
                                            <span class="link-btn is-soon" title="Available soon">Assign Responder</span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="adm-count">Showing {{ $complaints->firstItem() }}&ndash;{{ $complaints->lastItem() }} of {{ number_format($complaints->total()) }} complaints</p>

        {{ $complaints->links('pagination.simple') }}
    @endif
</section>
@endsection
