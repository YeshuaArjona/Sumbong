@extends('layouts.app')

@section('title', 'Complaint Details')
@section('subtitle', 'Follow the progress of your complaint, step by step.')

@section('actions')
    @if ($mine->count() > 1)
        <select class="picker" aria-label="Choose a complaint" onchange="if (this.value) { window.location = this.value; }">
            @foreach ($mine as $m)
                <option value="{{ route('complaints.show', $m->complaintID) }}" @selected($complaint && $m->complaintID === $complaint->complaintID)>
                    {{ $m->complaintID }} - {{ str($m->description)->limit(28) }}
                </option>
            @endforeach
        </select>
    @endif
@endsection

@section('content')
    @if (! $complaint)
        <section class="card empty">
            <x-icon name="file-text" :size="36" />
            <h3>No complaint to show yet</h3>
            <p>Once you file a complaint, its progress will appear here.</p>
            <a href="{{ route('complaints.create') }}" class="btn btn--primary">File a complaint</a>
        </section>
    @else
        @php
            $idx = array_search($complaint->status, $statuses, true);
            $idx = $idx === false ? -1 : $idx;
            $last = count($statuses) - 1;
            $assigned = $complaint->responders->reject(fn ($r) => strcasecmp((string) $r->pivot->assignment_status, 'Cancelled') === 0);
        @endphp

        <div class="details-grid">
            <div class="stack">
                <section class="card">
                    <div class="card__head">
                        <div>
                            <p class="eyebrow">{{ $complaint->complaintID }}</p>
                            <h3 class="h-lg">{{ $complaint->category->category_Name ?? 'Complaint' }}</h3>
                        </div>

                        <div class="card__actions">
                            <x-status-badge :status="$complaint->status" />

                            @if($complaint->status === 'Submitted' && $complaint->userID === Auth::id())
                                <a href="{{ route('complaints.edit', $complaint->complaintID) }}" class="btn btn--primary btn--sm">
                                    <x-icon name="edit" :size="15" />
                                    Edit
                                </a>
                            @endif
                        </div>
                    </div>

                    <p class="lead">{{ $complaint->description }}</p>

                    <dl class="meta">
                        <div><dt><x-icon name="map-pin" :size="16" /> Location</dt><dd>{{ $complaint->location }}</dd></div>
                        <div><dt><x-icon name="tag" :size="16" /> Landmark</dt><dd>{{ $complaint->landmark ?: '-' }}</dd></div>
                        <div><dt><x-icon name="clock" :size="16" /> Filed on</dt><dd>{{ $complaint->date_submit->format('M j, Y g:i A') }}</dd></div>
                        <div><dt><x-icon name="check-circle" :size="16" /> Resolved on</dt><dd>{{ $complaint->date_resolved ? $complaint->date_resolved->format('M j, Y g:i A') : '-' }}</dd></div>
                    </dl>

                    <div class="stepper">
                        @foreach ($statuses as $i => $s)
                            @php
                                $done = $i < $idx || $idx === $last;
                                $current = ! $done && $i === $idx;
                            @endphp
                            <div class="step {{ $done ? 'is-done' : ($current ? 'is-current' : '') }}">
                                <span class="step__dot">
                                    @if ($done)<x-icon name="check" :size="14" />@else{{ $i + 1 }}@endif
                                </span>
                                <span class="step__lbl">{{ $s }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>

                @if ($complaint->status === 'Resolved')
                    <section class="card">
                        <div class="card__head"><h3>Resolution</h3></div>
                        <p class="lead">{{ $complaint->resolution ?: 'This complaint was marked as resolved.' }}</p>

                        <div class="card__head" style="margin-top:20px"><h3>Service rating</h3></div>
                        @if ($complaint->rating)
                            <div class="stars-static" aria-label="Rated {{ $complaint->rating }} out of 5">
                                @for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= $complaint->rating ? 'is-on' : '' }}">&#9733;</span>@endfor
                            </div>
                        @else
                            <form method="POST" action="{{ route('complaints.rate', $complaint->complaintID) }}" class="rate-form">
                                @csrf
                                <div class="stars">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" required>
                                        <label for="star{{ $i }}" title="{{ $i }} out of 5">&#9733;</label>
                                    @endfor
                                </div>
                                <button type="submit" class="btn btn--primary">Submit rating</button>
                            </form>
                            @error('rating') <span class="field__error">{{ $message }}</span> @enderror
                        @endif
                    </section>
                @endif
            </div>

            <div class="stack">
                <section class="card">
                    <div class="card__head"><h3>Assigned responders</h3></div>
                    @forelse ($assigned as $r)
                        <div class="person">
                            <span class="avatar avatar--sm">{{ mb_strtoupper(mb_substr($r->responder_Name, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $r->responder_Name }}</strong>
                                <small>{{ $r->position }}@if ($r->department) &middot; {{ $r->department->department_Name }}@endif</small>
                            </div>
                            <span class="pill">{{ $r->pivot->role }} &middot; {{ ucfirst(strtolower($r->pivot->assignment_status)) }}</span>
                        </div>
                    @empty
                        <p class="muted">No responder is assigned yet. They will appear here after your complaint is reviewed.</p>
                    @endforelse
                </section>

                <section class="card">
                    <div class="card__head"><h3>Attachments</h3></div>
                    @forelse ($complaint->attachments as $a)
                        <a class="file" href="{{ asset('storage/' . $a->attachment_Path) }}" target="_blank" rel="noopener">
                            @if (preg_match('/\.(jpe?g|png|webp|gif)$/i', $a->attachment_Path))
                                <img src="{{ asset('storage/' . $a->attachment_Path) }}" alt="" onerror="this.remove()">
                            @else
                                <x-icon name="paperclip" :size="18" />
                            @endif
                            <span>{{ $a->attachment_Name }}</span>
                        </a>
                    @empty
                        <p class="muted">No files were attached.</p>
                    @endforelse
                </section>
            </div>
        </div>
    @endif
@endsection
