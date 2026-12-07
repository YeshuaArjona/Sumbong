@extends('layouts.app')

@section('title', 'Dashboard')

@section('subtitle')
    Welcome back, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}. Here is an overview of your complaints.
@endsection

@section('actions')
    <a href="{{ route('complaints.create') }}" class="btn btn--primary"><x-icon name="file-plus" :size="18" /> File a complaint</a>
@endsection

@section('content')
    @if ($toRate->count() > 0)
        <div class="alert alert--info" role="status">
            <x-icon name="check-circle" :size="18" />
            <span>
                {{ $toRate->count() }} of your complaints {{ $toRate->count() === 1 ? 'is' : 'are' }} resolved and waiting for your rating.
                <a href="{{ route('complaints.show', $toRate->first()->complaintID) }}">Rate it now</a>
            </span>
        </div>
    @endif

    <div class="hero-grid">
        <section class="hero">
            <div class="hero__head">
                <span>Total Complaints</span>
                <x-icon name="file-text" :size="20" />
            </div>
            <div class="hero__number">{{ $total }}</div>
            <p class="hero__note">{{ $total === 1 ? 'complaint' : 'complaints' }} filed so far</p>
            <div class="hero__box">
                <strong>{{ $latest ? $latest->date_submit->format('M j, Y') : 'None yet' }}</strong>
                <span>Last complaint filed</span>
            </div>
        </section>

        @php
            $cards = [
                ['label' => 'Awaiting review', 'value' => $submitted,  'icon' => 'send',         'color' => '#4f63d9'],
                ['label' => 'In progress',     'value' => $inProgress, 'icon' => 'tool',         'color' => '#f08a4b'],
                ['label' => 'Resolved',        'value' => $resolved,   'icon' => 'check-circle', 'color' => '#2fae6b'],
            ];
        @endphp
        <div class="stat-grid">
            @foreach ($cards as $card)
                @php $pct = $total ? round($card['value'] / $total * 100) : 0; @endphp
                <article class="stat" style="--c: {{ $card['color'] }}">
                    <div class="stat__top">
                        <span class="stat__icon"><x-icon :name="$card['icon']" :size="22" /></span>
                        <div>
                            <p class="stat__label">{{ $card['label'] }}</p>
                            <p class="stat__value">{{ $card['value'] }}</p>
                        </div>
                    </div>
                    <div class="stat__bar"><i style="width: {{ $pct }}%"></i></div>
                    <p class="stat__hint">{{ $pct }}% of your complaints</p>
                </article>
            @endforeach
        </div>
    </div>

    @if ($total === 0)
        <section class="card empty" style="margin-top:16px">
            <x-icon name="file-plus" :size="36" />
            <h3>You have not filed a complaint yet</h3>
            <p>Report a problem in your barangay and track its progress here.</p>
            <a href="{{ route('complaints.create') }}" class="btn btn--primary">File your first complaint</a>
        </section>
    @else
        @php
            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $max = max($monthly) ?: 1;
        @endphp
        <div class="chart-row">
            <section class="card">
                <div class="card__head">
                    <h3>Monthly complaints ({{ now()->year }})</h3>
                    <span class="pill">{{ array_sum($monthly) }} this year</span>
                </div>
                <div class="bars">
                    @foreach ($monthly as $i => $count)
                        <div class="bar">
                            <div class="bar__track">
                                <div class="bar__fill {{ $count ? '' : 'is-empty' }}" style="height: {{ $count ? max(round($count / $max * 100), 8) : 0 }}%">
                                    @if ($count)<span class="bar__val">{{ $count }}</span>@endif
                                </div>
                            </div>
                            <span class="bar__lbl">{{ $labels[$i] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card">
                <div class="card__head"><h3>By category</h3></div>
                <div class="donut-wrap">
                    <div class="donut" style="background: {{ $gradient }}">
                        <div class="donut__center"><strong>{{ $total }}</strong><span>Total</span></div>
                    </div>
                    <ul class="legend">
                        @foreach ($categories as $c)
                            <li><i style="background: {{ $c['color'] }}"></i><span>{{ $c['name'] }}</span><b>{{ $c['total'] }}</b></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>

        <section class="card" style="margin-top:16px">
            <div class="card__head">
                <h3>Recent complaints</h3>
                <a href="{{ route('complaints.index') }}" class="link-btn">View all</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Category</th><th>Description</th><th>Filed</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $c)
                            <tr>
                                <td><a href="{{ route('complaints.show', $c->complaintID) }}">{{ $c->complaintID }}</a></td>
                                <td>{{ $c->category->category_Name ?? '-' }}</td>
                                <td>{{ str($c->description)->limit(60) }}</td>
                                <td>{{ $c->date_submit->format('M j, Y') }}</td>
                                <td><x-status-badge :status="$c->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
