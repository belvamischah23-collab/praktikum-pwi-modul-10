<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Models\StoryProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoryProgressController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $progress = StoryProgress::where('player_id', $request->user('sanctum')->id)->first();

        return $this->reply($progress?->payload() ?? StoryProgress::defaults());
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'player_id' => ['prohibited'],
            'current_chapter' => ['required', 'integer', 'between:1,4'],
            'current_stage' => ['required', 'integer', 'between:1,4'],
            'stage_code' => ['required', Rule::in(StoryProgress::STAGES)],
            'phase' => ['required', Rule::in(StoryProgress::PHASES)],
            'dialog_node' => ['nullable', 'string', 'max:100'],
            'unlocked_stages' => ['required', 'array', 'list', 'max:4'],
            'unlocked_stages.*' => ['required', 'string', 'distinct', Rule::in(StoryProgress::STAGES)],
            'completed_stages' => ['present', 'array', 'list', 'max:4'],
            'completed_stages.*' => ['required', 'string', 'distinct', Rule::in(StoryProgress::STAGES)],
            'autosave_data' => ['sometimes', 'array:babak_terbuka,tamat', 'required_array_keys:babak_terbuka,tamat'],
            'autosave_data.babak_terbuka' => ['required_with:autosave_data', 'integer', 'between:1,4'],
            'autosave_data.tamat' => ['required_with:autosave_data', 'boolean'],
        ]);

        $stage = (int) $data['current_stage'];
        $done = count($data['completed_stages']);
        $unlocked = min(4, $done + 1);
        if ((int) $data['current_chapter'] !== $stage || $data['stage_code'] !== 'babak_'.$stage
            || $data['completed_stages'] !== array_slice(StoryProgress::STAGES, 0, $done)
            || $data['unlocked_stages'] !== array_slice(StoryProgress::STAGES, 0, $unlocked)
            || $stage > $unlocked) {
            throw ValidationException::withMessages(['stage_code' => 'Urutan babak dan progres tidak konsisten.']);
        }

        if (isset($data['autosave_data']) && ((int) $data['autosave_data']['babak_terbuka'] !== $unlocked
            || (bool) $data['autosave_data']['tamat'] !== ($done === 4))) {
            throw ValidationException::withMessages(['autosave_data' => 'Ringkasan autosave tidak konsisten.']);
        }

        $progress = DB::transaction(function () use ($request, $data, $done, $stage) {
            $player = $this->resolveAuthorizedPlayer($request);

            $progress = StoryProgress::where('player_id', $player->id)->first();
            // Old saves may not roll back completed chapters. Replaying an unlocked chapter is legitimate.
            $highest = max($done, count($progress?->completed_stages ?? []));
            $values = [
                'current_chapter' => $stage, 'current_stage' => $stage, 'stage_code' => $data['stage_code'],
                'phase' => $data['phase'], 'dialog_node' => $data['dialog_node'] ?? null,
                'completed_stages' => array_slice(StoryProgress::STAGES, 0, $highest),
                'unlocked_stages' => array_slice(StoryProgress::STAGES, 0, min(4, $highest + 1)),
            ];
            if (! $progress) {
                $progress = new StoryProgress();
                $progress->player_id = $player->id;
            }
            $progress->fill($values);
            if (! $progress->exists || $progress->isDirty()) {
                $progress->last_saved_at = now();
                $progress->save();
            }

            return $progress;
        }, 3);

        return $this->reply($progress->payload());
    }

    public function destroy(Request $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            $player = $this->resolveAuthorizedPlayer($request);
            StoryProgress::where('player_id', $player->id)->delete();
        }, 3);

        return $this->reply(StoryProgress::defaults(), 'Story progress berhasil dihapus.');
    }

    private function resolveAuthorizedPlayer(Request $request): Player
    {
        $actor = $request->user('sanctum');
        $player = Player::query()->lockForUpdate()->findOrFail($actor->id);
        abort_unless($player->isActive(), 403);
        $token = $player->tokens()->whereKey($actor->currentAccessToken()->getKey())->first();
        abort_unless($token && $token->can('player') && (! $token->expires_at || $token->expires_at->isFuture()), 401);

        return $player;
    }

    private function reply(array $data, string $message = 'Story progress tersedia.'): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data])
            ->header('Cache-Control', 'no-store, private');
    }
}
