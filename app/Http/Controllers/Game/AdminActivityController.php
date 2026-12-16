<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminActivityController extends Controller
{
    public function index(Request $request): View
    {
        $input = $request->query('q', '');
        $search = is_string($input) ? mb_substr(trim($input), 0, 30) : '';
        $action = $request->query('action', 'all');

        if (! is_string($action) || ! array_key_exists($action, AdminActivity::ACTIONS)) {
            $action = 'all';
        }

        $query = AdminActivity::query();

        if ($search !== '') {
            $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $pattern = '%'.$literal.'%';

            $query->where(function (Builder $query) use ($pattern) {
                $query->whereRaw("admin_username LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("player_username LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($action !== 'all') {
            $query->where('action', $action);
        }

        $activities = $query->latest('id')->paginate(15)->appends([
            'q' => $search,
            'action' => $action,
        ]);

        $actions = AdminActivity::ACTIONS;

        return view('game.activity.index', compact('activities', 'search', 'action', 'actions'));
    }
}
