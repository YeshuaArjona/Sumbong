@extends('layouts.admin')

@section('title', 'Dashboard')

@section('subtitle')
    Complaint Overview for {{ $year }}.
@endsection

@section('content')
    @php
        $routeHas     = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
        $catMonthName = $monthNames[$catMonth];
        $catMax       = max((int) $categories->max('total'), 1);
        $catTotal     = (int) $categories->sum('total');
        $barMax       = max(max($monthly), 1);
        $filtered     = $term !== '' || $status !== null || $sort === 'oldest';

        // The controller sends Total first, then the four statuses.
        $statusCards = array_slice($cards, 1);
        $resolvedValue = (int) (collect($cards)->firstWhere('label', 'Resolved')['value'] ?? 0);
        $resolvedPct   = $total > 0 ? round($resolvedValue / $total * 100) : 0;

        $listRoute = $routeHas('admin.complaints.index');
        $totalHref = $listRoute ? route('admin.complaints.index', ['year' => $year]) : null;
        $totalTag  = $totalHref ? 'a' : 'div';
    @endphp

    {{-- A. Status overview: Total on the left, the four statuses on the right --}}
    <section class="gl-card adm-overview" aria-label="Complaint status overview for {{ $year }}">
        {{-- Left: Total Complaints --}}
        <{{ $totalTag }} @if ($totalHref) href="{{ $totalHref }}" @endif class="adm-total {{ $totalHref ? 'adm-link' : '' }}">
            <div class="adm-total__top">
                <span>Total Complaints</span>
            </div>
            <p class="adm-total__value">{{ number_format($total) }}</p>
            <p class="adm-total__note">filed in {{ $year }}</p>
            <p class="adm-total__chip"><span>{{ $resolvedPct }}%</span> resolved</p>
        </{{ $totalTag }}>

        {{-- Right: Pending, Assigned, Ongoing, Resolved --}}
        <div class="adm-statuses">
            @foreach ($statusCards as $card)
                @php
                    $href = $listRoute
                        ? route('admin.complaints.index', array_filter(['status' => $card['filter'], 'year' => $year]))
                        : null;
                    $tag = $href ? 'a' : 'div';
                    $pct = $total > 0 ? round($card['value'] / $total * 100) : 0;
                @endphp
                <{{ $tag }} @if ($href) href="{{ $href }}" @endif
                    class="adm-status {{ $href ? 'adm-link' : '' }}" style="--c: {{ $card['color'] }}">
                    <div class="adm-status__row">
                        <p class="adm-status__label">{{ $card['label'] }}</p>
                        <span class="gl-icon"><x-icon :name="$card['icon']" :size="18" /></span>
                    </div>
                    <div class="adm-status__row adm-status__row--end">
                        <p class="adm-status__value">{{ number_format($card['value']) }}</p>
                        <span class="gl-chip">{{ $pct }}%</span>
                    </div>
                </{{ $tag }}>
            @endforeach
        </div>
    </section>

    <div class="adm-charts">
        {{-- 1. Yearly Complaint Overview --}}
        <section class="gl-card" id="yearly-overview">
            <div class="gl-head gl-head--split">
                <div>
                    <h3>Yearly Complaint Overview</h3>
                    <p>Complaints submitted per month, January to December {{ $year }}</p>
                </div>
                <div class="adm-tools">
                    <form method="GET" action="{{ route('admin.dashboard') }}#yearly-overview" class="adm-inline">
                        @include('admin.partials.keep-query', ['except' => ['year']])
                        <label>Year
                            <select name="year" class="picker" onchange="this.form.submit()">
                                @foreach ($years as $y)
                                    <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                                @endforeach
                            </select>
                        </label>
                        <noscript><button type="submit" class="btn btn--primary">Apply</button></noscript>
                    </form>
                    <div class="gl-mini">
                        <div><small>Total</small><b>{{ number_format($yearTotal) }}</b></div>
                        <div><small>Busiest</small><b>{{ $busiest ?? '-' }}</b></div>
                        <div><small>Quietest</small><b>{{ $quietest ?? '-' }}</b></div>
                    </div>
                </div>
            </div>

            <div class="gl-legend">
                <span><i></i>Complaints submitted</span>
                @if ($lastMonth < 12)
                    <span>Quietest counts January to {{ $labels[$lastMonth - 1] }} only</span>
                @endif
            </div>

            <div class="gl-bars">
                @foreach ($monthly as $i => $count)
                    <div class="gl-bar">
                        <div class="gl-bar__track">
                            <div class="gl-bar__fill {{ $count ? '' : 'is-empty' }}"
                                 style="height: {{ $count ? max(round($count / $barMax * 100), 8) : 0 }}%">
                                @if ($count)<span class="gl-bar__val">{{ $count }}</span>@endif
                            </div>
                        </div>
                        <span class="gl-bar__lbl">{{ $labels[$i] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 2. Top Complaint Categories (month + year filter lives here) --}}
        <section class="gl-card" id="top-categories">
            <div class="gl-head">
                <h3>Top Complaint Categories</h3>
                <p>{{ $catMonthName }} {{ $catYear }} &middot; {{ $catTotal }} {{ $catTotal === 1 ? 'complaint' : 'complaints' }}</p>
            </div>

            <form method="GET" action="{{ route('admin.dashboard') }}#top-categories" class="adm-inline" style="margin-top: 14px">
                @include('admin.partials.keep-query', ['except' => ['cat_month', 'cat_year']])
                <label>Month
                    <select name="cat_month" class="picker" onchange="this.form.submit()">
                        @foreach ($monthNames as $num => $name)
                            <option value="{{ $num }}" @selected($num === $catMonth)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Year
                    <select name="cat_year" class="picker" onchange="this.form.submit()">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected($y === $catYear)>{{ $y }}</option>
                        @endforeach
                    </select>
                </label>
                <noscript><button type="submit" class="btn btn--primary">Apply</button></noscript>
            </form>

            @if ($categories->isEmpty())
                <p class="muted" style="margin-top: 18px">No complaints were submitted in {{ $catMonthName }} {{ $catYear }}.</p>
            @else
                <ul class="gl-cats">
                    @foreach ($categories as $c)
                        <li>
                            <div class="gl-cats__row">
                                <span>{{ $c->name }}</span>
                                <b>{{ $c->total }} <small class="muted">({{ round($c->total / $catTotal * 100) }}%)</small></b>
                            </div>
                            <div class="gl-cats__bar"><i style="width: {{ round($c->total / $catMax * 100) }}%"></i></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- 3. Complaints Overview --}}
    <div class="gl-bottom adm-one">
        <section class="gl-card" id="complaints-overview">
            <div class="gl-head">
                <h3>Complaints Overview</h3>
                <p>Complaints submitted by residents</p>
                <p class="adm-note">Pending = Submitted or Under Review &middot; Assigned = Approved &middot; Ongoing = Action in Progress</p>
            </div>

            <form method="GET" action="{{ route('admin.dashboard') }}#complaints-overview" class="toolbar adm-toolbar">
                @include('admin.partials.keep-query', ['except' => ['q', 'status', 'sort', 'page']])

                <label class="toolbar__search">
                    <x-icon name="search" :size="18" />
                    <input type="search" name="q" value="{{ $term }}" placeholder="Search by ticket ID or complainant name">
                </label>

                <select name="status" class="picker" aria-label="Filter by status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (array_keys(\App\Models\Complaint::STATUS_GROUPS) as $group)
                        <option value="{{ $group }}" @selected($status === $group)>{{ $group }}</option>
                    @endforeach
                </select>

                <select name="sort" class="picker" aria-label="Sort by date submitted" onchange="this.form.submit()">
                    <option value="newest" @selected($sort === 'newest')>Newest to Oldest (Descending)</option>
                    <option value="oldest" @selected($sort === 'oldest')>Oldest to Newest (Ascending)</option>
                </select>

                <button type="submit" class="btn btn--primary">Search</button>

                @if ($filtered)
                    <a class="btn btn--ghost"
                       href="{{ route('admin.dashboard', request()->only(['year', 'cat_year', 'cat_month'])) }}#complaints-overview">Clear</a>
                @endif
            </form>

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
                                <th>Ticket ID</th><th>Complainant</th><th>Category</th>
                                <th>Date Submitted</th><th>Status</th><th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($complaints as $c)
                                @php
                                    $detailUrl = $routeHas('admin.complaints.show') ? route('admin.complaints.show', $c->complaintID) : null;
                                    $assignUrl = $routeHas('admin.complaints.assign') ? route('admin.complaints.assign', $c->complaintID) : null;
                                    $needsResponder = $c->status !== 'Resolved' && (int) $c->active_responders_count === 0;
                                @endphp
                                <tr>
                                    <td>@if ($detailUrl)<a href="{{ $detailUrl }}">{{ $c->complaintID }}</a>@else<b>{{ $c->complaintID }}</b>@endif</td>
                                    <td>{{ $c->user->name ?? '-' }}</td>
                                    <td>{{ $c->category->category_Name ?? '-' }}</td>
                                    <td>{{ $c->date_submit->format('M j, Y') }}</td>
                                    <td><x-status-badge :status="$c->status" /></td>
                                    <td>
                                        <div class="adm-actions">
                                            @if ($detailUrl)
                                                <a class="link-btn" href="{{ $detailUrl }}">View Details</a>
                                            @else
                                                <span class="link-btn is-soon" title="Available soon">View Details</span>
                                            @endif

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
    </div>
@endsection