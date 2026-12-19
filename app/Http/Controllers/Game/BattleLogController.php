<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\GameBattle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BattleLogController extends Controller
{
    public function index(Request $request): View
    {
        $input = $request->query('q', '');
        $search = is_string($input) ? mb_substr(trim($input), 0, 100) : '';
        $status = $this->filter($request, 'status', GameBattle::STATUSES);
        $mode = $this->filter($request, 'mode', GameBattle::MODES);
        $source = $this->filter($request, 'source', GameBattle::SOURCES);

        $query = GameBattle::query()->withCount('logs');

        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->where(function (Builder $query) use ($pattern, $search) {
                $query->whereRaw("player_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("opponent_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("battle_code LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("stage_code LIKE ? ESCAPE '!'", [$pattern]);
                if (ctype_digit($search) && strlen($search) <= 18) {
                    $query->orWhere('id', (int) $search);
                }
            });
        }

        foreach (['status' => $status, 'mode' => $mode, 'source' => $source] as $column => $value) {
            if ($value !== 'all') {
                $query->where($column, $value);
            }
        }

        $battles = $query->latest('started_at')->latest('id')->paginate(10)->appends([
            'q' => $search, 'status' => $status, 'mode' => $mode, 'source' => $source,
        ]);
        $counts = GameBattle::query()->where('source', 'unity')
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $stats = [
            'total' => $counts->sum(),
            'ongoing' => $counts->get('ongoing', 0),
            'finished' => $counts->get('finished', 0),
            'interrupted' => $counts->get('paused', 0) + $counts->get('abandoned', 0),
            'demo' => GameBattle::where('source', 'demo')->count(),
        ];

        return view('game.battles.index', compact('battles', 'search', 'status', 'mode', 'source', 'stats'));
    }

    public function show(Request $request, GameBattle $battle): View
    {
        $attacker = $this->filter($request, 'attacker', ['player', 'opponent']);
        $input = $request->query('card', '');
        $card = is_string($input) ? mb_substr(trim($input), 0, 100) : '';

        $summary = $battle->logs()->selectRaw('attacker_type, COUNT(*) AS hits, SUM(damage) AS damage')
            ->groupBy('attacker_type')->get()->keyBy('attacker_type');
        $topCards = $battle->logs()->selectRaw('card_code, card_name, COUNT(*) AS uses_count, SUM(damage) AS damage')
            ->groupBy('card_code', 'card_name')->orderByDesc('uses_count')->orderBy('card_code')->orderBy('card_name')->limit(5)->get();

        $query = $battle->logs();
        if ($attacker !== 'all') {
            $query->where('attacker_type', $attacker);
        }
        if ($card !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $card).'%';
            $query->where(function (Builder $query) use ($pattern) {
                $query->whereRaw("card_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("card_code LIKE ? ESCAPE '!'", [$pattern]);
            });
        }
        $logs = $query->orderBy('turn_number')->paginate(20)->appends(['attacker' => $attacker, 'card' => $card]);
        $duration = $battle->ended_at && $battle->ended_at->gte($battle->started_at)
            ? (int) $battle->started_at->diffInSeconds($battle->ended_at) : null;

        return view('game.battles.show', compact('battle', 'logs', 'summary', 'topCards', 'attacker', 'card', 'duration'));
    }

    private function filter(Request $request, string $key, array $allowed): string
    {
        $value = $request->query($key, 'all');

        return is_string($value) && in_array($value, $allowed, true) ? $value : 'all';
    }
}
