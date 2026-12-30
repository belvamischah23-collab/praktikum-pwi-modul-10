@extends('game.layouts.admin')

@section('page_title', 'Dashboard')

@section('content')
<section class="mc-hero-banner" aria-label="MediClash Overview">
    <div class="mc-hero-copy">
        <div class="mc-sticker-row">
            <span class="pop-badge yellow">MEDI CLASH!</span>
            <span class="pop-badge pink">CLINIC DEFENSE</span>
            <span class="pop-badge cyan">GAME ADMIN</span>
        </div>
        <h1>Dashboard Overview</h1>
        <p>Pantau aktivitas pemain, kartu medis, battle log, dan progress story MediClash secara real-time.</p>
    </div>
</section>

<section class="stats player-stats" aria-label="Statistik pemain">
    <a class="stat stat-link" href="{{ route('game.players.index') }}">
        <span>Total Players</span>
        <strong>{{ number_format($stats['total']) }}</strong>
        <small>Lihat semua akun</small>
    </a>
    <a class="stat stat-link" href="{{ route('game.players.index', ['status' => 'active']) }}">
        <span>Active Accounts</span>
        <strong class="green">{{ number_format($stats['active']) }}</strong>
        <small>Akun dapat digunakan</small>
    </a>
    <a class="stat stat-link" href="{{ route('game.players.index', ['status' => 'temporary']) }}">
        <span>Temporary Ban</span>
        <strong class="amber">{{ number_format($stats['temporary']) }}</strong>
        <small>Diblokir sementara</small>
    </a>
    <a class="stat stat-link" href="{{ route('game.players.index', ['status' => 'permanent']) }}">
        <span>Permanent Ban</span>
        <strong class="red">{{ number_format($stats['permanent']) }}</strong>
        <small>Diblokir permanen</small>
    </a>
</section>

<div class="dashboard-grid">
    <section class="panel" aria-labelledby="registration-title">
        <div class="panel-heading">
            <div>
                <h2 id="registration-title">Player Registration</h2>
                <p>7 hari terakhir · Akun yang masih tersimpan</p>
            </div>
        </div>

        <div class="registration-chart" aria-label="Jumlah registrasi per hari">
            @foreach ($registrations as $day)
                <div class="chart-column">
                    <strong>{{ $day['count'] }}</strong>
                    <div class="chart-track" aria-hidden="true">
                        <div class="chart-bar" style="height: {{ 100 * $day['count'] / $chartMax }}%"></div>
                    </div>
                    <span>{{ $day['label'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="panel" aria-labelledby="system-title">
        <div class="panel-heading">
            <h2 id="system-title">System Status</h2>
        </div>
        <dl class="system-list">
            <div>
                <dt>Database</dt>
                <dd class="green">Connected</dd>
            </div>
            <div>
                <dt>Admin Portal</dt>
                <dd class="green">Online (VPS)</dd>
            </div>
            <div>
                <dt>Unity REST API</dt>
                <dd class="green">Terhubung (Auth, Battle &amp; Story API)</dd>
            </div>
        </dl>
        <p class="system-note">Status database saat halaman berhasil dimuat.</p>
    </section>

    <section class="panel" aria-labelledby="recent-players-title">
        <div class="panel-heading">
            <h2 id="recent-players-title">Recent Players</h2>
            <a class="reset" href="{{ route('game.players.index') }}">Lihat semua</a>
        </div>
        <div class="table-scroll">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th scope="col">Username</th>
                        <th scope="col">Status</th>
                        <th scope="col">Terdaftar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPlayers as $player)
                        @php($state = $player->effectiveStatus($at))
                        <tr>
                            <td class="username">
                                <a class="detail-link" href="{{ route('game.players.show', $player) }}">{{ $player->username }}</a>
                            </td>
                            <td>
                                <span class="status {{ $state }}">
                                    {{ match ($state) {
                                        'active' => 'Active',
                                        'temporary' => 'Temporary Ban',
                                        'permanent' => 'Permanent Ban',
                                        default => 'Unknown',
                                    } }}
                                </span>
                            </td>
                            <td class="muted">{{ $player->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty" colspan="3">Belum ada pemain.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="recent-activity-title">
        <div class="panel-heading">
            <h2 id="recent-activity-title">Recent Admin Activity</h2>
            <a class="reset" href="{{ route('game.activity.index') }}">Lihat semua</a>
        </div>
        <div class="recent-activity">
            @forelse ($activities as $entry)
                <article class="activity-row">
                    <div>
                        <strong>{{ $entry->actionLabel() }}</strong>
                        <p>{{ $entry->admin_username }} · {{ $entry->player_username }}</p>
                    </div>
                    <time>{{ $entry->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') }}</time>
                </article>
            @empty
                <p class="empty">Belum ada aktivitas admin sejak v0.6.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
