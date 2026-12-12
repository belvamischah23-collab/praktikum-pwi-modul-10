<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Models\StoryProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlayerManagementController extends Controller
{
    public function index(Request $request): View
    {
        $input = $request->query('q', '');
        $search = is_string($input)
            ? mb_substr(trim($input), 0, 20)
            : '';

        $stats = [
            'total' => Player::query()->count(),
            'active' => Player::query()
                ->where('status', 'active')->count(),
            'banned' => Player::query()
                ->where('status', 'banned')->count(),
        ];

        $query = Player::query()
            ->with('storyProgress')
            ->select(['id', 'username', 'status', 'wins', 'losses', 'created_at']);

        if ($search !== '') {
            $literal = str_replace(
                ['!', '%', '_'],
                ['!!', '!%', '!_'],
                $search
            );

            $query->whereRaw(
                "username LIKE ? ESCAPE '!'",
                ['%'.$literal.'%']
            );
        }

        $players = $query
            ->orderByDesc('wins')
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $search]);

        return view(
            'game.players.index',
            compact('players', 'stats', 'search')
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'alpha_dash', 'unique:players,username'],
            'password' => ['required', 'string', 'min:6'],
            'status' => ['required', 'in:active,banned'],
        ]);

        Player::create([
            'username' => $validated['username'],
            'password' => $validated['password'],
            'status' => $validated['status'],
            'banned_at' => $validated['status'] === 'banned' ? now() : null,
        ]);

        return redirect()->route('game.players.index')->with('message', 'Player berhasil ditambahkan.');
    }

    public function show(Player $player): View
    {
        $player->load(['storyProgress.activeBattle']);

        $battles = $player->battles()
            ->withCount('logs')
            ->latest('id')
            ->paginate(10);

        return view('game.players.show', compact('player', 'battles'));
    }

    public function update(Request $request, Player $player): RedirectResponse
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:20',
                'alpha_dash',
                Rule::unique('players', 'username')->ignore($player->id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'status' => ['required', 'in:active,banned'],
        ]);

        $updates = [
            'username' => $validated['username'],
            'status' => $validated['status'],
            'banned_at' => $validated['status'] === 'banned' ? ($player->banned_at ?? now()) : null,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = $validated['password'];
        }

        $player->update($updates);

        return redirect()->route('game.players.show', $player)->with('message', 'Data player berhasil diperbarui.');
    }

    public function resetStory(Player $player): RedirectResponse
    {
        StoryProgress::updateOrCreate(
            ['player_id' => $player->id],
            [
                'current_chapter' => 1,
                'current_stage' => 1,
                'stage_code' => 'stage_1',
                'phase' => 'story',
                'dialog_node' => null,
                'unlocked_stages' => ['stage_1'],
                'completed_stages' => [],
                'active_battle_id' => null,
                'player_deck_state' => null,
                'autosave_data' => null,
                'last_saved_at' => now(),
            ]
        );

        return redirect()->route('game.players.show', $player)->with('message', 'Progress story player direset ke Stage 1.');
    }

    public function destroy(Player $player): RedirectResponse
    {
        $player->tokens()->delete();
        $player->delete();

        return redirect()->route('game.players.index')->with('message', 'Player berhasil dihapus.');
    }
}
