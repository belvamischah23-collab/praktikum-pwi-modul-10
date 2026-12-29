<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('page_title') | MediClash</title>
    <link rel="stylesheet" href="{{ asset('css/mediclash.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mediclash-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mediclash-player-detail.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mediclash-usability.css') }}?v=0.8.2.3">
    <script defer src="{{ asset('js/mediclash-sidebar.js') }}?v=0.8.2.3"></script>
    <link rel="stylesheet" href="{{ asset('css/mediclash-cards.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mediclash-theme.css') }}?v=1.1">
    @stack('styles')
    @stack('scripts')
</head>
<body>
<div class="shell">
    <div class="sidebar-rail">
        <aside class="sidebar" id="admin-sidebar" aria-label="Navigasi admin">
            <div class="sidebar-brand-row">
                <a class="brand" href="{{ route('game.dashboard.index') }}">
                    <span class="brand-logo-badge" aria-hidden="true">
                        <img src="{{ asset('images/mediclash/logo.png') }}" alt="">
                    </span>
                    <div>
                        <strong>MediClash</strong>
                        <small>Administration Portal</small>
                    </div>
                </a>
                <button type="button" class="sidebar-close" id="sidebar-close" aria-label="Tutup menu" hidden>×</button>
            </div>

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

                <a class="nav-link {{ request()->routeIs('game.cards.*') ? 'selected' : '' }}"
                   href="{{ route('game.cards.index') }}"
                   @if (request()->routeIs('game.cards.*')) aria-current="page" @endif>
                    Cards
                </a>

                <a class="nav-link {{ request()->routeIs('game.battles.*') ? 'selected' : '' }}"
                   href="{{ route('game.battles.index') }}"
                   @if (request()->routeIs('game.battles.*')) aria-current="page" @endif>
                    Battle Log
                </a>

                <a class="nav-link {{ request()->routeIs('game.story.*') ? 'selected' : '' }}"
                   href="{{ route('game.story.index') }}"
                   @if (request()->routeIs('game.story.*')) aria-current="page" @endif>
                    Story Progress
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
    </div>

    <button type="button" class="sidebar-backdrop" id="sidebar-backdrop"
            aria-label="Tutup menu" tabindex="-1" hidden></button>

    <main class="main" id="admin-main">
        <header class="topbar">
            <div class="topbar-navigation">
                <button type="button" class="sidebar-toggle" id="sidebar-toggle"
                        aria-controls="admin-sidebar" aria-expanded="true"
                        aria-label="Tutup menu" hidden>
                    <span class="menu-bars" aria-hidden="true"></span>
                </button>
                <span class="topbar-path">MediClash / @yield('page_title')</span>
            </div>
            <div class="admin-actions">
                <span class="admin-name">{{ auth('game_admin')->user()->username }}</span>
                <form method="POST" action="{{ route('game.admin.logout') }}" class="admin-logout">
                    @csrf
                    <button type="submit" class="logout-button">Logout</button>
                </form>
            </div>
        </header>

        @yield('content')

        <p class="footnote">MediClash v0.11.3 · Waktu ditampilkan dalam WIB.</p>
    </main>
</div>

@stack('dialogs')
</body>
</html>
