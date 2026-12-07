@php
    $user   = auth()->user();
    $total  = $user->complaintCount();

    $main = [
        ['route' => 'home',              'match' => 'home',              'icon' => 'grid',      'label' => 'Dashboard'],
        ['route' => 'complaints.index',  'match' => 'complaints.index',  'icon' => 'list',      'label' => 'My Complaints', 'badge' => $total],
        ['route' => 'complaints.create', 'match' => 'complaints.create', 'icon' => 'file-plus', 'label' => 'File a Complaint'],
        ['route' => 'complaints.show',   'match' => 'complaints.show',   'icon' => 'file-text', 'label' => 'Complaint Details'],
    ];
@endphp

<aside class="sidebar" aria-label="Main navigation">
    <div class="sidebar__glass">

        <div class="sb-brand">
            @if (file_exists(public_path('images/logo.png')))
                <img class="sb-brand__logo" src="{{ asset('images/logo.png') }}" alt="Barangay logo">
            @else
                <span class="sb-brand__logo sb-brand__logo--default"><x-icon name="message" :size="22" /></span>
            @endif
            <div class="sb-brand__text">
                <strong>SUMBONG</strong>
                <span>Citizen portal</span>
            </div>
        </div>

        <nav class="sb-nav" id="navList">
            <p class="sb-section">Main</p>

            @foreach ($main as $item)
                <a href="{{ route($item['route']) }}"
                   class="nav-link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}"
                   data-label="{{ $item['label'] }}" title="{{ $item['label'] }}">
                    <x-icon :name="$item['icon']" />
                    <span class="nav-link__label">{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))
                        <span class="nav-badge">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach

            <p class="sb-section">Account</p>

            <a href="{{ route('profile.edit') }}"
               class="nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
               data-label="My Profile" title="My Profile">
                <x-icon name="user" />
                <span class="nav-link__label">My Profile</span>
            </a>
        </nav>

        <div class="sb-footer">
            <div class="night">
                <x-icon name="moon" :size="20" />
                <span class="night__text">Night mode</span>
                <button type="button" class="switch" id="themeSwitch" role="switch" aria-checked="false" aria-label="Night mode"><span></span></button>
            </div>

            <div class="sb-user">
                <div class="user-menu" id="userMenu">
                    <a href="{{ route('profile.edit') }}" class="user-menu__item"><x-icon name="user" :size="18" /> My profile</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="user-menu__item"><x-icon name="log-out" :size="18" /> Sign out</button>
                    </form>
                </div>

                <button type="button" class="user-card" id="userCard" aria-haspopup="true" aria-expanded="false">
                    <span class="avatar">{{ $user->initials() }}</span>
                    <span class="user-card__text">
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $user->email }}</small>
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
