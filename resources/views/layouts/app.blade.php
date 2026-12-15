<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
<aside class="sidebar">
    <a class="sidebar-brand" href="{{ route('dashboard') }}">
        <span class="brand-mark">T</span>
        <span><strong>Welcome</strong><small>Dashboard</small></span>
    </a>
    <div class="sidebar-user">
        <span class="user-avatar">{{ strtoupper(substr(auth()->user()->username, 0, 1)) }}</span>
        <span><small>Signed in as</small><strong>{{ auth()->user()->username }}</strong></span>
    </div>
    <p class="sidebar-label">WORKSPACE</p>
    <nav class="sidebar-nav" aria-label="Workspace navigation">
        <a href="{{ route('dashboard') }}" @class(['nav-item', 'active' => request()->routeIs('dashboard')])>Overview</a>
        <a href="{{ route('profile.edit') }}" @class(['nav-item', 'active' => request()->routeIs('profile.*')])>Profile</a>
        <a href="{{ route('settings.edit') }}" @class(['nav-item', 'active' => request()->routeIs('settings.*')])>Settings</a>
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('admin.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.*')])>Admin</a>
        @endif
    </nav>
    <p class="sidebar-label game-sidebar-label">GAME</p>
    <details class="sidebar-game-group" open>
        <summary class="sidebar-category">Valorant</summary>
        <nav class="sidebar-nav" aria-label="Valorant navigation">
            <a href="{{ route('riot.index') }}" @class(['nav-item', 'nav-item-child', 'active' => request()->routeIs('riot.*')])>Riot IDs</a>
            <a href="{{ route('saved-ids.index') }}" @class(['nav-item', 'nav-item-child', 'active' => request()->routeIs('saved-ids.*')])>Save IDs</a>
        </nav>
    </details>
    <div class="sidebar-footer">
        <span class="sidebar-role">{{ auth()->user()->role === 'admin' ? 'Administrator' : 'Member account' }}</span>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="logout-button" type="submit">Log Out</button>
        </form>
    </div>
</aside>
@endauth
@if(session('status'))
    <div class="status-overlay{{ session('status_theme') === 'dark' ? ' status-overlay-dark' : '' }}" id="status-popup">
        <p class="notice success" role="status" aria-live="polite">{{ session('status') }}</p>
    </div>
@endif
<main @auth class="app-main" @else class="auth-main" @endauth>
    @if($errors->any())
        <div class="notice error" role="alert">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    @yield('content')
</main>
@if(session('status'))
    <script>
        window.setTimeout(() => {
            const popup = document.querySelector('#status-popup');
            popup?.classList.add('is-hiding');
            window.setTimeout(() => popup?.remove(), 250);
        }, 2500);
    </script>
@endif
<script>
    (() => {
        const group = document.querySelector('.sidebar-game-group');
        if (!group) return;

        const key = 'sidebar-valorant-open';
        const savedState = sessionStorage.getItem(key);
        if (savedState !== null) group.open = savedState === 'true';

        group.addEventListener('toggle', () => {
            sessionStorage.setItem(key, String(group.open));
        });
    })();
</script>
</body>
</html>
