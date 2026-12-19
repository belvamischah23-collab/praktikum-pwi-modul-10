@extends('game.layouts.admin')

@section('page_title', 'Battle Log')

@section('content')
<section class="intro">
    <h1>Battle Log</h1>
    <p>Pantau riwayat pertandingan dan laporan aktivitas battle dari Unity.</p>
</section>

<section class="stats" aria-label="Statistik battle Unity">
    <article class="stat"><span>Total Battles</span><strong>{{ number_format($stats['total']) }}</strong><small>Battle dari Unity</small></article>
    <article class="stat"><span>Ongoing</span><strong>{{ number_format($stats['ongoing']) }}</strong><small>Dalam pertandingan</small></article>
    <article class="stat"><span>Finished</span><strong class="green">{{ number_format($stats['finished']) }}</strong><small>Hasil dilaporkan</small></article>
    <article class="stat"><span>Interrupted</span><strong class="red">{{ number_format($stats['interrupted']) }}</strong><small>Paused atau abandoned</small></article>
</section>

<section class="panel" aria-labelledby="battle-history">
    <div class="panel-heading">
        <div>
            <h2 id="battle-history">Battle History</h2>
            <p>
                {{ $battles->total() }} battle ditemukan
                @if ($stats['demo'] > 0)
                    · {{ $stats['demo'] }} simulasi
                    (tidak masuk statistik Unity)
                @endif
            </p>
        </div>
    </div>

    <div class="player-toolbar">
        <form method="GET" action="{{ route('game.battles.index') }}" class="search">
            <label for="battle-search" class="sr-only">Cari battle</label>
            <input type="search" id="battle-search" name="q" value="{{ $search }}" maxlength="100" placeholder="ID, pemain, lawan, stage...">
            @foreach (['mode' => [$mode, \App\Models\GameBattle::MODES], 'status' => [$status, \App\Models\GameBattle::STATUSES], 'source' => [$source, \App\Models\GameBattle::SOURCES]] as $field => [$selected, $options])
                <label for="battle-{{ $field }}" class="sr-only">Filter {{ $field }}</label>
                <select id="battle-{{ $field }}" name="{{ $field }}">
                    <option value="all">All {{ ucfirst($field) }}</option>
                    @foreach ($options as $option)
                        <option value="{{ $option }}" @selected($selected === $option)>{{ $option === 'pvp' ? 'PvP' : ucfirst($option) }}</option>
                    @endforeach
                </select>
            @endforeach
            <button class="button-secondary" type="submit">Filter</button>
            @if ($search !== '' || $mode !== 'all' || $status !== 'all' || $source !== 'all')
                <a class="reset" href="{{ route('game.battles.index') }}">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-scroll">
        <table class="dashboard-table">
            <thead><tr>
                <th scope="col">Battle</th><th scope="col">Player / Opponent</th><th scope="col">Mode / Stage</th>
                <th scope="col">HP (P / O)</th><th scope="col">Status</th><th scope="col">Turn / Hit</th>
                <th scope="col">Winner</th><th scope="col">Started (WIB)</th><th scope="col">Action</th>
            </tr></thead>
            <tbody>
                @forelse ($battles as $battle)
                    <tr>
                        <td>#{{ $battle->id }} @if ($battle->source === 'demo')<span class="status unknown">Demo</span>@endif</td>
                        <td>{{ $battle->player_name }}<div class="muted">vs {{ $battle->opponent_name }}</div></td>
                        <td>{{ $battle->mode === 'pvp' ? 'PvP' : ucfirst($battle->mode) }}<div class="muted">{{ $battle->stage_code ?? '—' }}</div></td>
                        <td>{{ $battle->player_hp }}/{{ $battle->player_max_hp }} · {{ $battle->opponent_hp }}/{{ $battle->opponent_max_hp }}</td>
                        <td><span class="status {{ $battle->status === 'finished' ? 'active' : (in_array($battle->status, ['paused','abandoned'], true) ? 'banned' : 'unknown') }}">{{ ucfirst($battle->status) }}</span></td>
                        <td>{{ $battle->current_turn }} / {{ $battle->logs_count }}</td>
                        <td>{{ $battle->winnerLabel() }}</td>
                        <td>{{ $battle->started_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td><a class="detail-link" href="{{ route('game.battles.show', $battle) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9">Belum ada riwayat battle yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('game.battles.pagination', ['items' => $battles, 'unit' => 'battle'])
</section>
@endsection
