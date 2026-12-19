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
        $demo = $request->header('X-MediClash-Test') === '1';
        if ($demo) {
            abort_unless($this->isLocalTest($request), 403);
        }
        $source = $demo ? 'demo' : 'unity';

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

            // Whitelist fields saved. The Unity checkpoint fields are deliberately not persisted in Phase 2.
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
            $record = $this->lockOwnedBattle($request, $battle);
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

    private function matches($model, array $values): bool
    {
        foreach ($values as $key => $value) {
            $stored = $model->getAttribute($key);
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

    private function reply(GameBattle $battle, string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true, 'message' => $message, 'data' => [
                'id' => $battle->id, 'battle_code' => $battle->battle_code,
                'source' => $battle->source, 'status' => $battle->status, 'current_turn' => (int) $battle->current_turn,
                'player_hp' => (int) $battle->player_hp, 'opponent_hp' => (int) $battle->opponent_hp,
                'winner' => $battle->winner, 'ended_at' => $battle->ended_at?->toIso8601String(),
            ],
        ], $status)->header('Cache-Control', 'no-store, private');
    }
}
