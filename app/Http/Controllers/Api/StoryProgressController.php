<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\StoryProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoryProgressController extends Controller
{
    /**
     * GET /api/story/progress
     * Mengambil autosave progress story terakhir milik player (otomatis buat baru di Stage 1 jika belum ada).
     */
    public function show(Request $request): JsonResponse
    {
        $progress = StoryProgress::firstOrCreate(
            ['player_id' => $request->user()->id],
            $this->defaultProgressPayload()
        );

        $progress->load(['activeBattle.logs']);

        return response()->json([
            'success' => true,
            'message' => 'Progress story berhasil diambil',
            'data' => $progress,
        ], 200);
    }

    /**
     * PUT /api/story/progress atau POST /api/story/autosave
     * Menyimpan autosave progress story terakhir (chapter, stage, dialog, deck, dan battle aktif).
     */
    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_chapter' => ['sometimes', 'integer', 'min:1'],
            'current_stage' => ['sometimes', 'integer', 'min:1'],
            'stage_code' => ['sometimes', 'string', 'max:50'],
            'phase' => ['sometimes', 'in:story,dialog,battle,reward,completed'],
            'dialog_node' => ['nullable', 'string', 'max:100'],
            'unlocked_stages' => ['nullable', 'array'],
            'unlocked_stages.*' => ['string', 'max:50'],
            'completed_stages' => ['nullable', 'array'],
            'completed_stages.*' => ['string', 'max:50'],
            'active_battle_id' => ['nullable', 'integer', 'exists:battles,id'],
            'player_deck_state' => ['nullable', 'array'],
            'autosave_data' => ['nullable', 'array'],
        ]);

        $playerId = $request->user()->id;

        if (!empty($validated['active_battle_id'])) {
            $battle = Battle::find($validated['active_battle_id']);
            if (!$battle || !$battle->hasParticipant($playerId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Battle aktif bukan milik player ini',
                    'data' => null,
                ], 403);
            }
        }

        $progress = StoryProgress::firstOrCreate(
            ['player_id' => $playerId],
            $this->defaultProgressPayload()
        );

        $progress->update([
            ...$validated,
            'last_saved_at' => now(),
        ]);

        $progress->load(['activeBattle']);

        return response()->json([
            'success' => true,
            'message' => 'Autosave progress story berhasil disimpan',
            'data' => $progress,
        ], 200);
    }

    /**
     * POST /api/story/reset
     * Mengulang progress story dari Stage 1 (fitur New Game).
     */
    public function reset(Request $request): JsonResponse
    {
        $progress = StoryProgress::firstOrCreate(
            ['player_id' => $request->user()->id],
            $this->defaultProgressPayload()
        );

        $progress->update([
            ...$this->defaultProgressPayload(),
            'player_deck_state' => null,
            'autosave_data' => null,
            'last_saved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Progress story berhasil direset ke Stage 1',
            'data' => $progress->fresh(),
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultProgressPayload(): array
    {
        return [
            'current_chapter' => 1,
            'current_stage' => 1,
            'stage_code' => 'stage_1',
            'phase' => 'story',
            'dialog_node' => null,
            'unlocked_stages' => ['stage_1'],
            'completed_stages' => [],
            'active_battle_id' => null,
            'last_saved_at' => now(),
        ];
    }
}
