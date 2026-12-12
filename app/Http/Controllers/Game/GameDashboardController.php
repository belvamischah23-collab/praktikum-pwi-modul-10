<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Battle;
use App\Models\Card;
use App\Models\Player;
use Illuminate\View\View;

class GameDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_players' => Player::count(),
            'total_cards' => Card::count(),
            'total_battles' => Battle::count(),
            'paused_battles' => Battle::where('status', 'paused')->count(),
            'ongoing_battles' => Battle::where('status', 'ongoing')->count(),
        ];

        $leaderboard = Player::with('storyProgress')
            ->orderByDesc('wins')
            ->orderBy('losses')
            ->limit(5)
            ->get();

        $recentBattles = Battle::with(['player', 'opponentPlayer'])
            ->withCount('logs')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('game.dashboard', compact('stats', 'leaderboard', 'recentBattles'));
    }
}
