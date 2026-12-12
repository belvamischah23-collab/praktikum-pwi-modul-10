<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\BattleLog;
use App\Models\Player;
use App\Models\StoryProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BattleController extends Controller
{
    /**
     * GET /api/battles
     * Mengambil riwayat seluruh battle milik player yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $playerId = $request->user()->id;

        $query = Battle::withCount('logs')
            ->where(function ($q) use ($playerId) {
                $q->where('player_id', $playerId)
                    ->orWhere('opponent_player_id', $playerId);
            })
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('mode')) {
            $query->where('mode', $request->query('mode'));
        }

        $battles = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat battle berhasil diambil',
            'total_data' => $battles->count(),
            'data' => $battles,
        ], 200);
    }

    /**
     * POST /api/battles
     * Memulai sesi battle baru (story/pvp/practice) beserta state awal kartu & checkpoint.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['sometimes', 'in:story,pvp,practice'],
            'stage_code' => ['nullable', 'string', 'max:50'],
            'opponent_player_id' => ['nullable', 'integer', 'exists:players,id'],
            'opponent_name' => ['nullable', 'string', 'max:100'],
            'player_max_hp' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'opponent_max_hp' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'card_usage_state' => ['nullable', 'array'],
            'checkpoint_state' => ['nullable', 'array'],
        ]);

        /** @var Player $player */
        $player = $request->user();
        $mode = $validated['mode'] ?? 'story';
        $playerMaxHp = $validated['player_max_hp'] ?? 100;
        $opponentMaxHp = $validated['opponent_max_hp'] ?? 100;

        $battle = DB::transaction(function () use ($player, $validated, $mode, $playerMaxHp, $opponentMaxHp) {
            $battle = Battle::create([
                'battle_code' => (string) Str::uuid(),
                'mode' => $mode,
                'stage_code' => $validated['stage_code'] ?? null,
                'player_id' => $player->id,
                'opponent_player_id' => $validated['opponent_player_id'] ?? null,
                'opponent_name' => $validated['opponent_name'] ?? ($mode === 'story' ? 'Enemy' : 'Opponent'),
                'status' => 'ongoing',
                'current_turn' => 1,
                'active_actor' => 'player',
                'player_hp' => $playerMaxHp,
                'player_max_hp' => $playerMaxHp,
                'opponent_hp' => $opponentMaxHp,
                'opponent_max_hp' => $opponentMaxHp,
                'card_usage_state' => $validated['card_usage_state'] ?? null,
                'checkpoint_state' => $validated['checkpoint_state'] ?? null,
                'started_at' => now(),
            ]);

            if ($mode === 'story') {
                $progress = StoryProgress::firstOrCreate(
                    ['player_id' => $player->id],
                    [
                        'current_chapter' => 1,
                        'current_stage' => 1,
                        'stage_code' => $validated['stage_code'] ?? 'stage_1',
                        'phase' => 'battle',
                        'unlocked_stages' => [$validated['stage_code'] ?? 'stage_1'],
                        'completed_stages' => [],
                    ]
                );

                $progress->update([
                    'phase' => 'battle',
                    'stage_code' => $validated['stage_code'] ?? $progress->stage_code,
                    'active_battle_id' => $battle->id,
                    'last_saved_at' => now(),
                ]);
            }

            return $battle;
        });

        return response()->json([
            'success' => true,
            'message' => 'Battle berhasil dimulai',
            'data' => $battle,
        ], 201);
    }

    /**
     * GET /api/battles/active
     * Mengecek apakah player punya battle yang masih ongoing atau paused (karena DC).
     */
    public function active(Request $request): JsonResponse
    {
        $playerId = $request->user()->id;

        $battle = Battle::with(['logs'])
            ->where(function ($query) use ($playerId) {
                $query->where('player_id', $playerId)
                    ->orWhere('opponent_player_id', $playerId);
            })
            ->whereIn('status', ['ongoing', 'paused'])
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'message' => $battle
                ? 'Battle aktif ditemukan dan siap dilanjutkan'
                : 'Tidak ada battle aktif',
            'data' => $battle,
        ], 200);
    }

    /**
     * GET /api/battles/{battle}
     * Mengambil detail battle beserta seluruh riwayat hit/damage & checkpoint.
     */
    public function show(Request $request, Battle $battle): JsonResponse
    {
        if (!$battle->hasParticipant($request->user()->id)) {
            return $this->forbiddenResponse();
        }

        $battle->load(['logs']);

        return response()->json([
            'success' => true,
            'message' => 'Detail battle berhasil diambil',
            'data' => $battle,
        ], 200);
    }

    /**
     * POST /api/battles/{battle}/hits
     * Mencatat aksi serangan/efek kartu (siapa menyerang siapa, kartu, damage/efek)
     * sekaligus memperbarui sisa pemakaian kartu dan checkpoint battle.
     */
    public function recordHit(Request $request, Battle $battle): JsonResponse
    {
        if (!$battle->hasParticipant($request->user()->id)) {
            return $this->forbiddenResponse();
        }

        if ($battle->status !== 'ongoing') {
            return response()->json([
                'success' => false,
                'message' => 'Battle sedang dalam status ' . $battle->status . ', tidak dapat mencatat hit sebelum dilanjutkan',
                'data' => $battle,
            ], 409);
        }

        $validated = $request->validate([
            'turn_number' => ['sometimes', 'integer', 'min:1'],
            'attacker_type' => ['required', 'in:player,opponent,enemy'],
            'attacker_player_id' => ['nullable', 'integer', 'exists:players,id'],
            'attacker_name' => ['required', 'string', 'max:100'],
            'target_type' => ['required', 'in:player,opponent,enemy'],
            'target_player_id' => ['nullable', 'integer', 'exists:players,id'],
            'target_name' => ['required', 'string', 'max:100'],
            'card_code' => ['required', 'string', 'max:60'],
            'card_name' => ['required', 'string', 'max:100'],
            'damage' => ['required', 'integer', 'min:0'],
            'effect_type' => ['nullable', 'string', 'max:50'],
            'effect_value' => ['nullable', 'integer'],
            'effect_description' => ['nullable', 'string', 'max:500'],
            'effect_payload' => ['nullable', 'array'],
            'action_description' => ['nullable', 'string', 'max:500'],
            'attacker_hp_after' => ['nullable', 'integer', 'min:0'],
            'target_hp_after' => ['nullable', 'integer', 'min:0'],
            'player_hp' => ['nullable', 'integer', 'min:0'],
            'opponent_hp' => ['nullable', 'integer', 'min:0'],
            'active_actor' => ['nullable', 'string', 'max:20'],
            'card_usage_state' => ['nullable', 'array'],
            'is_checkpoint' => ['sometimes', 'boolean'],
            'checkpoint_snapshot' => ['nullable', 'array'],
        ]);

        // Jika client belum mengirim card_usage_state baru tapi server menyimpan remaining_cards,
        // kurangi sisa kartu secara authoritative di server agar tidak bisa di-cheat.
        $nextCardUsageState = $validated['card_usage_state'] ?? $battle->card_usage_state;
        if (!array_key_exists('card_usage_state', $validated) && $validated['attacker_type'] === 'player') {
            $cardCheck = $this->consumeCardFromState($nextCardUsageState, $validated['card_code']);
            if ($cardCheck['error'] !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $cardCheck['error'],
                    'data' => $battle->card_usage_state,
                ], 422);
            }
            $nextCardUsageState = $cardCheck['state'];
        }

        $result = DB::transaction(function () use ($battle, $validated, $nextCardUsageState) {
            $nextSequence = ((int) $battle->logs()->max('sequence_number')) + 1;
            $turnNumber = $validated['turn_number'] ?? $battle->current_turn;
            $isCheckpoint = $validated['is_checkpoint'] ?? false;

            $actionDescription = $validated['action_description']
                ?? $this->buildActionDescription($validated);

            $log = BattleLog::create([
                'battle_id' => $battle->id,
                'turn_number' => $turnNumber,
                'sequence_number' => $nextSequence,
                'attacker_type' => $validated['attacker_type'],
                'attacker_player_id' => $validated['attacker_player_id'] ?? null,
                'attacker_name' => $validated['attacker_name'],
                'target_type' => $validated['target_type'],
                'target_player_id' => $validated['target_player_id'] ?? null,
                'target_name' => $validated['target_name'],
                'card_code' => $validated['card_code'],
                'card_name' => $validated['card_name'],
                'damage' => $validated['damage'],
                'effect_type' => $validated['effect_type'] ?? null,
                'effect_value' => $validated['effect_value'] ?? null,
                'effect_description' => $validated['effect_description'] ?? null,
                'effect_payload' => $validated['effect_payload'] ?? null,
                'action_description' => $actionDescription,
                'attacker_hp_after' => $validated['attacker_hp_after'] ?? null,
                'target_hp_after' => $validated['target_hp_after'] ?? null,
                'is_checkpoint' => $isCheckpoint,
                'checkpoint_snapshot' => $validated['checkpoint_snapshot'] ?? null,
            ]);

            $battleUpdates = [
                'current_turn' => $turnNumber,
                'active_actor' => $validated['active_actor'] ?? $battle->active_actor,
                'player_hp' => $validated['player_hp'] ?? $battle->player_hp,
                'opponent_hp' => $validated['opponent_hp'] ?? $battle->opponent_hp,
                'card_usage_state' => $nextCardUsageState,
            ];

            if (!empty($validated['checkpoint_snapshot'])) {
                $battleUpdates['checkpoint_state'] = $validated['checkpoint_snapshot'];
            }

            $battle->update($battleUpdates);

            return [
                'log' => $log,
                'battle' => $battle->fresh(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Log hit/damage berhasil disimpan',
            'data' => $result,
        ], 201);
    }

    /**
     * POST /api/battles/{battle}/checkpoint
     * Menyimpan checkpoint state battle dan sisa pemakaian kartu.
     */
    public function saveCheckpoint(Request $request, Battle $battle): JsonResponse
    {
        if (!$battle->hasParticipant($request->user()->id)) {
            return $this->forbiddenResponse();
        }

        if (in_array($battle->status, ['finished', 'abandoned'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Battle sudah berakhir, checkpoint tidak dapat diperbarui',
                'data' => $battle,
            ], 409);
        }

        $validated = $request->validate([
            'current_turn' => ['sometimes', 'integer', 'min:1'],
            'active_actor' => ['sometimes', 'string', 'max:20'],
            'player_hp' => ['sometimes', 'integer', 'min:0'],
            'opponent_hp' => ['sometimes', 'integer', 'min:0'],
            'card_usage_state' => ['nullable', 'array'],
            'checkpoint_state' => ['required', 'array'],
        ]);

        $battle->update([
            'current_turn' => $validated['current_turn'] ?? $battle->current_turn,
            'active_actor' => $validated['active_actor'] ?? $battle->active_actor,
            'player_hp' => $validated['player_hp'] ?? $battle->player_hp,
            'opponent_hp' => $validated['opponent_hp'] ?? $battle->opponent_hp,
            'card_usage_state' => $validated['card_usage_state'] ?? $battle->card_usage_state,
            'checkpoint_state' => $validated['checkpoint_state'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Checkpoint battle berhasil disimpan',
            'data' => $battle->fresh(),
        ], 200);
    }

    /**
     * POST /api/battles/{battle}/disconnect
     * Dipanggil saat player terputus (disconnect) agar battle di-pause dan state terakhir tersimpan
     * sehingga bisa dilanjutkan lagi ketika reconnect.
     */
    public function disconnect(Request $request, Battle $battle): JsonResponse
    {
        if (!$battle->hasParticipant($request->user()->id)) {
            return $this->forbiddenResponse();
        }

        if (in_array($battle->status, ['finished', 'abandoned'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Battle sudah selesai, tidak perlu di-pause',
                'data' => $battle,
            ], 409);
        }

        $validated = $request->validate([
            'reason' => ['sometimes', 'string', 'max:50'],
            'current_turn' => ['sometimes', 'integer', 'min:1'],
            'active_actor' => ['sometimes', 'string', 'max:20'],
            'player_hp' => ['sometimes', 'integer', 'min:0'],
            'opponent_hp' => ['sometimes', 'integer', 'min:0'],
            'card_usage_state' => ['nullable', 'array'],
            'checkpoint_state' => ['nullable', 'array'],
        ]);

        $battle->update([
            'status' => 'paused',
            'pause_reason' => $validated['reason'] ?? 'player_disconnected',
            'disconnected_by_player_id' => $request->user()->id,
            'disconnected_at' => now(),
            'current_turn' => $validated['current_turn'] ?? $battle->current_turn,
            'active_actor' => $validated['active_actor'] ?? $battle->active_actor,
            'player_hp' => $validated['player_hp'] ?? $battle->player_hp,
            'opponent_hp' => $validated['opponent_hp'] ?? $battle->opponent_hp,
            'card_usage_state' => $validated['card_usage_state'] ?? $battle->card_usage_state,
            'checkpoint_state' => $validated['checkpoint_state'] ?? $battle->checkpoint_state,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Disconnect tercatat, battle dijeda dan siap dilanjutkan saat reconnect',
            'data' => $battle->fresh(),
        ], 200);
    }

    /**
     * POST /api/battles/{battle}/reconnect
     * Melanjutkan battle yang sempat paused akibat disconnect dari checkpoint terakhir.
     */
    public function reconnect(Request $request, Battle $battle): JsonResponse
    {
        if (!$battle->hasParticipant($request->user()->id)) {
            return $this->forbiddenResponse();
        }

        if (in_array($battle->status, ['finished', 'abandoned'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Battle sudah berakhir dan tidak dapat dilanjutkan',
                'data' => $battle,
            ], 409);
        }

        $battle->update([
            'status' => 'ongoing',
            'pause_reason' => null,
            'reconnected_at' => now(),
        ]);

        $battle->load(['logs']);

        return response()->json([
            'success' => true,
            'message' => 'Reconnect berhasil, battle dilanjutkan dari checkpoint terakhir',
            'data' => $battle,
        ], 200);
    }

    /**
     * POST /api/battles/{battle}/finish
     * Mengakhiri battle, memperbarui wins/losses player secara aman di server,
     * dan melepas active_battle_id pada story progress jika mode story.
     */
    public function finish(Request $request, Battle $battle): JsonResponse
    {
        if (!$battle->hasParticipant($request->user()->id)) {
            return $this->forbiddenResponse();
        }

        if (in_array($battle->status, ['finished', 'abandoned'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Battle sudah pernah diselesaikan sebelumnya',
                'data' => $battle,
            ], 409);
        }

        $validated = $request->validate([
            'winner' => ['required', 'in:player,opponent,draw,abandoned'],
            'player_hp' => ['sometimes', 'integer', 'min:0'],
            'opponent_hp' => ['sometimes', 'integer', 'min:0'],
            'card_usage_state' => ['nullable', 'array'],
            'checkpoint_state' => ['nullable', 'array'],
        ]);

        $winner = $validated['winner'];
        $finalStatus = $winner === 'abandoned' ? 'abandoned' : 'finished';

        $updatedBattle = DB::transaction(function () use ($battle, $validated, $winner, $finalStatus) {
            $battle->update([
                'status' => $finalStatus,
                'winner' => $winner,
                'pause_reason' => null,
                'player_hp' => $validated['player_hp'] ?? $battle->player_hp,
                'opponent_hp' => $validated['opponent_hp'] ?? $battle->opponent_hp,
                'card_usage_state' => $validated['card_usage_state'] ?? $battle->card_usage_state,
                'checkpoint_state' => $validated['checkpoint_state'] ?? $battle->checkpoint_state,
                'ended_at' => now(),
            ]);

            if ($winner === 'player') {
                $battle->player()->increment('wins');
                if ($battle->opponent_player_id !== null) {
                    $battle->opponentPlayer()->increment('losses');
                }
            } elseif ($winner === 'opponent') {
                $battle->player()->increment('losses');
                if ($battle->opponent_player_id !== null) {
                    $battle->opponentPlayer()->increment('wins');
                }
            }

            StoryProgress::where('active_battle_id', $battle->id)->update([
                'active_battle_id' => null,
                'last_saved_at' => now(),
            ]);

            return $battle->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Battle selesai diproses',
            'data' => $updatedBattle,
        ], 200);
    }

    /**
     * DELETE /api/battles/{battle}
     * Menghapus riwayat battle milik player yang login.
     */
    public function destroy(Request $request, Battle $battle): JsonResponse
    {
        if (!$battle->hasParticipant($request->user()->id)) {
            return $this->forbiddenResponse();
        }

        DB::transaction(function () use ($battle) {
            StoryProgress::where('active_battle_id', $battle->id)->update([
                'active_battle_id' => null,
            ]);
            $battle->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Riwayat battle berhasil dihapus',
            'data' => null,
        ], 200);
    }

    /**
     * Mengurangi sisa pemakaian kartu jika struktur `remaining_cards` tersedia di server.
     *
     * @return array{state: array<string, mixed>|null, error: string|null}
     */
    private function consumeCardFromState(?array $state, string $cardCode): array
    {
        if ($state === null || !isset($state['remaining_cards']) || !is_array($state['remaining_cards'])) {
            return ['state' => $state, 'error' => null];
        }

        if (!array_key_exists($cardCode, $state['remaining_cards'])) {
            return ['state' => $state, 'error' => null];
        }

        $remaining = (int) $state['remaining_cards'][$cardCode];
        if ($remaining <= 0) {
            return [
                'state' => $state,
                'error' => 'Sisa pemakaian kartu ' . $cardCode . ' sudah habis',
            ];
        }

        $state['remaining_cards'][$cardCode] = $remaining - 1;
        $used = (int) ($state['used_cards'][$cardCode] ?? 0);
        $state['used_cards'][$cardCode] = $used + 1;

        return ['state' => $state, 'error' => null];
    }

    /**
     * Membuat ringkasan aksi serangan jika client tidak mengirimkan action_description.
     *
     * @param array<string, mixed> $payload
     */
    private function buildActionDescription(array $payload): string
    {
        $base = sprintf(
            '%s menyerang %s menggunakan %s (%d DMG)',
            $payload['attacker_name'],
            $payload['target_name'],
            $payload['card_name'],
            $payload['damage']
        );

        if (!empty($payload['effect_type'])) {
            $effectValue = isset($payload['effect_value']) ? ' ' . $payload['effect_value'] : '';
            $base .= ' + efek ' . $payload['effect_type'] . $effectValue;
        }

        return $base;
    }

    private function forbiddenResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki akses ke battle ini',
            'data' => null,
        ], 403);
    }
}
