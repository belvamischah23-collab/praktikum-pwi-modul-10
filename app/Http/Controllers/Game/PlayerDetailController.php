<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Player;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

class PlayerDetailController extends Controller
{
    public function show(string $player): Response
    {
        // Read only: the existing admin middleware protects this route.
        // Never select the password or token hash for the detail page.
        $player = Player::query()->select([
            'id',
            'username',
            'status',
            'last_login_at',
            'banned_at',
            'banned_until',
            'ban_reason',
            'created_at',
            'updated_at',
        ])->findOrFail($player);

        $at = now();
        $state = $player->effectiveStatus($at);
        $statusLabel = match ($state) {
            'active' => 'Active',
            'temporary' => 'Temporary Ban',
            'permanent' => 'Permanent Ban',
            default => 'Unknown',
        };

        // Use the stable player ID, not the changeable username.
        $activities = AdminActivity::query()
            ->where('player_id', $player->id)
            ->latest('id')
            ->paginate(10, [
                'id',
                'admin_id',
                'admin_username',
                'player_username',
                'action',
                'details',
                'created_at',
            ], 'activity_page');

        $sessions = $player->tokens()
            ->latest('id')
            ->paginate(10, [
                'id',
                'name',
                'abilities',
                'created_at',
                'last_used_at',
                'expires_at',
            ], 'session_page')
            ->through(fn (PersonalAccessToken $token) => $this->sessionSummary($token, $state, $at));

        // Each table has its own page parameter. Keep the other table's page.
        $activities->appends(['session_page' => $sessions->currentPage()])->fragment('activity');
        $sessions->appends(['activity_page' => $activities->currentPage()])->fragment('sessions');

        return response()->view('game.players.show', compact(
            'player',
            'state',
            'statusLabel',
            'activities',
            'sessions'
        ))->header('Cache-Control', 'no-store, private');
    }

    private function sessionSummary(
        PersonalAccessToken $token,
        string $accountState,
        CarbonInterface $at
    ): array {
        // Sanctum applies both the global maximum age and per-token expiry.
        $expiresAt = $token->expires_at;
        $lifetime = config('sanctum.expiration');

        if ($lifetime && $token->created_at !== null) {
            $maximum = $token->created_at->copy()->addMinutes((int) $lifetime);

            if ($expiresAt === null || $maximum->lt($expiresAt)) {
                $expiresAt = $maximum;
            }
        }

        $abilities = (array) $token->abilities;

        $state = match (true) {
            $expiresAt !== null && $expiresAt->lte($at) => 'expired',
            $accountState !== 'active' => 'blocked',
            ! in_array('player', $abilities, true) && ! in_array('*', $abilities, true) => 'restricted',
            $lifetime && $token->created_at === null => 'unknown',
            default => 'available',
        };

        // Expose only presentation metadata. No secret, hash or raw token object.
        return [
            'name' => $token->name,
            'created_at' => $token->created_at,
            'last_used_at' => $token->last_used_at,
            'expires_at' => $expiresAt,
            'state' => $state,
        ];
    }
}
