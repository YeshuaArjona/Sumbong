@php
    /** @var \App\Models\User $admin */
    $admin = auth()->user();

    // Complaints still waiting for the admin: Submitted + Under Review ("Pending").
    $pending = \App\Models\Complaint::whereIn('status', ['Submitted', 'Under Review'])->count();

    // The route names below are the ones the next phases will create.
    $sections = [ 'Main' => [
    ['route' => 'admin.dashboard',          'match' => 'admin.dashboard',     'icon' => 'grid',  'label' => 'Dashboard'],
    ['route' => 'admin.complaints.index',   'match' => 'admin.complaints.*',  'icon' => 'list',  'label' => 'Complaints', 'badge' => $pending],
    ['route' => 'admin.assignments.index',  'match' => 'admin.assignments.*', 'icon' => 'siren', 'label' => 'Complaint Responder'],
    ['route' => 'admin.departments.index', 'match' => 'admin.departments.*', 'icon' => 'building',    'label' => 'Departments'],
],
        'Manage' => [
            ['route' => 'admin.responders.index', 'match' => 'admin.responders.*', 'icon' => 'shield',    'label' => 'Responders'],
            ['route' => 'admin.users.index',      'match' => 'admin.users.*',      'icon' => 'users',     'label' => 'Users'],
        ],
        'Insights' => [
            ['route' => 'admin.reports.index',    'match' => 'admin.reports.*',    'icon' => 'bar-chart', 'label' => 'Reports'],
            ['route' => 'admin.logs.index',       'match' => 'admin.logs.*',       'icon' => 'activity',  'label' => 'Activity Logs'],
        ],
        'Account' => [
            ['route' => 'admin.profile.edit',     'match' => 'admin.profile.*',    'icon' => 'user',      'label' => 'My Profile'],
        ],
    ];
@endphp

<aside class="sidebar" aria-label="Admin navigation">
    <div class="sidebar__glass">

        <div class="sb-brand">
            @if (file_exists(public_path('images/logo.png')))
                <img class="sb-brand__logo" src="{{ asset('images/logo.png') }}" alt="Barangay logo">
            @else
                <span class="sb-brand__logo sb-brand__logo--default"><x-icon name="message" :size="22" /></span>
            @endif
            <div class="sb-brand__text">
                <strong>SUMBONG</strong>
                <span>Admin portal</span>
            </div>
        </div>

        <nav class="sb-nav" id="navList">
            @foreach ($sections as $heading => $items)
                <p class="sb-section">{{ $heading }}</p>

                @foreach ($items as $item)
                    @if (\Illuminate\Support\Facades\Route::has($item['route']))
                        <a href="{{ route($item['route']) }}"
                           class="nav-link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}"
                           data-label="{{ $item['label'] }}" title="{{ $item['label'] }}">
                            <x-icon :name="$item['icon']" />
                            <span class="nav-link__label">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="nav-badge">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @else
                        {{-- Page not built yet: shown dimmed, becomes a link once its route exists. --}}
                        <span class="nav-link is-soon" aria-disabled="true" title="{{ $item['label'] }} (coming soon)">
                            <x-icon :name="$item['icon']" />
                            <span class="nav-link__label">{{ $item['label'] }}</span>
                            <span class="nav-soon">Soon</span>
                        </span>
                    @endif
                @endforeach
            @endforeach
        </nav>

        <div class="sb-footer">
            <div class="sb-user">
                <div class="user-menu" id="userMenu">
                    @if (\Illuminate\Support\Facades\Route::has('admin.profile.edit'))
                        <a href="{{ route('admin.profile.edit') }}" class="user-menu__item"><x-icon name="user" :size="18" /> My profile</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="user-menu__item"><x-icon name="log-out" :size="18" /> Sign out</button>
                    </form>
                </div>

                <button type="button" class="user-card" id="userCard" aria-haspopup="true" aria-expanded="false">
                    <span class="avatar">{{ $admin->initials() }}</span>
                    <span class="user-card__text">
                        <strong>{{ $admin->name }}</strong>
                        <small>Administrator</small>
                    </span>
                    <x-icon name="chevrons-up-down" :size="18" class="user-card__chev" />
                </button>
            </div>
        </div>
    </div>

    <button type="button" class="sb-toggle" id="sbToggle" aria-label="Collapse or expand the sidebar">
        <x-icon name="chevron-left" :size="16" />
    </button>
</aside>