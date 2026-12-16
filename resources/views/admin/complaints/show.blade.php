@extends('layouts.admin')

@section('title', 'Complaint Details')
@section('subtitle', 'Review this complaint and move it through its stages.')

@section('actions')
    <a href="{{ route('admin.complaints.index') }}" class="btn btn--glass">&larr; Back to complaints</a>
@endsection

@section('content')
@include('admin.partials.as-base')
@php
    $assignUrl = \Illuminate\Support\Facades\Route::has('admin.complaints.assign')
        ? route('admin.complaints.assign', $complaint->complaintID) : null;
@endphp

<div class="as-detail">
    {{-- Left: complaint + stepper + status control --}}
    <section class="as-card">
        <div class="as-head">
            <div>
                <div class="as-ticket">{{ $complaint->complaintID }}</div>
                <div class="as-title">{{ $complaint->category->category_Name ?? 'Uncategorised' }}</div>
            </div>
            <x-status-badge :status="$complaint->status" />
        </div>

        <p style="margin:0;color:#12205a">{{ $complaint->description }}</p>

        <div class="as-meta">
            <div><small>Complainant</small><b>{{ $complaint->user->name ?? '-' }}</b></div>
            <div><small>Filed on</small><b>{{ $complaint->date_submit->format('M j, Y g:i A') }}</b></div>
            <div><small>Location</small><b>{{ $complaint->location ?: '-' }}</b></div>
            <div><small>Landmark</small><b>{{ $complaint->landmark ?: '-' }}</b></div>
            @if ($complaint->rating)
                <div><small>Citizen rating</small><b>{{ $complaint->rating }} / 5</b></div>
            @endif
            <div><small>Resolved on</small><b>{{ $complaint->date_resolved ? $complaint->date_resolved->format('M j, Y g:i A') : '-' }}</b></div>
        </div>

        @if ($complaint->resolution)
            <div class="as-meta" style="grid-template-columns:1fr"><div><small>Resolution</small><b style="font-weight:500">{{ $complaint->resolution }}</b></div></div>
        @endif

        <ol class="as-steps" style="list-style:none;padding:0" aria-label="Complaint progress">
            @foreach ($stages as $i => $stage)
                <li class="as-step {{ $i < $current ? 'is-done' : '' }} {{ $i === $current ? 'is-current' : '' }}"
                    @if ($i === $current) aria-current="step" @endif>
                    <i>{{ $i + 1 }}</i>{{ $stage }}
                </li>
            @endforeach
        </ol>

        <hr style="border-color:rgba(18,32,90,.08);margin:20px 0">

        @if ($next === null)
            <div class="as-alert as-alert--ok" style="margin:0">This complaint is resolved.</div>
        @elseif ($needsResponder && ! $hasResponder)
            <div class="as-alert as-alert--info" style="margin:0 0 12px">
                An online responder must be assigned before this complaint can move to <b>{{ $next }}</b>.
            </div>
            @if ($assignUrl)
                <a href="{{ $assignUrl }}" class="as-btn">Assign responder</a>
            @else
                <button type="button" class="as-btn" disabled title="Available soon">Assign responder</button>
            @endif
        @else
            <form method="POST" action="{{ route('admin.complaints.status', $complaint->complaintID) }}"
                  onsubmit="return confirm('Move {{ $complaint->complaintID }} to {{ $next }}?');">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="{{ $next }}">
                @if ($next === 'Resolved')
                    <div class="as-field" style="margin-bottom:12px">
                        <label for="resolution">Resolution (what was done)</label>
                        <textarea id="resolution" name="resolution" rows="3" maxlength="2000" class="as-in" required>{{ old('resolution') }}</textarea>
                    </div>
                @endif
                <button type="submit" class="as-btn">Move to {{ $next }}</button>
            </form>
        @endif
    </section>

    {{-- Right: responders + attachments --}}
    <div>
        <section class="as-card">
            <h2>Assigned responders</h2>
            @php $assigned = $complaint->responders->reject(fn ($r) => ($r->pivot->assignment_status ?? null) === 'Cancelled'); @endphp
            @if ($assigned->isEmpty())
                <p class="as-muted" style="margin:0;font-size:.86rem">No responder is assigned yet.</p>
            @else
                <ul class="as-list">
                    @foreach ($assigned as $r)
                        <li>{{ $r->responder_Name }}<small>{{ $r->position }}{{ $r->position && $r->department ? ' · ' : '' }}{{ $r->department->department_Name ?? '' }}{{ ($r->pivot->role ?? null) ? ' · '.$r->pivot->role : '' }}{{ ($r->pivot->assignment_status ?? null) ? ' · '.$r->pivot->assignment_status : '' }}</small></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="as-card">
            <h2>Attachments</h2>
            @if ($complaint->attachments->isEmpty())
                <p class="as-muted" style="margin:0;font-size:.86rem">No files were attached.</p>
            @else
                <ul class="as-list">
                    @foreach ($complaint->attachments as $file)
                        <li><a href="{{ \Illuminate\Support\Facades\Storage::url($file->attachment_Path) }}" target="_blank" rel="noopener">{{ $file->attachment_Name }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
