@extends('game.layouts.portal')

@section('title', 'Battles')
@section('breadcrumb', 'MediClash / Battles')

@section('content')
    <section class="intro">
        <p class="eyebrow">BATTLE HISTORY &amp; LOGS</p>
        <h1>Riwayat Battle</h1>
        <p>Pantau sesi battle, status disconnect/reconnect, sisa kartu, dan log hit dari Unity.</p>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Daftar Battle</h2>
                <p>{{ $battles->total() }} battle tercatat</p>
            </div>
            <form method="GET" action="{{ route('game.battles.index') }}" class="search">
                <select name="status" style="width: 150px;">
                    <option value="">Semua Status</option>
                    @foreach (['ongoing', 'paused', 'finished', 'abandoned'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <select name="mode" style="width: 140px;">
                    <option value="">Semua Mode</option>
                    @foreach (['story', 'pvp', 'practice'] as $m)
                        <option value="{{ $m }}" @selected($mode === $m)>{{ $m }}</option>
                    @endforeach
                </select>
                <button type="submit">Filter</button>
                @if ($status || $mode)
                    <a class="reset" href="{{ route('game.battles.index') }}">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Player</th>
                        <th>Mode / Stage</th>
                        <th>Lawan</th>
                        <th>HP (P vs E)</th>
                        <th>Status</th>
                        <th>Turn / Hit</th>
                        <th>Winner</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($battles as $battle)
                        <tr>
                            <td class="muted">#{{ $battle->id }}</td>
                            <td class="username">
                                @if ($battle->player)
                                    <a href="{{ route('game.players.show', $battle->player) }}">{{ $battle->player->username }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="muted">{{ $battle->mode }} ({{ $battle->stage_code ?? '-' }})</td>
                            <td>{{ $battle->opponentPlayer?->username ?? $battle->opponent_name ?? '-' }}</td>
                            <td class="muted">{{ $battle->player_hp }}/{{ $battle->player_max_hp }} vs {{ $battle->opponent_hp }}/{{ $battle->opponent_max_hp }}</td>
                            <td>
                                <span class="status {{ $battle->status === 'finished' ? 'active' : ($battle->status === 'paused' ? 'banned' : 'unknown') }}">
                                    {{ $battle->status }}
                                </span>
                            </td>
                            <td class="muted">T{{ $battle->current_turn }} / {{ $battle->logs_count }}</td>
                            <td>{{ $battle->winner ?? '-' }}</td>
                            <td>
                                <div class="inline-actions">
                                    <a class="btn-secondary btn-sm" href="{{ route('game.battles.show', $battle) }}">Detail</a>
                                    <form method="POST" action="{{ route('game.battles.destroy', $battle) }}"
                                          onsubmit="return confirm('Hapus battle #{{ $battle->id }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty">Belum ada riwayat battle.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="panel-footer">
            <span>Menampilkan {{ $battles->firstItem() ?? 0 }}–{{ $battles->lastItem() ?? 0 }} dari {{ $battles->total() }} battle</span>
            @if ($battles->hasPages())
                <nav class="pagination">
                    @if ($battles->previousPageUrl())
                        <a href="{{ $battles->previousPageUrl() }}">Sebelumnya</a>
                    @else
                        <span class="inactive">Sebelumnya</span>
                    @endif
                    <span>{{ $battles->currentPage() }} / {{ $battles->lastPage() }}</span>
                    @if ($battles->nextPageUrl())
                        <a href="{{ $battles->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="inactive">Berikutnya</span>
                    @endif
                </nav>
            @endif
        </footer>
    </section>
@endsection
