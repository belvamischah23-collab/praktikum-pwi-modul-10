
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Players | MediClash</title>

    <link rel="stylesheet" href="{{ asset('css/mediclash.css') }}">

    <script src="{{ asset('js/mediclash-players.js') }}" defer></script>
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

    <main class="main">

        <header class="topbar">

            <span>MediClash / Players</span>

            <div class="admin-actions">

                <span class="admin-name">
                    {{ auth('game_admin')->user()->username }}
                </span>

                <span class="version">UPDATE 0.5</span>

                <form method="POST"
                      action="{{ route('game.admin.logout') }}"
                      class="admin-logout">

                    @csrf

                    <button type="submit" class="logout-button">
                        Logout
                    </button>

                </form>

            </div>

        </header>

        <section class="intro">

            <p class="eyebrow">PLAYER DIRECTORY</p>

            <h1>Player Management</h1>

            <p>Kelola akun dan status pemain MediClash.</p>

        </section>

        @if (session('success'))
            <div class="alert-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-error" role="alert">
                <strong>Perubahan tidak dapat disimpan.</strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="stats player-stats" aria-label="Statistik pemain">

            <article class="stat">
                <span>Total Players</span>
                <strong>{{ number_format($stats['total']) }}</strong>
                <small>Seluruh akun terdaftar</small>
            </article>

            <article class="stat">
                <span>Active Players</span>
                <strong class="green">{{ number_format($stats['active']) }}</strong>
                <small>Akun dapat digunakan</small>
            </article>

            <article class="stat">
                <span>Temporary Ban</span>
                <strong class="amber">{{ number_format($stats['temporary']) }}</strong>
                <small>Diblokir sementara</small>
            </article>

            <article class="stat">
                <span>Permanent Ban</span>
                <strong class="red">{{ number_format($stats['permanent']) }}</strong>
                <small>Diblokir permanen</small>
            </article>

        </section>

        <section class="panel" aria-labelledby="players-heading">

            <div class="panel-heading">

                <div>
                    <h2 id="players-heading">Player Directory</h2>
                    <p>{{ $players->total() }} akun ditemukan</p>
                </div>

                <button type="button"
                        class="add-player"
                        data-open-dialog="add-player">
                    + Add Player
                </button>

            </div>

            <div class="player-toolbar">

                <form class="search"
                      method="GET"
                      action="{{ route('game.players.index') }}">

                    <label for="q" class="sr-only">Cari username</label>

                    <input type="search"
                           id="q"
                           name="q"
                           maxlength="20"
                           value="{{ $search }}"
                           placeholder="Cari username...">

                    <label for="status" class="sr-only">Filter status</label>

                    <select name="status" id="status">

                        <option value="all" @selected($filter === 'all')>
                            All Status
                        </option>

                        <option value="active" @selected($filter === 'active')>
                            Active
                        </option>

                        <option value="temporary" @selected($filter === 'temporary')>
                            Temporary Ban
                        </option>

                        <option value="permanent" @selected($filter === 'permanent')>
                            Permanent Ban
                        </option>

                    </select>

                    <button type="submit" class="button-secondary">
                        Filter
                    </button>

                    @if ($search !== '' || $filter !== 'all')
                        <a class="reset" href="{{ route('game.players.index') }}">
                            Reset
                        </a>
                    @endif

                </form>

            </div>

            <div class="table-scroll">

                <table class="player-table">

                    <thead>
                        <tr>
                            <th scope="col">Player</th>
                            <th scope="col">Status</th>
                            <th scope="col">Terdaftar</th>
                            <th scope="col">Login Terakhir</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse ($players as $player)

                        @php
                            $state = $player->effectiveStatus($at);

                            $statusLabel = match ($state) {
                                'active' => 'Active',
                                'temporary' => 'Temporary Ban',
                                'permanent' => 'Permanent Ban',
                                default => 'Unknown',
                            };
                        @endphp

                        <tr>

                            <td>

                                <div class="player-identity">

                                    <span class="player-avatar">
                                        {{ strtoupper(substr($player->username, 0, 1)) }}
                                    </span>

                                    <div>
                                        <strong class="username">{{ $player->username }}</strong>
                                        <small class="player-id">#{{ $player->id }}</small>
                                    </div>

                                </div>

                            </td>

                            <td>

                                <span class="status {{ $state }}">
                                    {{ $statusLabel }}
                                </span>

                            </td>

                            <td class="muted">
                                {{ $player->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '—' }}
                            </td>

                            <td class="muted">
                                {{ $player->last_login_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Belum login' }}
                            </td>

                            <td>

                                <div class="player-actions">

                                    <button type="button"
                                            class="button-secondary button-small"
                                            data-open-dialog="detail-{{ $player->id }}">
                                        Detail
                                    </button>

                                    <button type="button"
                                            class="button-secondary button-small"
                                            data-open-dialog="edit-{{ $player->id }}">
                                        Edit
                                    </button>

                                    @if ($state === 'active')

                                        <button type="button"
                                                class="button-warning button-small"
                                                data-open-dialog="ban-{{ $player->id }}">
                                            Ban
                                        </button>

                                    @elseif (in_array($state, ['temporary', 'permanent'], true))

                                        <button type="button"
                                                class="button-success button-small"
                                                data-open-dialog="unban-{{ $player->id }}">
                                            Unban
                                        </button>

                                    @endif

                                    <button type="button"
                                            class="button-danger button-small"
                                            data-open-dialog="delete-{{ $player->id }}">
                                        Delete
                                    </button>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5" class="empty">

                                <strong>
                                    {{ $search !== '' || $filter !== 'all' ? 'Tidak ada hasil pencarian' : 'Belum ada pemain' }}
                                </strong>

                                <p>
                                    Gunakan tombol Add Player untuk membuat akun baru.
                                </p>

                            </td>

                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

            <footer class="panel-footer">

                <span>
                    Menampilkan
                    {{ $players->firstItem() ?? 0 }}–
                    {{ $players->lastItem() ?? 0 }}
                    dari {{ $players->total() }} akun
                </span>

                @if ($players->hasPages())

                    <nav class="pagination" aria-label="Pagination">

                        @if ($players->previousPageUrl())
                            <a href="{{ $players->previousPageUrl() }}">Sebelumnya</a>
                        @else
                            <span class="inactive">Sebelumnya</span>
                        @endif

                        <span>
                            {{ $players->currentPage() }} / {{ $players->lastPage() }}
                        </span>

                        @if ($players->nextPageUrl())
                            <a href="{{ $players->nextPageUrl() }}">Berikutnya</a>
                        @else
                            <span class="inactive">Berikutnya</span>
                        @endif

                    </nav>

                @endif

            </footer>

        </section>

        <p class="footnote">
            MediClash Administration · Protected Area · Waktu ditampilkan dalam WIB.
        </p>

    </main>

</div>

@include('game.players.dialogs')

</body>
</html>
