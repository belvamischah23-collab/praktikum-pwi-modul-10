<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\StoryProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameBattleController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $mode = $request->query('mode');

        $battles = Battle::with(['player', 'opponentPlayer'])
            ->withCount('logs')
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->when($mode, fn ($query, $value) => $query->where('mode', $value))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('game.battles.index', compact('battles', 'status', 'mode'));
    }

    public function show(Battle $battle): View
    {
        $battle->load(['player', 'opponentPlayer', 'disconnectedBy', 'logs']);

        return view('game.battles.show', compact('battle'));
    }

    public function destroy(Battle $battle): RedirectResponse
    {
        StoryProgress::where('active_battle_id', $battle->id)->update([
            'active_battle_id' => null,
        ]);

        $battle->delete();

        return redirect()->route('game.battles.index')->with('message', 'Riwayat battle berhasil dihapus.');
    }
}
