<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayerManagementController extends Controller
{
    public function index(Request $request): View
    {
        // Temporary protection for local development only.
        abort_unless(
            app()->environment('local') &&
            in_array($request->ip(), ['127.0.0.1', '::1'], true),
            404
        );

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
            ->select(['id', 'username', 'status', 'created_at']);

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
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $search]);

        return view(
            'game.players.index',
            compact('players', 'stats', 'search')
        );
    }
}
