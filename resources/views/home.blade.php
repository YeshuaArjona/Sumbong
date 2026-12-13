@extends('layouts.app')

@section('title', 'Dashboard')

@section('subtitle')
    Welcome back, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}. Here is an overview of your complaints.
@endsection

@section('actions')
    <a href="{{ route('complaints.create') }}" class="btn btn--glass"><x-icon name="file-plus" :size="18" /> File a complaint</a>
@endsection

@section('content')
<div class="glass-page">
    <div class="glass-bg" aria-hidden="true"></div>

    @if ($toRate->count() > 0)
        <div class="alert alert--info" role="status">
            <x-icon name="check-circle" :size="18" />
            <span>
                {{ $toRate->count() }} of your complaints {{ $toRate->count() === 1 ? 'is' : 'are' }} resolved and waiting for your rating.
                <a href="{{ route('complaints.show', $toRate->first()->complaintID) }}">Rate it now</a>
            </span>
        </div>
    @endif

    @if ($total === 0)
        <section class="gl-card empty">
            <x-icon name="file-plus" :size="36" />
            <h3>You have not filed a complaint yet</h3>
            <p>Report a problem in your barangay and track its progress here.</p>
            <a href="{{ route('complaints.create') }}" class="btn btn--glass">File your first complaint</a>
        </section>
    @else
        @php
            $resolvedPct = round($resolved / $total * 100);
            $radius = 68;
            $circ   = 2 * M_PI * $radius;
            $arc    = $circ * $resolvedPct / 100;

            $labels     = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $peak       = max($monthly);
            $max        = $peak ?: 1;
            $busiest    = $peak > 0 ? $labels[array_search($peak, $monthly)] : '-';
            $yearTotal  = array_sum($monthly);

            $stats = [
                ['label' => 'Awaiting review', 'value' => $submitted,  'icon' => 'send',         'color' => '#2373d4'],
                ['label' => 'In progress',     'value' => $inProgress, 'icon' => 'tool',         'color' => '#d9822b'],
                ['label' => 'Resolved',        'value' => $resolved,   'icon' => 'check-circle', 'color' => '#1f8a5b'],
            ];

            $maxCat = max(collect($categories)->max('total'), 1);
        @endphp

        <div class="gl-top">
            {{-- Ring: how many complaints are resolved --}}
            <section class="gl-card gl-ring-card">
                <div class="gl-head">
                    <h3>Total Complaints</h3>
                    <p>Everything you have filed so far</p>
                </div>

                <div class="gl-ring">
                    <svg viewBox="0 0 180 180" width="180" height="180" role="img" aria-label="{{ $resolvedPct }} percent of your complaints are resolved">
                        <defs>
                            <linearGradient id="ringGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#4a9bf2" />
                                <stop offset="100%" stop-color="#1f6fd0" />
                            </linearGradient>
                        </defs>
                        <circle cx="90" cy="90" r="{{ $radius }}" fill="none" stroke="#cfe3f8" stroke-width="24" />
                        @if ($arc > 0)
                            <circle cx="90" cy="94" r="{{ $radius }}" fill="none" stroke="#17519f" stroke-width="24" stroke-linecap="round"
                                    stroke-dasharray="{{ round($arc, 2) }} {{ round($circ, 2) }}" transform="rotate(-90 90 94)" />
                            <circle cx="90" cy="90" r="{{ $radius }}" fill="none" stroke="url(#ringGrad)" stroke-width="24" stroke-linecap="round"
                                    stroke-dasharray="{{ round($arc, 2) }} {{ round($circ, 2) }}" transform="rotate(-90 90 90)" />
                        @endif
                    </svg>
                    <div class="gl-ring__center">
                        <strong>{{ $total }}</strong>
                        <span>{{ $total === 1 ? 'Complaint' : 'Complaints' }}</span>
                    </div>
                </div>

                <p class="gl-delta"><span class="gl-chip" style="--c: #1f8a5b">{{ $resolvedPct }}%</span> resolved</p>
                <p class="gl-sub">{{ $resolved }} of {{ $total }} complaints resolved
                    @if ($latest) &middot; last filed {{ $latest->date_submit->format('M j, Y') }} @endif
                </p>
            </section>

            {{-- Bars: complaints per month --}}
            <section class="gl-card">
                <div class="gl-head gl-head--split">
                    <div>
                        <h3>Monthly complaints</h3>
                        <p>January to December {{ now()->year }}</p>
                    </div>
                    <div class="gl-mini">
                        <div><small>This year</small><b>{{ $yearTotal }}</b></div>
                        <div><small>Busiest month</small><b>{{ $busiest }}</b></div>
                    </div>
                </div>

                <div class="gl-legend">
                    <span><i></i>Complaints filed</span>
                    <span>Total <b>{{ $yearTotal }}</b></span>
                </div>

                <div class="gl-bars">
                    @foreach ($monthly as $i => $count)
                        <div class="gl-bar">
                            <div class="gl-bar__track">
                                <div class="gl-bar__fill {{ $count ? '' : 'is-empty' }}" style="height: {{ $count ? max(round($count / $max * 100), 8) : 0 }}%">
                                    @if ($count)<span class="gl-bar__val">{{ $count }}</span>@endif
                                </div>
                            </div>
                            <span class="gl-bar__lbl">{{ $labels[$i] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Status cards --}}
        <div class="gl-stats">
            @foreach ($stats as $s)
                @php $pct = round($s['value'] / $total * 100); @endphp
                <article class="gl-card gl-stat" style="--c: {{ $s['color'] }}">
                    <div class="gl-stat__row">
                        <p>{{ $s['label'] }}</p>
                        <span class="gl-icon"><x-icon :name="$s['icon']" :size="18" /></span>
                    </div>
                    <p class="gl-stat__value">{{ $s['value'] }}</p>
                    <p class="gl-delta"><span class="gl-chip">{{ $pct }}%</span> of your complaints</p>
                </article>
            @endforeach
        </div>

        <div class="gl-bottom">
            {{-- Categories --}}
            <section class="gl-card">
                <div class="gl-head">
                    <h3>By category</h3>
                    <p>What you reported most</p>
                </div>
                <ul class="gl-cats">
                    @foreach ($categories as $c)
                        <li>
                            <div class="gl-cats__row"><span>{{ $c['name'] }}</span><b>{{ $c['total'] }}</b></div>
                            <div class="gl-cats__bar"><i style="width: {{ round($c['total'] / $maxCat * 100) }}%"></i></div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Recent complaints --}}
            <section class="gl-card">
                <div class="gl-head gl-head--split">
                    <div>
                        <h3>Recent complaints</h3>
                        <p>Your latest filings and their status</p>
                    </div>
                    <a href="{{ route('complaints.index') }}" class="gl-link">View all</a>
                </div>
                <div class="table-wrap" style="margin-top: 12px">
                    <table class="table">
                        <thead>
                            <tr><th>ID</th><th>Category</th><th>Description</th><th>Filed</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($recent as $c)
                                <tr>
                                    <td><a href="{{ route('complaints.show', $c->complaintID) }}">{{ $c->complaintID }}</a></td>
                                    <td>{{ $c->category->category_Name ?? '-' }}</td>
                                    <td class="gl-ellipsis">{{ $c->description }}</td>
                                    <td>{{ $c->date_submit->format('M j, Y') }}</td>
                                    <td><x-status-badge :status="$c->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    @endif
</div>
@endsection