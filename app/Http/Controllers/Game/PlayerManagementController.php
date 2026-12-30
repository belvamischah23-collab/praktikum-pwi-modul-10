<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Services\AdminApiClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class PlayerManagementController extends Controller
{
    public function __construct(
        private readonly AdminApiClient $api
    ) {
    }

    public function index(Request $request): View
    {
        $response = $this->api->get('/api/admin/players', [
            'q' => $request->query('q', ''),
            'status' => $request->query('status', 'all'),
            'page' => $request->query('page', 1),
        ]);

        $payload = $response['data'];
        $search = $payload['search'];
        $filter = $payload['filter'];
        $stats = $payload['stats'];
        $at = CarbonImmutable::parse($payload['at']);

        $items = array_map(function (array $row) {
            $player = new Player();
            $player->forceFill([
                'id' => $row['id'],
                'username' => $row['username'],
                'status' => $row['status'],
                'last_login_at' => $row['last_login_at'],
                'banned_at' => $row['banned_at'],
                'banned_until' => $row['banned_until'],
                'ban_reason' => $row['ban_reason'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
            ]);
            $player->exists = true;

            return $player;
        }, $payload['players']['data']);

        $players = new LengthAwarePaginator(
            $items,
            $payload['players']['total'],
            $payload['players']['per_page'],
            $payload['players']['current_page'],
            [
                'path' => route('game.players.index'),
                'query' => [
                    'q' => $search,
                    'status' => $filter,
                ],
            ]
        );

        return view('game.players.index', compact(
            'players',
            'stats',
            'search',
            'filter',
            'at'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->api->post('/api/admin/players', $request->only([
            'username',
            'password',
            'password_confirmation',
        ]));

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil dibuat.');
    }

    public function update(Request $request, Player $player): RedirectResponse
    {
        $this->api->patch("/api/admin/players/{$player->id}", $request->only([
            'username',
        ]));

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Username pemain berhasil diperbarui.');
    }

    public function ban(Request $request, Player $player): RedirectResponse
    {
        $this->api->patch("/api/admin/players/{$player->id}/ban", $request->only([
            'ban_type',
            'ban_reason',
            'duration_mode',
            'preset_days',
            'custom_days',
            'ends_at',
        ]));

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil diblokir.');
    }

    public function unban(Player $player): RedirectResponse
    {
        $this->api->patch("/api/admin/players/{$player->id}/unban");

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil diaktifkan kembali.');
    }

    public function destroy(Request $request, Player $player): RedirectResponse
    {
        $this->api->delete("/api/admin/players/{$player->id}", $request->only([
            'confirm_username',
        ]));

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil dihapus permanen.');
    }
}
