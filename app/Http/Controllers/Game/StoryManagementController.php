<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\StoryProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoryManagementController extends Controller
{
    public function index(Request $request): View
    {
        $input = $request->query('q', '');
        $search = is_string($input) ? mb_substr(trim($input), 0, 20) : '';
        $phase = $request->query('phase');
        $phase = is_string($phase) && in_array($phase, StoryProgress::PHASES, true) ? $phase : 'all';
        $query = StoryProgress::query()->with('player:id,username');
        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->whereHas('player', fn ($players) => $players->whereRaw("username LIKE ? ESCAPE '!'", [$pattern]));
        }
        if ($phase !== 'all') {
            $query->where('phase', $phase);
        }
        $progresses = $query->latest('last_saved_at')->latest('id')->paginate(10)->appends(['q' => $search, 'phase' => $phase]);

        return view('game.story.index', compact('progresses', 'search', 'phase'));
    }
}
