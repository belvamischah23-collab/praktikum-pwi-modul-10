@extends('game.layouts.admin')

@section('page_title', 'Activity Log')

@section('content')
<section class="intro">
    <h1>Admin Activity Log</h1>
    <p>Riwayat perubahan akun pemain sejak MediClash v0.6.</p>
</section>

<section class="panel" aria-labelledby="activity-heading">
    <div class="panel-heading">
        <div>
            <h2 id="activity-heading">Activity History</h2>
            <p>{{ number_format($activities->total()) }} aktivitas ditemukan</p>
        </div>
    </div>

    <div class="player-toolbar">
        <form method="GET" action="{{ route('game.activity.index') }}" class="search">
            <label class="sr-only" for="q">Cari admin atau pemain</label>
            <input type="search" name="q" id="q" maxlength="30"
                   placeholder="Cari admin atau pemain..." value="{{ $search }}">
            <label class="sr-only" for="action">Filter aktivitas</label>
            <select name="action" id="action">
                <option value="all" @selected($action === 'all')>All Actions</option>
                @foreach ($actions as $value => $label)
                    <option value="{{ $value }}" @selected($action === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="button-secondary">Filter</button>
            @if ($search !== '' || $action !== 'all')
                <a href="{{ route('game.activity.index') }}" class="reset">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-scroll">
        <table class="activity-table">
            <thead>
                <tr>
                    <th scope="col">Waktu</th>
                    <th scope="col">Admin</th>
                    <th scope="col">Player</th>
                    <th scope="col">Action</th>
                    <th scope="col">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $entry)
                    <tr>
                        <td class="muted">{{ $entry->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</td>
                        <td>
                            <strong>{{ $entry->admin_username }}</strong>
                            <small class="player-id">#{{ $entry->admin_id }}</small>
                        </td>
                        <td>
                            <strong>{{ $entry->player_username }}</strong>
                            <small class="player-id">#{{ $entry->player_id }}</small>
                        </td>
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
                            <strong>Belum ada aktivitas yang cocok</strong>
                            <p>Aktivitas baru akan tercatat setelah tindakan admin berhasil.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <footer class="panel-footer">
        <span>Menampilkan {{ $activities->firstItem() ?? 0 }}–{{ $activities->lastItem() ?? 0 }} dari {{ $activities->total() }} aktivitas</span>
        @if ($activities->hasPages())
            <nav class="pagination" aria-label="Halaman aktivitas">
                @if ($activities->previousPageUrl())
                    <a href="{{ $activities->previousPageUrl() }}">Sebelumnya</a>
                @endif
                <span>{{ $activities->currentPage() }} / {{ $activities->lastPage() }}</span>
                @if ($activities->nextPageUrl())
                    <a href="{{ $activities->nextPageUrl() }}">Berikutnya</a>
                @endif
            </nav>
        @endif
    </footer>
</section>
@endsection
