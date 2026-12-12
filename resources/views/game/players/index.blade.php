@extends('game.layouts.portal')

@section('title', 'Players')
@section('breadcrumb', 'MediClash / Players')

@section('content')
    <section class="intro">
        <p class="eyebrow">PLAYER DIRECTORY</p>
        <h1>Player Management</h1>
        <p>Pantau akun pemain, leaderboard, progress story, dan kelola status pemain MediClash.</p>
    </section>

    <section class="stats" aria-label="Statistik akun">
        <article class="stat">
            <span>Total pemain</span>
            <strong>{{ number_format($stats['total']) }}</strong>
            <small>Seluruh akun terdaftar</small>
        </article>
        <article class="stat">
            <span>Akun aktif</span>
            <strong class="green">{{ number_format($stats['active']) }}</strong>
            <small>Status active</small>
        </article>
        <article class="stat">
            <span>Akun diblokir</span>
            <strong class="red">{{ number_format($stats['banned']) }}</strong>
            <small>Status banned</small>
        </article>
    </section>

    <details class="drawer">
        <summary>+ Tambah Player Baru</summary>
        <div class="panel-body">
            <form method="POST" action="{{ route('game.players.store') }}" class="form-grid">
                @csrf
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required maxlength="20" placeholder="medic_hero">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active">active</option>
                        <option value="banned">banned</option>
                    </select>
                </div>
                <div class="full">
                    <button type="submit">Simpan Player</button>
                </div>
            </form>
        </div>
    </details>

    <section class="panel" aria-labelledby="players-heading">
        <div class="panel-heading">
            <div>
                <h2 id="players-heading">Daftar pemain</h2>
                <p>{{ $players->total() }} akun ditemukan</p>
            </div>

            <form class="search" action="{{ route('game.players.index') }}" method="GET">
                <label class="sr-only" for="q">Cari username</label>
                <input id="q" type="search" name="q" maxlength="20" value="{{ $search }}" placeholder="Cari username...">
                <button type="submit">Cari</button>
                @if ($search !== '')
                    <a class="reset" href="{{ route('game.players.index') }}">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Username</th>
                        <th scope="col">W / L</th>
                        <th scope="col">Story</th>
                        <th scope="col">Status</th>
                        <th scope="col">Terdaftar</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($players as $player)
                    <tr>
                        <td class="muted">#{{ $player->id }}</td>
                        <td class="username">
                            <a href="{{ route('game.players.show', $player) }}">{{ $player->username }}</a>
                        </td>
                        <td>{{ $player->wins }}W / {{ $player->losses }}L</td>
                        <td class="muted">
                            @if ($player->storyProgress)
                                {{ $player->storyProgress->stage_code }} ({{ $player->storyProgress->phase }})
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="status {{ $player->status === 'active' ? 'active' : ($player->status === 'banned' ? 'banned' : 'unknown') }}">
                                {{ $player->status }}
                            </span>
                        </td>
                        <td class="muted">{{ $player->created_at?->format('d M Y, H:i') ?? '—' }}</td>
                        <td>
                            <div class="inline-actions">
                                <a class="btn-secondary btn-sm" href="{{ route('game.players.show', $player) }}">Detail / Edit</a>
                                <form method="POST" action="{{ route('game.players.destroy', $player) }}"
                                      onsubmit="return confirm('Hapus player {{ $player->username }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">
                            <strong>{{ $search !== '' ? 'Tidak ada hasil pencarian' : 'Belum ada pemain' }}</strong>
                            <p>{{ $search !== '' ? 'Coba username lain atau reset pencarian.' : 'Data akun akan muncul di sini setelah tersimpan di database.' }}</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <footer class="panel-footer">
            <span>Menampilkan {{ $players->firstItem() ?? 0 }}–{{ $players->lastItem() ?? 0 }} dari {{ $players->total() }} akun</span>
            @if ($players->hasPages())
                <nav class="pagination" aria-label="Halaman daftar pemain">
                    @if ($players->previousPageUrl())
                        <a href="{{ $players->previousPageUrl() }}">Sebelumnya</a>
                    @else
                        <span class="inactive">Sebelumnya</span>
                    @endif
                    <span>{{ $players->currentPage() }} / {{ $players->lastPage() }}</span>
                    @if ($players->nextPageUrl())
                        <a href="{{ $players->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="inactive">Berikutnya</span>
                    @endif
                </nav>
            @endif
        </footer>
    </section>
@endsection
