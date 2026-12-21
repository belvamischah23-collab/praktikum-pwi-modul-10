@extends('game.layouts.admin')

@section('page_title', 'Battle Detail')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/mediclash-battle-detail.css') }}">
@endpush

@section('content')
<section class="intro">
    <a class="detail-link" href="{{ route('game.battles.index') }}">← Back to Battle Log</a>
    <h1>Battle #{{ $battle->id }}</h1>
    <p>{{ $battle->mode === 'pvp' ? 'PvP' : ucfirst($battle->mode) }} · {{ $battle->stage_code ?? '—' }} · <span class="status {{ $battle->status === 'finished' ? 'active' : (in_array($battle->status, ['paused','abandoned'], true) ? 'banned' : 'unknown') }}">{{ ucfirst($battle->status) }}</span></p>
    @if ($battle->source === 'demo')
        <p><strong>Demo:</strong> Data simulasi, bukan pertandingan nyata.</p>
    @else
        <p>Data laporan Unity, belum diverifikasi server.</p>
    @endif
</section>

<section class="battle-pair" aria-label="Peserta battle">
    @foreach (['player' => 'Player', 'opponent' => 'Opponent'] as $side => $label)
        @php
            $name = $battle->{$side.'_name'};
            $id = $side === 'player' ? $battle->player_id : $battle->opponent_player_id;
            $hp = (int) $battle->{$side.'_hp'};
            $max = (int) $battle->{$side.'_max_hp'};
        @endphp
        <article class="stat battle-participant">
            <span>{{ $label }}</span>
            <h2>
                @if ($id)
                    <a class="detail-link" href="{{ route('game.players.show', $id) }}">{{ $name }}</a>
                @else
                    {{ $name }}
                @endif
            </h2>
            <strong>{{ $hp }}/{{ $max }} HP</strong>
            @if ($max > 0)
                <progress class="battle-health {{ $side }}" aria-label="{{ $label }} HP" value="{{ min($max, max(0, $hp)) }}" max="{{ $max }}"></progress>
            @endif
            <div class="battle-metrics">
                <div><small>Hit tercatat</small><b>{{ $summary->get($side)?->hits ?? 0 }}</b></div>
                <div><small>Total damage dilaporkan</small><b>{{ $summary->get($side)?->damage ?? 0 }}</b></div>
            </div>
        </article>
    @endforeach
</section>

<section class="stats battle-summary" aria-label="Ringkasan battle">
    <article class="stat"><span>Winner</span><strong>{{ $battle->winnerLabel() }}</strong><small>Hasil yang dilaporkan</small></article>
    <article class="stat"><span>Turn / Hit</span><strong>{{ $battle->current_turn }} / {{ $summary->sum('hits') }}</strong><small>Seluruh hit tercatat</small></article>
    <article class="stat"><span>Duration</span><strong>{{ $duration === null ? '—' : intdiv($duration, 60).'m '.($duration % 60).'s' }}</strong><small>Selisih mulai dan selesai</small></article>
</section>

<section class="panel battle-meta">
    <div class="panel-heading"><div><h2>Match Information</h2><p>Identitas dan waktu laporan</p></div></div>
    <dl class="system-list">
        <div><dt>Battle Code</dt><dd>{{ $battle->battle_code }}</dd></div>
        <div><dt>Source</dt><dd>{{ ucfirst($battle->source) }}</dd></div>
        <div><dt>Started</dt><dd>{{ $battle->started_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
        <div><dt>Ended</dt><dd>{{ $battle->ended_at ? $battle->ended_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB' : '—' }}</dd></div>
        @if ($battle->paused_at)
            <div><dt>Last Pause (WIB)</dt><dd>{{ $battle->paused_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
        @endif
        @if ($battle->disconnect_reason)
            <div><dt>Host Disconnect Reason</dt><dd>{{ $battle->disconnect_reason }}</dd></div>
        @endif
        @if ($battle->last_reconnected_at)
            <div><dt>Last Reconnect (WIB)</dt><dd>{{ $battle->last_reconnected_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
        @endif
        @if ($battle->opponent_disconnected_at)
            <div><dt>Opponent Report</dt><dd>{{ $battle->opponent_disconnect_reason }} · {{ $battle->opponent_disconnected_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB (hasil host tidak diubah)</dd></div>
        @endif
        @if ($battle->opponent_reported_winner)
            <div><dt>Opponent Reported Winner</dt><dd>{{ $battle->opponent_reported_winner }} (belum diverifikasi)</dd></div>
        @endif

    </dl>
</section>

<section class="panel battle-meta">
    <div class="panel-heading"><div><h2>Most Used Cards</h2><p>Maksimal 5 kartu berdasarkan penggunaan pada seluruh hit; data historis.</p></div></div>
    <div class="table-scroll"><table class="dashboard-table">
        <thead><tr><th scope="col">Card</th><th scope="col">Uses</th><th scope="col">Reported Damage</th></tr></thead>
        <tbody>
            @forelse ($topCards as $entry)
                <tr><td>{{ $entry->card_name }}<div class="muted">{{ $entry->card_code }}</div></td><td>{{ $entry->uses_count }}</td><td>{{ $entry->damage }}</td></tr>
            @empty
                <tr><td colspan="3">Belum ada kartu tercatat.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</section>

<section class="panel">
    <div class="panel-heading"><div><h2>Hit Log</h2><p>{{ $logs->total() }} hit ditemukan</p></div></div>
    <div class="player-toolbar">
        <form method="GET" action="{{ route('game.battles.show', $battle) }}" class="search">
            <label class="sr-only" for="hit-card">Cari kartu</label>
            <input type="search" id="hit-card" name="card" maxlength="100" placeholder="Cari nama atau kode kartu..." value="{{ $card }}">
            <label class="sr-only" for="hit-attacker">Attacker</label>
            <select id="hit-attacker" name="attacker">
                <option value="all" @selected($attacker === 'all')>All Attackers</option>
                <option value="player" @selected($attacker === 'player')>Player</option>
                <option value="opponent" @selected($attacker === 'opponent')>Opponent</option>
            </select>
            <button type="submit" class="button-secondary">Filter</button>
            @if ($card !== '' || $attacker !== 'all')
                <a class="reset" href="{{ route('game.battles.show', $battle) }}">Reset</a>
            @endif
        </form>
    </div>
    <div class="table-scroll">
        <table class="dashboard-table">
            <thead><tr><th scope="col">Turn</th><th scope="col">Attacker</th><th scope="col">Target</th><th scope="col">Card</th><th scope="col">Damage</th><th scope="col">HP (P / O)</th><th scope="col">Effect</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->turn_number }}</td><td>{{ $log->attacker_name }}</td><td>{{ $log->target_name }}</td>
                        <td>{{ $log->card_name }}<div class="muted">{{ $log->card_code }}</div></td>
                        <td>{{ $log->damage }}</td><td>{{ $log->player_hp }} / {{ $log->opponent_hp }}</td>
                        <td>{{ $log->effect_description ?? $log->effect_type ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada hit yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('game.battles.pagination', ['items' => $logs, 'unit' => 'hit'])
</section>
@endsection
