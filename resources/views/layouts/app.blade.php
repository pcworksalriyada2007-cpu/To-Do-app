<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F2F2F7">
    <script>
        // Light / night: use the saved choice, else follow the phone or computer setting.
        // Runs before the page is drawn, so there is no white flash in night mode.
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('theme'); } catch (e) {}
            var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
            document.querySelector('meta[name="theme-color"]').setAttribute('content', dark ? '#0E0E12' : '#F2F2F7');
        })();
    </script>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="To Do">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
    <title>@yield('title', 'Tasks') · {{ config('app.name') }}</title>
</head>
<body>
<header class="topbar">
    <a href="{{ auth()->check() ? route('tasks.index') : url('/') }}" class="brand">
        <span class="brand-mark"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></span>
        {{ config('app.name') }}
    </a>

    @auth
        @php($isTasks = request()->routeIs('tasks.*') && ! request()->routeIs('tasks.trash'))
        <nav class="tabs" aria-label="Main">
            <a href="{{ route('tasks.index') }}" class="{{ $isTasks ? 'active' : '' }}" @if ($isTasks) aria-current="page" @endif>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4" cy="6" r="1.2" fill="currentColor"/><circle cx="4" cy="12" r="1.2" fill="currentColor"/><circle cx="4" cy="18" r="1.2" fill="currentColor"/></svg>Tasks
            </a>
            <a href="{{ route('triggers.index') }}" class="{{ request()->routeIs('triggers.*') ? 'active' : '' }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>Triggers
            </a>
            <a href="{{ route('contacts.index') }}" class="{{ request()->routeIs('contacts.*') ? 'active' : '' }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 12 0v1M16 4.1a4 4 0 0 1 0 7.8M22 21v-1a6 6 0 0 0-4-5.6"/></svg>Contacts
            </a>
            <a href="{{ route('notifications.edit') }}" class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>Alerts
            </a>
            <a href="{{ route('tasks.trash') }}" class="{{ request()->routeIs('tasks.trash') ? 'active' : '' }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>Trash
            </a>
        </nav>
    @endauth

    <div class="top-actions">
        <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch light / night mode" title="Light / night">
            <svg class="theme-moon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            <svg class="theme-sun" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        </button>
        @auth
            <span class="username">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-light btn-sm">Log out</button>
            </form>
        @endauth
    </div>
</header>

<main class="container">
    @if (session('status'))
        <div class="status" role="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>

<script>
    // The light / night button: switch, remember the choice on this device.
    (function () {
        var root = document.documentElement;
        var meta = document.querySelector('meta[name="theme-color"]');
        function apply(theme) {
            root.setAttribute('data-theme', theme);
            meta.setAttribute('content', theme === 'dark' ? '#0E0E12' : '#F2F2F7');
        }
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                apply(next);
                try { localStorage.setItem('theme', next); } catch (e) {}
            });
        });
        // No saved choice yet: follow the system when it changes (e.g. night mode at sunset).
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
            var saved = null;
            try { saved = localStorage.getItem('theme'); } catch (err) {}
            if (!saved) apply(e.matches ? 'dark' : 'light');
        });
    })();
</script>
<script src="/js/push.js" defer></script>
</body>
</html>
