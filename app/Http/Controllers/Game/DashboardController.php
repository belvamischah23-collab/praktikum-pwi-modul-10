<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Player;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $at = now();
        $stats = [
            'total' => Player::query()->count(),
            'active' => Player::query()->effectiveStatus('active', $at)->count(),
            'temporary' => Player::query()->effectiveStatus('temporary', $at)->count(),
            'permanent' => Player::query()->effectiveStatus('permanent', $at)->count(),
        ];

        // WIB calendar days, converted to the database/application timezone.
        $today = CarbonImmutable::instance($at)->setTimezone('Asia/Jakarta')->startOfDay();
        $timezone = config('app.timezone');
        $registrations = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = $today->subDays($i);

            $registrations[] = [
                'label' => $day->format('d M'),
                'count' => Player::query()
                    ->where('created_at', '>=', $day->setTimezone($timezone))
                    ->where('created_at', '<', $day->addDay()->setTimezone($timezone))
                    ->count(),
            ];
        }

        $chartMax = max(1, max(array_column($registrations, 'count')));

        $recentPlayers = Player::query()
            ->select(['id', 'username', 'status', 'banned_until', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $activities = AdminActivity::query()->latest('id')->limit(5)->get();

        return view('game.dashboard.index', compact(
            'stats', 'registrations', 'chartMax', 'recentPlayers', 'activities', 'at'
        ));
    }
}
