@extends('game.layouts.portal')

@section('title', 'Dashboard')
@section('breadcrumb', 'MediClash / Dashboard')

@section('content')
    <section class="intro">
        <p class="eyebrow">UNITY BACKEND OVERVIEW</p>
        <h1>MediClash Dashboard</h1>
        <p>Ringkasan data player, master kartu, progress story, dan riwayat battle dari Unity.</p>
    </section>

    <section class="stats" aria-label="Statistik game">
        <article class="stat">
            <span>Total Players</span>
            <strong>{{ number_format($stats['total_players']) }}</strong>
            <small>Akun terdaftar dari Unity &amp; portal</small>
        </article>
        <article class="stat">
            <span>Master Kartu</span>
            <strong class="green">{{ number_format($stats['total_cards']) }}</strong>
            <small>Tersedia untuk API Unity</small>
        </article>
        <article class="stat">
            <span>Battles (Ongoing / Paused)</span>
            <strong>{{ number_format($stats['total_battles']) }}</strong>
            <small>{{ $stats['ongoing_battles'] }} ongoing · {{ $stats['paused_battles'] }} paused (DC)</small>
        </article>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Top 5 Leaderboard</h2>
                    <p>Berdasarkan jumlah kemenangan tertinggi</p>
                </div>
                <a class="btn-secondary btn-sm" href="{{ route('game.players.index') }}">Semua Players</a>
            </div>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>W / L</th>
                            <th>Story</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($leaderboard as $player)
                            <tr>
                                <td class="muted">{{ $loop->iteration }}</td>
                                <td class="username">
                                    <a href="{{ route('game.players.show', $player) }}">{{ $player->username }}</a>
                                </td>
                                <td>{{ $player->wins }}W / {{ $player->losses }}L</td>
                                <td class="muted">{{ $player->storyProgress?->stage_code ?? 'stage_1' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">Belum ada data player.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>5 Battle Terbaru</h2>
                    <p>Rekaman match &amp; checkpoint dari Unity</p>
                </div>
                <a class="btn-secondary btn-sm" href="{{ route('game.battles.index') }}">Semua Battles</a>
            </div>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Player</th>
                            <th>Mode</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentBattles as $battle)
                            <tr>
                                <td class="username">{{ $battle->player?->username ?? '-' }}</td>
                                <td class="muted">{{ $battle->mode }} ({{ $battle->stage_code ?? '-' }})</td>
                                <td>
                                    <span class="status {{ $battle->status === 'finished' ? 'active' : ($battle->status === 'paused' ? 'banned' : 'unknown') }}">
                                        {{ $battle->status }}
                                    </span>
                                </td>
                                <td>
                                    <a class="btn-secondary btn-sm" href="{{ route('game.battles.show', $battle) }}">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">Belum ada riwayat battle.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
