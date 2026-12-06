<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | SUMBONG</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
<div class="auth">

    {{-- Left: branding panel --}}
    <aside class="auth__brand">
        <div class="auth__brand-inner">
            @if (file_exists(public_path('images/logo.png')))
                <img class="auth__logo" src="{{ asset('images/logo.png') }}" alt="Barangay logo">
            @else
                {{-- Placeholder: put your barangay seal at public/images/logo.png --}}
                <svg class="auth__logo" viewBox="0 0 96 96" aria-hidden="true">
                    <circle cx="48" cy="48" r="45" fill="#fff"/>
                    <circle cx="48" cy="48" r="39" fill="none" stroke="#232d80" stroke-width="3"/>
                    <path d="M28 34h40a6 6 0 0 1 6 6v16a6 6 0 0 1-6 6H46l-12 10V62h-6a6 6 0 0 1-6-6V40a6 6 0 0 1 6-6z" fill="#232d80"/>
                    <circle cx="38" cy="48" r="3" fill="#fff"/><circle cx="48" cy="48" r="3" fill="#fff"/><circle cx="58" cy="48" r="3" fill="#fff"/>
                </svg>
            @endif

            <h2 class="auth__title">SUMBONG</h2>
            <p class="auth__tagline">Smart Urban Monitoring &amp; Barangay Online Notification Gateway</p>
        </div>

        <p class="auth__foot">
            Report community concerns and track their progress through a centralized
            and user-friendly system, without visiting the barangay office.
        </p>
    </aside>

    {{-- Right: form panel --}}
    <main class="auth__panel">
        <div class="auth__card">
            @yield('content')
        </div>
    </main>

</div>
</body>
</html>
