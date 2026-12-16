<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('page_title') | MediClash</title>
    <link rel="stylesheet" href="{{ asset('css/mediclash.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mediclash-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mediclash-player-detail.css') }}">
    @stack('scripts')
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('game.dashboard.index') }}">
            <span class="brand-mark" aria-hidden="true">M</span>
            <div>
                <strong>MediClash</strong>
                <small>Administration Portal</small>
            </div>
        </a>

        <nav aria-label="Menu utama" class="portal-nav">
            <p class="nav-label">Overview</p>
            <a class="nav-link {{ request()->routeIs('game.dashboard.*') ? 'selected' : '' }}"
               href="{{ route('game.dashboard.index') }}"
               @if (request()->routeIs('game.dashboard.*')) aria-current="page" @endif>
                Dashboard
            </a>

            <p class="nav-label">Management</p>
            <a class="nav-link {{ request()->routeIs('game.players.*') ? 'selected' : '' }}"
               href="{{ route('game.players.index') }}"
               @if (request()->routeIs('game.players.*')) aria-current="page" @endif>
                Players
            </a>

            <p class="nav-label">System</p>
            <a class="nav-link {{ request()->routeIs('game.activity.*') ? 'selected' : '' }}"
               href="{{ route('game.activity.index') }}"
               @if (request()->routeIs('game.activity.*')) aria-current="page" @endif>
                Activity Log
            </a>
        </nav>

        <div class="sidebar-footer">
            <span class="dot" aria-hidden="true"></span>
            Local development
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <span>MediClash / @yield('page_title')</span>
            <div class="admin-actions">
                <span class="admin-name">{{ auth('game_admin')->user()->username }}</span>
                <form method="POST" action="{{ route('game.admin.logout') }}" class="admin-logout">
                    @csrf
                    <button type="submit" class="logout-button">Logout</button>
                </form>
            </div>
        </header>

        @yield('content')

        <p class="footnote">MediClash v0.8.1 · Waktu ditampilkan dalam WIB.</p>
    </main>
</div>

@stack('dialogs')
</body>
</html>
