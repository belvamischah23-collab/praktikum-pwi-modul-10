@extends('game.layouts.portal')

@section('title', 'Detail Player')
@section('breadcrumb', 'MediClash / Players / ' . $player->username)

@section('content')
    <section class="intro">
        <p class="eyebrow">PLAYER PROFILE</p>
        <h1>{{ $player->username }}</h1>
        <p>ID #{{ $player->id }} · {{ $player->wins }} Wins / {{ $player->losses }} Losses · Status {{ $player->status }}</p>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Edit Data Player</h2>
                    <p>Ubah username, password, atau status blokir</p>
                </div>
                <a class="btn-secondary btn-sm" href="{{ route('game.players.index') }}">Kembali</a>
            </div>
            <div class="panel-body">
                <form method="POST" action="{{ route('game.players.update', $player) }}" class="login-form">
                    @csrf
                    @method('PUT')
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" value="{{ $player->username }}" required maxlength="20">
                    </div>
                    <div class="form-group">
                        <label>Password Baru (opsional)</label>
                        <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="active" @selected($player->status === 'active')>active</option>
                            <option value="banned" @selected($player->status === 'banned')>banned</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit">Update Player</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Autosave Progress Story</h2>
                    <p>Progress terakhir dari Unity</p>
                </div>
                <form method="POST" action="{{ route('game.players.reset-story', $player) }}"
                      onsubmit="return confirm('Reset progress story player ini ke Stage 1?')">
                    @csrf
                    <button type="submit" class="btn-danger btn-sm">Reset ke Stage 1</button>
                </form>
            </div>
            <div class="panel-body">
                @if ($player->storyProgress)
                    <p><strong>Chapter / Stage:</strong> Ch. {{ $player->storyProgress->current_chapter }} · Stage {{ $player->storyProgress->current_stage }} (<code>{{ $player->storyProgress->stage_code }}</code>)</p>
                    <p><strong>Phase / Dialog:</strong> {{ $player->storyProgress->phase }} / <code>{{ $player->storyProgress->dialog_node ?? '-' }}</code></p>
                    <p><strong>Unlocked:</strong> {{ implode(', ', $player->storyProgress->unlocked_stages ?? []) ?: '-' }}</p>
                    <p><strong>Completed:</strong> {{ implode(', ', $player->storyProgress->completed_stages ?? []) ?: '-' }}</p>
                    <p><strong>Last Saved:</strong> {{ $player->storyProgress->last_saved_at?->format('d M Y, H:i:s') ?? '-' }}</p>
                    @if ($player->storyProgress->activeBattle)
                        <p>
                            <strong>Battle Aktif:</strong>
                            <a class="reset" href="{{ route('game.battles.show', $player->storyProgress->activeBattle) }}">
                                #{{ $player->storyProgress->activeBattle->id }} ({{ $player->storyProgress->activeBattle->status }})
                            </a>
                        </p>
                    @endif
                @else
                    <p class="muted">Player ini belum memiliki autosave progress story.</p>
                @endif
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Riwayat Battle Player</h2>
                <p>{{ $battles->total() }} battle tercatat</p>
            </div>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Mode / Stage</th>
                        <th>Lawan</th>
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
                            <td>{{ $battle->mode }} ({{ $battle->stage_code ?? '-' }})</td>
                            <td>{{ $battle->opponent_name ?? '-' }}</td>
                            <td><span class="badge">{{ $battle->status }}</span></td>
                            <td class="muted">T{{ $battle->current_turn }} / {{ $battle->logs_count }} hit</td>
                            <td>{{ $battle->winner ?? '-' }}</td>
                            <td>
                                <a class="btn-secondary btn-sm" href="{{ route('game.battles.show', $battle) }}">Detail Log</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">Belum ada riwayat battle.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
