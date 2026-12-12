<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerApiController extends Controller
{
    /**
     * GET /api/players (dan /api/leaderboard)
     * Mengambil daftar player / leaderboard berdasarkan wins tertinggi.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Player::query()
            ->with('storyProgress:id,player_id,current_chapter,current_stage,stage_code,phase')
            ->orderByDesc('wins')
            ->orderBy('losses')
            ->orderBy('id');

        if ($request->filled('search')) {
            $query->where('username', 'like', '%' . $request->query('search') . '%');
        }

        $players = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar player berhasil diambil',
            'total_data' => $players->count(),
            'data' => $players,
        ], 200);
    }

    /**
     * GET /api/players/{player}
     * Mengambil detail profil player beserta progress story-nya.
     */
    public function show(Player $player): JsonResponse
    {
        $player->load('storyProgress');

        return response()->json([
            'success' => true,
            'message' => 'Detail player berhasil diambil',
            'data' => $player,
        ], 200);
    }
}
