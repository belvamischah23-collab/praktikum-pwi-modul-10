<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MediClash') | MediClash</title>
    <link rel="stylesheet" href="{{ asset('css/mediclash.css') }}">
</head>
<body>

<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">M</span>
            <div>
                <strong>MediClash</strong>
                <small>Administration Portal</small>
            </div>
        </div>

        <p class="nav-label">WORKSPACE</p>

        <nav aria-label="Menu utama">
            <a class="nav-link {{ request()->routeIs('game.dashboard') ? 'selected' : '' }}"
               href="{{ route('game.dashboard') }}">
                Dashboard
            </a>
            <a class="nav-link {{ request()->routeIs('game.players.*') ? 'selected' : '' }}"
               href="{{ route('game.players.index') }}">
                Players
            </a>
            <a class="nav-link {{ request()->routeIs('game.cards.*') ? 'selected' : '' }}"
               href="{{ route('game.cards.index') }}">
                Cards
            </a>
            <a class="nav-link {{ request()->routeIs('game.battles.*') ? 'selected' : '' }}"
               href="{{ route('game.battles.index') }}">
                Battles
            </a>
        </nav>

        <div class="sidebar-footer">
            <span class="dot"></span>
            Local development
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <span>@yield('breadcrumb', 'MediClash')</span>

            <div class="admin-actions">
                <span class="admin-name">
                    {{ auth('game_admin')->user()?->username }}
                </span>
                <span class="version">UPDATE 0.5</span>
                <form method="POST" action="{{ route('game.admin.logout') }}" class="admin-logout">
                    @csrf
                    <button type="submit" class="logout-button">Logout</button>
                </form>
            </div>
        </header>

        @if (session('message'))
            <div class="alert-success" style="margin-top: 20px;">
                {{ session('message') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-error" style="margin-top: 20px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')

        <p class="footnote">
            MediClash Administration · Protected Area · Unity Backend Portal.
        </p>
    </main>
</div>

</body>
</html>
