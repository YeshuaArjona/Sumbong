<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | SUMBONG Admin</title>

    {{-- Apply the saved sidebar state before the page paints (no flicker). --}}
    <script>
        try {
            if (localStorage.getItem('sumbong-sidebar') === 'collapsed' || window.innerWidth <= 860) {
                document.documentElement.classList.add('sb-collapsed');
            }
        } catch (e) {}
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <div class="bg-blobs" aria-hidden="true"></div>

    @include('admin.partials.sidebar')

    <div class="main">
        <div class="glass-page">
            <div class="glass-bg" aria-hidden="true"></div>

            <header class="topbar">
                <div>
                    <h1 class="page-title">@yield('title', 'Dashboard')</h1>
                    <p class="page-sub">@yield('subtitle')</p>
                </div>
                <div class="topbar__actions">
                    @yield('actions')
                </div>
            </header>

            @include('admin.partials.alerts')

            @yield('content')
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>