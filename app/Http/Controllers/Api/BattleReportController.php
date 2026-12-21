<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameBattle;
use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BattleReportController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'player_id' => ['prohibited'],
            'source' => ['prohibited'],
            'mode' => ['required', Rule::in(GameBattle::MODES)],
            'stage_code' => ['required', 'string', 'max:50'],
            'opponent_player_id' => ['nullable', 'integer', 'min:1', 'exists:players,id'],
            'opponent_name' => ['required', 'string', 'max:100'],
            'player_max_hp' => ['required', 'integer', 'between:1,1000'],
            'opponent_max_hp' => ['required', 'integer', 'between:1,1000'],
        ]);
        if ($data['mode'] === 'story' && ! in_array($data['stage_code'], ['babak_1', 'babak_2', 'babak_3', 'babak_4'], true)) {
            $this->invalid('stage_code', 'Babak story tidak valid.');
        }
        // Manual API fixtures must not pollute Unity reporting statistics.
        $source = $this->requestSource($request);

        return DB::transaction(function () use ($request, $data, $source) {
            $player = $this->lockActor($request);
            $opponentId = isset($data['opponent_player_id']) ? (int) $data['opponent_player_id'] : null;
            if ($opponentId === (int) $player->id) {
                $this->invalid('opponent_player_id', 'Lawan tidak boleh menggunakan akun host yang sama.');
            }
            $opponent = $opponentId ? Player::query()->lockForUpdate()->find($opponentId) : null;
            if ($opponentId && ! $opponent) {
                $this->invalid('opponent_player_id', 'Akun lawan tidak tersedia.');
            }
            $values = [
                'player_id' => $player->id, 'opponent_player_id' => $opponentId,
                'player_name' => $player->username,
                'opponent_name' => $opponent?->username ?? $data['opponent_name'],
                'source' => $source, 'mode' => $data['mode'], 'stage_code' => $data['stage_code'],
                'player_max_hp' => (int) $data['player_max_hp'], 'opponent_max_hp' => (int) $data['opponent_max_hp'],
            ];
            // The Unity client has no request id. Do not silently replace an in-progress battle.
            $existing = GameBattle::where('player_id', $player->id)->where('source', $source)
                ->whereIn('status', ['ongoing', 'paused'])->lockForUpdate()->first();
            if ($existing) {
                if ($existing->status === 'ongoing' && (int) $existing->current_turn === 0
                    && $this->matches($existing, $values)) {
                    return $this->reply($existing, 'Battle sudah tersedia.');
                }

                abort(409, 'Masih ada battle aktif. Selesaikan dahulu.');
            }

            $battle = GameBattle::create($values + [
                'battle_code' => (string) Str::uuid(), 'status' => 'ongoing', 'current_turn' => 0,
                'player_hp' => $values['player_max_hp'], 'opponent_hp' => $values['opponent_max_hp'],
                'started_at' => now(),
            ]);

            return $this->reply($battle, 'Battle dimulai.', 201);
        }, 3);
    }

    public function hit(Request $request, string $battle): JsonResponse
    {
        return DB::transaction(function () use ($request, $battle) {
            $record = $this->lockOwnedBattle($request, $battle);
            $data = $request->validate([
                'player_id' => ['prohibited'], 'source' => ['prohibited'],
                'turn_number' => ['required', 'integer', 'between:1,10000'],
                'attacker_type' => ['required', Rule::in(['player', 'opponent'])],
                'target_type' => ['required', Rule::in(['player', 'opponent']), 'different:attacker_type'],
                'attacker_name' => ['required', 'string', 'max:100'],
                'target_name' => ['required', 'string', 'max:100'],
                'card_code' => ['required', 'string', 'max:60', 'regex:/\A[\pL\pN_]+\z/u'],
                'card_name' => ['required', 'string', 'max:100'],
                'damage' => ['required', 'integer', 'between:0,65535'],
                'player_hp' => ['required', 'integer', 'between:0,'.$record->player_max_hp],
                'opponent_hp' => ['required', 'integer', 'between:0,'.$record->opponent_max_hp],
                'effect_type' => ['nullable', 'string', 'max:50'],
                'effect_value' => ['nullable', 'integer', 'between:-1000000,1000000'],
                'effect_description' => ['nullable', 'string', 'max:500'],
                'attacker_player_id' => ['sometimes', 'integer', 'min:1'],
                'target_player_id' => ['sometimes', 'integer', 'min:1'],
                'attacker_hp_after' => ['sometimes', 'integer', 'between:0,1000'],
                'target_hp_after' => ['sometimes', 'integer', 'between:0,1000'],
            ]);
            foreach (['attacker', 'target'] as $side) {
                $type = $data[$side.'_type'];
                $expectedId = $type === 'player' ? $record->player_id : $record->opponent_player_id;
                if (isset($data[$side.'_player_id']) && (int) $data[$side.'_player_id'] !== (int) $expectedId) {
                    $this->invalid($side.'_player_id', 'Identitas tidak cocok dengan peserta battle.');
                }
                if (isset($data[$side.'_hp_after']) && (int) $data[$side.'_hp_after'] !== (int) $data[$type.'_hp']) {
                    $this->invalid($side.'_hp_after', 'Snapshot HP tidak konsisten.');
                }
            }

            $checkpoint = $this->checkpoint($request, $record, $data);

            // Only whitelisted hit and checkpoint fields are stored.
            $values = [];
            foreach (['turn_number', 'attacker_type', 'attacker_name', 'target_type', 'target_name',
                'card_code', 'card_name', 'damage', 'player_hp', 'opponent_hp',
                'effect_type', 'effect_value', 'effect_description'] as $key) {
                $values[$key] = $data[$key] ?? null;
            }
            foreach (['turn_number', 'damage', 'player_hp', 'opponent_hp', 'effect_value'] as $key) {
                if ($values[$key] !== null) {
                    $values[$key] = (int) $values[$key];
                }
            }
            $values['active_actor'] = $checkpoint['active_actor'];
            $values['checkpoint_snapshot'] = $checkpoint['checkpoint_snapshot'];
            // Idempotent replay of an already recorded turn; a conflicting replay cannot rewrite history.
            $previous = $record->logs()->where('turn_number', $values['turn_number'])->first();
            if ($previous) {
                abort_unless($this->matches($previous, $values), 409, 'Turn sudah tercatat dengan data berbeda.');

                return $this->reply($record, 'Hit sudah tercatat.');
            }
            abort_unless($record->status === 'ongoing', 409, 'Battle tidak sedang berjalan.');
            abort_unless($values['turn_number'] === (int) $record->current_turn + 1, 409, 'Urutan turn tidak sesuai.');

            // HP is a reported snapshot, not a server simulation: chapter 4 resets HP between rounds.
            $record->logs()->create($values);
            $record->update([
                'current_turn' => $values['turn_number'],
                'player_hp' => $values['player_hp'], 'opponent_hp' => $values['opponent_hp'],
            ]);

            return $this->reply($record, 'Hit tercatat.', 201);
        }, 3);
    }

    public function finish(Request $request, string $battle): JsonResponse
    {
        return DB::transaction(function () use ($request, $battle) {
            [$record, $role] = $this->lockParticipantBattle($request, $battle);
            if ($role === 'opponent') {
                return $this->reportOpponentFinish($request, $record);
            }
            $data = $request->validate([
                'player_id' => ['prohibited'], 'source' => ['prohibited'],
                'winner' => ['required', Rule::in(['player', 'opponent', 'draw', 'abandoned'])],
                'player_hp' => ['sometimes', 'required', 'integer', 'between:0,'.$record->player_max_hp],
                'opponent_hp' => ['sometimes', 'required', 'integer', 'between:0,'.$record->opponent_max_hp],
            ]);
            $values = [
                'winner' => $data['winner'],
                'status' => $data['winner'] === 'abandoned' ? 'abandoned' : 'finished',
                'player_hp' => (int) ($data['player_hp'] ?? $record->player_hp),
                'opponent_hp' => (int) ($data['opponent_hp'] ?? $record->opponent_hp),
            ];
            if (in_array($record->status, ['finished', 'abandoned'], true)) {
                abort_unless($this->matches($record, $values), 409, 'Hasil battle tidak dapat diubah.');

                return $this->reply($record, 'Battle sudah selesai.');
            }
            abort_unless(in_array($record->status, ['ongoing', 'paused'], true), 409);
            // No ranking changes: Unity reports the winner and may play a best-of-three.
            $record->update($values + ['ended_at' => now()]);

            return $this->reply($record, 'Battle selesai.');
        }, 3);
    }

    public function active(Request $request): JsonResponse
    {
        $source = $this->requestSource($request);

        return DB::transaction(function () use ($request, $source) {
            $actor = $this->lockActor($request);
            $records = GameBattle::where('source', $source)->whereIn('status', ['ongoing', 'paused'])
                ->where(function ($query) use ($actor) {
                    $query->where('player_id', $actor->id)
                        ->orWhere(function ($opponent) use ($actor) {
                            $opponent->whereNotNull('player_id')->where('opponent_player_id', $actor->id)
                                ->whereNull('opponent_reported_at');
                        });
                })->orderByDesc('id')->limit(2)->get();

            // Without a match ID from Unity, selecting one of multiple matches is unsafe.
            abort_if($records->count() > 1, 409, 'Ada lebih dari satu battle aktif. ID battle diperlukan.');
            if ($records->isEmpty()) {
                return $this->reply(null, 'Tidak ada battle aktif.');
            }
            $record = $records->first();
            $role = (int) $record->player_id === (int) $actor->id ? 'player' : 'opponent';

            return $this->reply($record, 'Battle aktif tersedia.', 200, $role, $role === 'player');
        }, 3);
    }

    public function disconnect(Request $request, string $battle): JsonResponse
    {
        return DB::transaction(function () use ($request, $battle) {
            [$record, $role] = $this->lockParticipantBattle($request, $battle);
            $data = $request->validate([
                'reason' => ['required', Rule::in(['app_paused', 'keluar_sendiri', 'lawan_terputus'])],
                'source' => ['prohibited'], 'player_id' => ['prohibited'],
            ]);
            abort_unless(in_array($record->status, ['ongoing', 'paused'], true), 409, 'Battle sudah selesai.');
            if ($role === 'opponent') {
                // The current Unity client can report its own departure. A claimed opponent
                // identity is not proof of consent, so this must never change the host state.
                abort_if($data['reason'] === 'app_paused', 403, 'Hanya host dapat menjeda battle.');
                if ($record->opponent_disconnected_at) {
                    abort_unless($record->opponent_disconnect_reason === $data['reason'], 409, 'Laporan lawan sudah tercatat.');
                } else {
                    $record->update(['opponent_disconnected_at' => now(), 'opponent_disconnect_reason' => $data['reason']]);
                }

                return $this->reply($record, 'Laporan disconnect lawan tercatat.', 200, $role);
            }

            if ($record->status === 'ongoing') {
                $record->update(['status' => 'paused', 'paused_at' => now(), 'disconnect_reason' => $data['reason']]);
            } elseif ($record->disconnect_reason !== $data['reason']) {
                $record->update(['disconnect_reason' => $data['reason']]);
            }

            return $this->reply($record, 'Battle dijeda.', 200, $role);
        }, 3);
    }

    public function reconnect(Request $request, string $battle): JsonResponse
    {
        return DB::transaction(function () use ($request, $battle) {
            $record = $this->lockOwnedBattle($request, $battle);
            $request->validate(['source' => ['prohibited'], 'player_id' => ['prohibited']]);
            abort_unless(in_array($record->status, ['ongoing', 'paused'], true), 409, 'Battle sudah selesai.');
            if ($record->status === 'paused') {
                $record->update(['status' => 'ongoing', 'last_reconnected_at' => now()]);
            }

            return $this->reply($record, 'Battle dapat dilanjutkan.', 200, 'player', true);
        }, 3);
    }

    private function reportOpponentFinish(Request $request, GameBattle $record): JsonResponse
    {
        // Keep the existing 404 behavior for a participant who has not reported a disconnect.
        abort_unless($record->opponent_disconnected_at, 404);
        $data = $request->validate([
            'winner' => ['required', Rule::in(['player', 'opponent'])],
            'player_hp' => ['prohibited'], 'opponent_hp' => ['prohibited'],
            'source' => ['prohibited'], 'player_id' => ['prohibited'],
        ]);
        $expected = $record->opponent_disconnect_reason === 'keluar_sendiri' ? 'player' : 'opponent';
        abort_unless($data['winner'] === $expected, 409, 'Laporan hasil tidak cocok dengan alasan disconnect.');
        if ($record->opponent_reported_at) {
            abort_unless($record->opponent_reported_winner === $data['winner'], 409);
        } else {
            abort_unless(in_array($record->status, ['ongoing', 'paused'], true), 409, 'Battle sudah selesai.');
            // Store separately. The host status, HP, winner and ended_at stay unchanged even
            // if the opponent claims victory. No verified result can be inferred here.
            $record->update(['opponent_reported_winner' => $data['winner'], 'opponent_reported_at' => now()]);
        }

        return $this->reply($record, 'Laporan hasil lawan tercatat; hasil host tidak diubah.', 200, 'opponent');
    }

    private function checkpoint(Request $request, GameBattle $record, array $hit): array
    {
        $data = $request->validate([
            'active_actor' => ['sometimes', Rule::in(['player', 'opponent', 'selesai'])],
            'is_checkpoint' => ['sometimes', 'boolean'],
            'checkpoint_snapshot' => ['sometimes', 'required', 'array:hp_dokter,hp_virus,giliran_berikutnya,karakter_dokter,karakter_virus,babak,ronde,skor_dokter,skor_virus'],
            'checkpoint_snapshot.hp_dokter' => ['required_with:checkpoint_snapshot', 'integer', 'between:0,'.$record->player_max_hp],
            'checkpoint_snapshot.hp_virus' => ['required_with:checkpoint_snapshot', 'integer', 'between:0,'.$record->opponent_max_hp],
            'checkpoint_snapshot.giliran_berikutnya' => ['required_with:checkpoint_snapshot', Rule::in(['dokter', 'virus'])],
            'checkpoint_snapshot.karakter_dokter' => ['required_with:checkpoint_snapshot', 'string', 'max:100'],
            'checkpoint_snapshot.karakter_virus' => ['required_with:checkpoint_snapshot', 'string', 'max:100'],
            'checkpoint_snapshot.babak' => ['required_with:checkpoint_snapshot', 'integer', 'between:-1,3'],
            'checkpoint_snapshot.ronde' => ['required_with:checkpoint_snapshot', 'integer', 'between:0,2'],
            'checkpoint_snapshot.skor_dokter' => ['required_with:checkpoint_snapshot', 'integer', 'between:0,3'],
            'checkpoint_snapshot.skor_virus' => ['required_with:checkpoint_snapshot', 'integer', 'between:0,3'],
        ]);
        $snapshot = $data['checkpoint_snapshot'] ?? null;
        if ((bool) ($data['is_checkpoint'] ?? false) !== ($snapshot !== null)) {
            $this->invalid('checkpoint_snapshot', 'Flag checkpoint dan snapshot tidak cocok.');
        }
        if ($snapshot !== null) {
            foreach (['hp_dokter', 'hp_virus', 'babak', 'ronde', 'skor_dokter', 'skor_virus'] as $key) {
                $snapshot[$key] = (int) $snapshot[$key];
            }
            if ($snapshot['hp_dokter'] !== (int) $hit['player_hp'] || $snapshot['hp_virus'] !== (int) $hit['opponent_hp']) {
                $this->invalid('checkpoint_snapshot', 'HP checkpoint tidak cocok dengan hit.');
            }
            if ($record->mode === 'story' && $record->stage_code !== 'babak_'.($snapshot['babak'] + 1)) {
                $this->invalid('checkpoint_snapshot', 'Babak checkpoint tidak cocok dengan battle.');
            }
        }

        return ['active_actor' => $data['active_actor'] ?? null, 'checkpoint_snapshot' => $snapshot];
    }

    private function requestSource(Request $request): string
    {
        if ($request->header('X-MediClash-Test') === '1') {
            abort_unless($this->isLocalTest($request), 403);

            return 'demo';
        }

        return 'unity';
    }

    private function isLocalTest(Request $request): bool
    {
        return app()->environment('local') && in_array($request->ip(), ['127.0.0.1', '::1'], true);
    }

    private function lockActor(Request $request): Player
    {
        $actor = $request->user('sanctum');
        $player = Player::query()->lockForUpdate()->findOrFail($actor->id);
        abort_unless($player->isActive(), 403);
        $token = $player->tokens()->whereKey($actor->currentAccessToken()->getKey())->first();
        abort_unless($token && $token->can('player') && (! $token->expires_at || $token->expires_at->isFuture()), 401);

        return $player;
    }

    private function lockOwnedBattle(Request $request, string $id): GameBattle
    {
        $player = $this->lockActor($request);
        $record = GameBattle::where('player_id', $player->id)->whereKey($id)
            ->whereIn('source', GameBattle::SOURCES)->lockForUpdate()->firstOrFail();
        abort_unless($record->source === 'unity' || $this->isLocalTest($request), 404);

        return $record;
    }

    private function lockParticipantBattle(Request $request, string $id): array
    {
        $actor = $this->lockActor($request);
        $record = GameBattle::whereKey($id)->whereNotNull('player_id')->where(function ($query) use ($actor) {
            $query->where('player_id', $actor->id)->orWhere('opponent_player_id', $actor->id);
        })->whereIn('source', GameBattle::SOURCES)->lockForUpdate()->firstOrFail();
        abort_unless($record->source === 'unity' || $this->isLocalTest($request), 404);

        return [$record, (int) $record->player_id === (int) $actor->id ? 'player' : 'opponent'];
    }

    private function matches($model, array $values): bool
    {
        foreach ($values as $key => $value) {
            $stored = $model->getAttribute($key);
            if (is_array($value)) {
                // MySQL JSON may reorder object keys; canonicalize before comparing.
                if (! is_array($stored)) {
                    return false;
                }
                ksort($value);
                ksort($stored);
                if ($value !== $stored) {
                    return false;
                }
                continue;
            }
            if ($value === null ? $stored !== null : ($stored === null || (string) $stored !== (string) $value)) {
                return false;
            }
        }

        return true;
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function reply(?GameBattle $battle, string $message, int $status = 200, ?string $role = null, bool $recovery = false): JsonResponse
    {
        $data = $battle ? [
            'id' => $battle->id, 'battle_code' => $battle->battle_code,
            'source' => $battle->source, 'status' => $battle->status, 'current_turn' => (int) $battle->current_turn,
            'player_hp' => (int) $battle->player_hp, 'opponent_hp' => (int) $battle->opponent_hp,
            'winner' => $battle->winner, 'ended_at' => $battle->ended_at?->toIso8601String(),
            'paused_at' => $battle->paused_at?->toIso8601String(),
            'last_reconnected_at' => $battle->last_reconnected_at?->toIso8601String(),
            'disconnect_reason' => $battle->disconnect_reason,
            'opponent_disconnect_reason' => $battle->opponent_disconnect_reason,
            'opponent_reported_winner' => $battle->opponent_reported_winner,
        ] : null;
        if ($battle && $role !== null) {
            $data['role'] = $role;
        }
        if ($battle && $recovery) {
            // Do not return an old checkpoint as the current playing state.
            $last = $battle->logs()->where('turn_number', $battle->current_turn)->first();
            $data['checkpoint_turn'] = $last?->checkpoint_snapshot !== null ? (int) $last->turn_number : null;
            $data['checkpoint_snapshot'] = $last?->checkpoint_snapshot;
            $data['active_actor'] = $last?->active_actor;
        }

        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status)
            ->header('Cache-Control', 'no-store, private');
    }
}
