<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Players | MediClash</title>

    <link rel="stylesheet" href="{{ asset('css/mediclash.css') }}">
</head>

<body>

<div class="shell">

    <!-- SIDEBAR -->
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

            <a class="nav-link selected"
               href="{{ route('game.players.index') }}"
               aria-current="page">
                Players
            </a>

        </nav>

        <div class="sidebar-footer">
            <span class="dot"></span>
            Local development
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">

<header class="topbar">

    <span>MediClash / Players</span>

    <div class="admin-actions">

        <span class="admin-name">
            {{ auth('game_admin')->user()->username }}
        </span>

        <span class="version">
            UPDATE 0.4
        </span>

        <form method="POST"
              action="{{ route('game.admin.logout') }}"
              class="admin-logout">

            @csrf

            <button type="submit"
                    class="logout-button">
                Logout
            </button>

        </form>

    </div>

</header>


        <!-- PAGE TITLE -->
        <section class="intro">

            <p class="eyebrow">PLAYER DIRECTORY</p>

            <h1>Player Management</h1>

            <p>
                Pantau akun pemain dan statusnya
                dari database MediClash.
            </p>

        </section>

        <!-- STATISTICS -->
        <section class="stats" aria-label="Statistik akun">

            <article class="stat">
                <span>Total pemain</span>

                <strong>
                    {{ number_format($stats['total']) }}
                </strong>

                <small>Seluruh akun terdaftar</small>
            </article>

            <article class="stat">
                <span>Akun aktif</span>

                <strong class="green">
                    {{ number_format($stats['active']) }}
                </strong>

                <small>Status active</small>
            </article>

            <article class="stat">
                <span>Akun diblokir</span>

                <strong class="red">
                    {{ number_format($stats['banned']) }}
                </strong>

                <small>Status banned</small>
            </article>

        </section>

        <!-- PLAYER TABLE -->
        <section class="panel" aria-labelledby="players-heading">

            <div class="panel-heading">

                <div>
                    <h2 id="players-heading">
                        Daftar pemain
                    </h2>

                    <p>
                        {{ $players->total() }} akun ditemukan
                    </p>
                </div>

                <!-- SEARCH -->
                <form class="search"
                      action="{{ route('game.players.index') }}"
                      method="GET">

                    <label class="sr-only" for="q">
                        Cari username
                    </label>

                    <input
                        id="q"
                        type="search"
                        name="q"
                        maxlength="20"
                        value="{{ $search }}"
                        placeholder="Cari username..."
                    >

                    <button type="submit">
                        Cari
                    </button>

                    @if ($search !== '')
                        <a class="reset"
                           href="{{ route('game.players.index') }}">
                            Reset
                        </a>
                    @endif

                </form>

            </div>

            <div class="table-scroll">

                <table>

                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Username</th>
                            <th scope="col">Status</th>
                            <th scope="col">Terdaftar</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse ($players as $player)

                        <tr>

                            <td class="muted">
                                #{{ $player->id }}
                            </td>

                            <td class="username">
                                {{ $player->username }}
                            </td>

                            <td>
                                <span class="status {{ $player->status === 'active' ? 'active' : ($player->status === 'banned' ? 'banned' : 'unknown') }}">
                                    {{ $player->status }}
                                </span>
                            </td>

                            <td class="muted">
                                {{ $player->created_at?->format('d M Y, H:i') ?? '—' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="empty">

                                <strong>
                                    {{ $search !== '' ? 'Tidak ada hasil pencarian' : 'Belum ada pemain' }}
                                </strong>

                                <p>
                                    {{ $search !== '' ? 'Coba username lain atau reset pencarian.' : 'Data akun akan muncul di sini setelah tersimpan di database.' }}
                                </p>

                            </td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

            <!-- PAGINATION -->
            <footer class="panel-footer">

                <span>
                    Menampilkan
                    {{ $players->firstItem() ?? 0 }}–
                    {{ $players->lastItem() ?? 0 }}
                    dari {{ $players->total() }} akun
                </span>

                @if ($players->hasPages())

                    <nav class="pagination"
                         aria-label="Halaman daftar pemain">

                        @if ($players->previousPageUrl())

                            <a href="{{ $players->previousPageUrl() }}">
                                Sebelumnya
                            </a>

                        @else

                            <span class="inactive">
                                Sebelumnya
                            </span>

                        @endif

                        <span>
                            {{ $players->currentPage() }}
                            /
                            {{ $players->lastPage() }}
                        </span>

                        @if ($players->nextPageUrl())

                            <a href="{{ $players->nextPageUrl() }}">
                                Berikutnya
                            </a>

                        @else

                            <span class="inactive">
                                Berikutnya
                            </span>

                        @endif

                    </nav>

                @endif

            </footer>

        </section>

        <p class="footnote">
            MediClash Administration · Protected Area.
            Fitur tambah, edit, dan hapus pemain
            akan tersedia pada update berikutnya.
        </p>

    </main>

</div>

</body>
</html>