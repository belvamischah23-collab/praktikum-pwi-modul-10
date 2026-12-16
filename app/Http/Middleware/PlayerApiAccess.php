<?php

namespace App\Http\Middleware;

use App\Models\Player;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class PlayerApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $player = $request->user('sanctum');

        if (! $player instanceof Player
            || ! ($player->currentAccessToken() instanceof PersonalAccessToken)
            || ! $player->tokenCan('player')) {
            return response()->json([
                'success' => false,
                'message' => 'Token pemain tidak valid.',
                'data' => null,
            ], 401);
        }

        if (! $player->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pemain sedang diblokir atau tidak aktif.',
                'data' => [
                    'status' => $player->effectiveStatus(),
                    'banned_until' => $player->banned_until?->toIso8601String(),
                ],
            ], 403);
        }

        return $next($request);
    }
}
