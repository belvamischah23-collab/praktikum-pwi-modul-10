@extends('game.layouts.admin')

@section('page_title', 'Player Detail')

@section('content')
<div class="player-detail">
    <nav class="detail-breadcrumb" aria-label="Breadcrumb">
        <a class="detail-link" href="{{ route('game.players.index') }}">← Players</a>
        <span aria-hidden="true">/</span>
        <span>Player Detail</span>
    </nav>

    <header class="panel detail-hero">
        <div class="detail-hero-main">
            <span class="player-avatar detail-hero-avatar" aria-hidden="true">
                {{ strtoupper(substr($player->username, 0, 1)) }}
            </span>
            <div class="detail-hero-text">
                <span class="muted">Player #{{ $player->id }}</span>
                <h1>{{ $player->username }}</h1>
                <span class="status {{ $state }}">{{ $statusLabel }}</span>
            </div>
        </div>
        <a href="{{ route('game.players.index', ['q' => $player->username]) }}"
           class="button-secondary detail-button detail-manage">
            Kelola akun
        </a>
    </header>

    <section class="detail-summary" aria-label="Ringkasan akun">
        <article class="panel detail-stat">
            <span>Terdaftar</span>
            <strong>{{ $player->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '—' }}</strong>
            <small>{{ $player->created_at ? $player->created_at->timezone('Asia/Jakarta')->format('H:i').' WIB' : 'Waktu tidak tersedia' }}</small>
        </article>
        <article class="panel detail-stat">
            <span>Login terakhir</span>
            <strong>{{ $player->last_login_at?->timezone('Asia/Jakarta')->format('d M Y') ?? 'Belum login' }}</strong>
            <small>{{ $player->last_login_at ? $player->last_login_at->timezone('Asia/Jakarta')->format('H:i').' WIB' : 'Belum ada login API' }}</small>
        </article>
        <a class="panel detail-stat detail-stat-link" href="#sessions">
            <span>Sesi tersimpan</span>
            <strong>{{ number_format($sessions->total()) }}</strong>
            <small>Lihat metadata token</small>
        </a>
        <a class="panel detail-stat detail-stat-link" href="#activity">
            <span>Aktivitas admin</span>
            <strong>{{ number_format($activities->total()) }}</strong>
            <small>Lihat riwayat perubahan</small>
        </a>
    </section>

    <nav class="detail-section-nav" aria-label="Bagian detail pemain">
        <a href="#account">Account</a>
        <a href="#activity">Activity Log</a>
        <a href="#sessions">Sessions</a>
    </nav>

    <div class="detail-information-grid">
        <section class="panel detail-section" id="account" aria-labelledby="account-heading">
            <div class="panel-heading">
                <div>
                    <h2 id="account-heading">Account Information</h2>
                </div>
            </div>
            <dl class="detail-fields">
                <div>
                    <dt>Player ID</dt>
                    <dd>#{{ $player->id }}</dd>
                </div>
                <div>
                    <dt>Username</dt>
                    <dd>{{ $player->username }}</dd>
                </div>
                <div>
                    <dt>Status akun</dt>
                    <dd><span class="status {{ $state }}">{{ $statusLabel }}</span></dd>
                </div>
                <div>
                    <dt>Terakhir diperbarui</dt>
                    <dd>{{ $player->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="panel detail-section" aria-labelledby="restriction-heading">
            <div class="panel-heading">
                <div>
                    <h2 id="restriction-heading">Account Restrictions</h2>
                </div>
                @if (in_array($state, ['temporary', 'permanent'], true))
                    <span class="status {{ $state }}">{{ $statusLabel }}</span>
                @elseif ($state === 'active')
                    <span class="status active">Tidak diblokir</span>
                @else
                    <span class="status unknown">Unknown</span>
                @endif
            </div>

            @if ($player->status === 'banned' && in_array($state, ['temporary', 'permanent', 'active'], true))
                @if ($state === 'active')
                    <p class="detail-notice">Masa temporary ban telah berakhir. Akun kembali aktif.</p>
                @endif
                <dl class="detail-fields">
                    <div>
                        <dt>Mulai ban</dt>
                        <dd>{{ $player->banned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Berakhir</dt>
                        <dd>{{ $player->banned_until?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Permanen' }}</dd>
                    </div>
                    <div class="detail-field-full">
                        <dt>Alasan ban terakhir</dt>
                        <dd class="detail-note">{{ $player->ban_reason ?? 'Tidak tersedia' }}</dd>
                    </div>
                </dl>
            @elseif ($state === 'active')
                <div class="detail-restriction-empty">
                    <span class="detail-status-dot" aria-hidden="true"></span>
                    <div>
                        <strong>Tidak ada ban aktif</strong>
                        <p>Riwayat ban atau unban oleh admin dapat dilihat pada Activity Log.</p>
                    </div>
                </div>
            @else
                <p class="detail-notice">Status akun tidak dikenali. Periksa data pemain melalui Player Management.</p>
            @endif
        </section>
    </div>

    <section id="activity" class="panel detail-section" aria-labelledby="activity-heading">
        <div class="panel-heading">
            <div>
                <h2 id="activity-heading">Admin Activity Log</h2>
                <p>Riwayat tindakan admin untuk Player #{{ $player->id }}</p>
            </div>
            <a class="reset" href="{{ route('game.activity.index') }}">Semua aktivitas</a>
        </div>
        <div class="table-scroll">
            <table class="detail-table detail-activity-table">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Admin</th>
                        <th scope="col">Username saat tindakan</th>
                        <th scope="col">Action</th>
                        <th scope="col">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $entry)
                        <tr>
                            <td class="muted">{{ $entry->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</td>
                            <td><strong>{{ $entry->admin_username }}</strong><small class="player-id">#{{ $entry->admin_id }}</small></td>
                            <td>{{ $entry->player_username }}</td>
                            <td>
                                <span class="status {{ match ($entry->action) {
                                    'create', 'unban' => 'active',
                                    'temporary_ban' => 'temporary',
                                    'permanent_ban', 'delete' => 'permanent',
                                    default => 'unknown',
                                } }}">{{ $entry->actionLabel() }}</span>
                            </td>
                            <td class="activity-details">{{ $entry->details ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="5">
                                <strong>{{ $activities->total() === 0 ? 'Belum ada aktivitas admin' : 'Tidak ada aktivitas pada halaman ini' }}</strong>
                                <p>Registrasi dan login API tidak dicatat sebagai tindakan admin.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('game.players.partials.detail-pagination', ['items' => $activities, 'label' => 'aktivitas'])
    </section>

    <section id="sessions" class="panel detail-section" aria-labelledby="sessions-heading">
        <div class="panel-heading">
            <div>
                <h2 id="sessions-heading">Player Sessions</h2>
                <p>Metadata token autentikasi yang masih tersimpan.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table class="detail-table detail-session-table">
                <thead>
                    <tr>
                        <th scope="col">Nama perangkat</th>
                        <th scope="col">Dibuat</th>
                        <th scope="col">Terakhir digunakan</th>
                        <th scope="col">Kedaluwarsa</th>
                        <th scope="col">Status token</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $session)
                        @php
                            [$sessionClass, $sessionLabel] = match ($session['state']) {
                                'available' => ['active', 'Available'],
                                'expired' => ['temporary', 'Expired'],
                                'blocked' => ['permanent', 'Account blocked'],
                                'restricted' => ['unknown', 'Restricted'],
                                default => ['unknown', 'Unknown'],
                            };
                        @endphp
                        <tr>
                            <td class="username">{{ $session['name'] }}</td>
                            <td class="muted">{{ $session['created_at']?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="muted">{{ $session['last_used_at']?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Belum digunakan' }}</td>
                            <td class="muted">{{ $session['expires_at']?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Tidak ditentukan' }}</td>
                            <td><span class="status {{ $sessionClass }}">{{ $sessionLabel }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="5">
                                <strong>{{ $sessions->total() === 0 ? 'Belum ada sesi tersimpan' : 'Tidak ada sesi pada halaman ini' }}</strong>
                                <p>Token akan muncul setelah registrasi atau login melalui API.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('game.players.partials.detail-pagination', ['items' => $sessions, 'label' => 'sesi'])
        <div class="detail-session-note">
            Nama perangkat berasal dari client, bukan identitas perangkat terverifikasi.
            Status Available menilai akun, izin, dan masa berlaku token; bukan status online.
            Token yang dicabut saat logout, ban, atau delete tidak lagi tercantum.
        </div>
    </section>
</div>
@endsection
