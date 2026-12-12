@extends('game.layouts.portal')

@section('title', 'Detail Battle #' . $battle->id)
@section('breadcrumb', 'MediClash / Battles / #' . $battle->id)

@section('content')
    <section class="intro">
        <p class="eyebrow">BATTLE INSPECTOR</p>
        <h1>Battle #{{ $battle->id }}</h1>
        <p>Kode: <code>{{ $battle->battle_code }}</code> · Mode {{ $battle->mode }} ({{ $battle->stage_code ?? '-' }})</p>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Status &amp; Partisipan</h2>
                </div>
                <a class="btn-secondary btn-sm" href="{{ route('game.battles.index') }}">Kembali</a>
            </div>
            <div class="panel-body">
                <p><strong>Player:</strong> {{ $battle->player?->username ?? '-' }}</p>
                <p><strong>Lawan:</strong> {{ $battle->opponentPlayer?->username ?? $battle->opponent_name ?? '-' }}</p>
                <p><strong>Status:</strong> <span class="badge">{{ $battle->status }}</span>
                    @if ($battle->pause_reason)
                        <span class="muted">({{ $battle->pause_reason }})</span>
                    @endif
                </p>
                <p><strong>HP Terakhir:</strong> Player {{ $battle->player_hp }}/{{ $battle->player_max_hp }} | Lawan {{ $battle->opponent_hp }}/{{ $battle->opponent_max_hp }}</p>
                <p><strong>Turn / Actor:</strong> Turn {{ $battle->current_turn }} ({{ $battle->active_actor }})</p>
                <p><strong>Winner:</strong> {{ $battle->winner ?? '-' }}</p>
                <p><strong>Disconnect:</strong> {{ $battle->disconnected_at?->format('d M Y, H:i:s') ?? '-' }}</p>
                <p><strong>Reconnect:</strong> {{ $battle->reconnected_at?->format('d M Y, H:i:s') ?? '-' }}</p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Server Card Usage &amp; Checkpoint</h2>
                </div>
            </div>
            <div class="panel-body">
                <strong>Sisa Kartu (<code>card_usage_state</code>)</strong>
                <pre class="code-block">{{ json_encode($battle->card_usage_state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: 'null' }}</pre>

                <div style="margin-top: 14px;">
                    <strong>Checkpoint Terakhir (<code>checkpoint_state</code>)</strong>
                    <pre class="code-block">{{ json_encode($battle->checkpoint_state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: 'null' }}</pre>
                </div>
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Kronologi Hit, Kartu, Damage, Efek &amp; Checkpoint</h2>
                <p>{{ $battle->logs->count() }} aksi tercatat</p>
            </div>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Turn / Seq</th>
                        <th>Penyerang &rarr; Target</th>
                        <th>Kartu</th>
                        <th>Damage</th>
                        <th>Efek</th>
                        <th>Keterangan</th>
                        <th>Checkpoint</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($battle->logs as $log)
                        <tr>
                            <td class="muted">T{{ $log->turn_number }} #{{ $log->sequence_number }}</td>
                            <td>
                                <strong>{{ $log->attacker_name }}</strong> ({{ $log->attacker_type }})
                                &rarr;
                                <strong>{{ $log->target_name }}</strong> ({{ $log->target_type }})
                            </td>
                            <td>
                                {{ $log->card_name }}
                                <div class="muted"><code>{{ $log->card_code }}</code></div>
                            </td>
                            <td>{{ $log->damage }}</td>
                            <td class="muted">
                                @if ($log->effect_type)
                                    <span class="badge">{{ $log->effect_type }} ({{ $log->effect_value ?? 0 }})</span>
                                    @if ($log->effect_description)
                                        <div>{{ $log->effect_description }}</div>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="muted">{{ $log->action_description }}</td>
                            <td>
                                @if ($log->is_checkpoint)
                                    <span class="status active">Checkpoint</span>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">Belum ada log serangan di battle ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
