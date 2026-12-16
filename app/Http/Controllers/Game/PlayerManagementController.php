<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Player;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlayerManagementController extends Controller
{
    public function index(Request $request): View
    {
        $at = now();

        $input = $request->query('q', '');
        $search = is_string($input)
            ? mb_substr(trim($input), 0, 20)
            : '';

        $filter = $request->query('status', 'all');

        if (! in_array(
            $filter,
            ['all', 'active', 'temporary', 'permanent'],
            true
        )) {
            $filter = 'all';
        }

        $stats = [
            'total' => Player::query()->count(),

            'active' => Player::query()
                ->effectiveStatus('active', $at)->count(),

            'temporary' => Player::query()
                ->effectiveStatus('temporary', $at)->count(),

            'permanent' => Player::query()
                ->effectiveStatus('permanent', $at)->count(),
        ];

        $query = Player::query()->select([
            'id',
            'username',
            'status',
            'last_login_at',
            'banned_at',
            'banned_until',
            'ban_reason',
            'created_at',
            'updated_at',
        ]);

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
            ->effectiveStatus($filter, $at)
            ->orderByDesc('id')
            ->paginate(10)
            ->appends([
                'q' => $search,
                'status' => $filter,
            ]);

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
        $data = $request->validate([
            'username' => $this->usernameRules(),

            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'confirmed',
                function ($attribute, $value, $fail) {
                    if (
                        strlen($value) > 72 ||
                        str_contains($value, "\0")
                    ) {
                        $fail('Password tidak valid atau melebihi 72 byte.');
                    }
                },
            ],
        ]);

        try {
            DB::transaction(function () use ($data) {
                $player = Player::create([
                    'username' => $data['username'],
                    'password' => Hash::make($data['password']),
                    'status' => 'active',
                ]);

                $this->recordActivity($player, 'create');
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'username' => 'Username sudah digunakan.',
            ]);
        }

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil dibuat.');
    }

    public function update(
        Request $request,
        Player $player
    ): RedirectResponse {
        $data = $request->validate([
            'username' => $this->usernameRules($player),
        ]);

        try {
            DB::transaction(function () use ($player, $data) {
                $player = $this->lockPlayer($player);
                $previous = $player->username;

                $player->update(['username' => $data['username']]);

                if ($previous !== $player->username) {
                    $this->recordActivity(
                        $player,
                        'update',
                        $previous.' → '.$player->username
                    );
                }
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'username' => 'Username sudah digunakan.',
            ]);
        }

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Username pemain berhasil diperbarui.');
    }

    public function ban(
        Request $request,
        Player $player
    ): RedirectResponse {
        $data = $request->validate([
            'ban_type' => [
                'required',
                Rule::in(['temporary', 'permanent']),
            ],

            'ban_reason' => [
                'required',
                'string',
                'max:500',
            ],
        ]);

        $at = now();
        $until = null;

        if ($data['ban_type'] === 'temporary') {
            $duration = $request->validate([
                'duration_mode' => [
                    'required',
                    Rule::in(['preset', 'custom', 'datetime']),
                ],

                'preset_days' => [
                    'exclude_unless:duration_mode,preset',
                    'required',
                    Rule::in([1, 3, 7, 30]),
                ],

                'custom_days' => [
                    'exclude_unless:duration_mode,custom',
                    'required',
                    'integer',
                    'min:1',
                    'max:3650',
                ],

                'ends_at' => [
                    'exclude_unless:duration_mode,datetime',
                    'required',
                    'date_format:Y-m-d\TH:i',
                ],
            ]);

            $until = match ($duration['duration_mode']) {

                'preset' => $at->copy()->addDays(
                    (int) $duration['preset_days']
                ),

                'custom' => $at->copy()->addDays(
                    (int) $duration['custom_days']
                ),

                'datetime' => CarbonImmutable::createFromFormat(
                    '!Y-m-d\TH:i',
                    $duration['ends_at'],
                    'Asia/Jakarta'
                )->setTimezone(config('app.timezone')),
            };

            if ($until->lte($at)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'Waktu berakhir ban harus berada di masa depan.',
                ]);
            }

            if ($until->gt($at->copy()->addDays(3650))) {
                throw ValidationException::withMessages([
                    'ends_at' => 'Durasi ban sementara maksimal 3650 hari.',
                ]);
            }
        }

        DB::transaction(function () use ($player, $at, $until, $data) {
            $player = $this->lockPlayer($player);

            $player->update([
                'status' => 'banned',
                'banned_at' => $at,
                'banned_until' => $until,
                'ban_reason' => $data['ban_reason'],
            ]);

            // Revocation and audit logging share the same transaction.
            $player->tokens()->delete();

            $details = 'Alasan: '.$data['ban_reason'];

            if ($until !== null) {
                $details .= "\nBerakhir: ".$until->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB';
            }

            $this->recordActivity(
                $player,
                $data['ban_type'] === 'temporary' ? 'temporary_ban' : 'permanent_ban',
                $details
            );
        });

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil diblokir.');
    }

    public function unban(Player $player): RedirectResponse
    {
        DB::transaction(function () use ($player) {
            $player = $this->lockPlayer($player);

            $player->update([
                'status' => 'active',
                'banned_at' => null,
                'banned_until' => null,
                'ban_reason' => null,
            ]);

            $this->recordActivity($player, 'unban');
        });

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil diaktifkan kembali.');
    }

    public function destroy(
        Request $request,
        Player $player
    ): RedirectResponse {
        $request->validate([
            'confirm_username' => [
                'bail',
                'required',
                'string',
                function ($attribute, $value, $fail) use ($player) {
                    if ($value !== $player->username) {
                        $fail('Username konfirmasi tidak cocok.');
                    }
                },
            ],
        ]);

        DB::transaction(function () use ($request, $player) {
            $player = $this->lockPlayer($player);

            // Recheck against the current username under the row lock.
            if ($request->input('confirm_username') !== $player->username) {
                throw ValidationException::withMessages([
                    'confirm_username' => 'Username konfirmasi tidak cocok.',
                ]);
            }

            $this->recordActivity($player, 'delete');
            $player->tokens()->delete();
            $player->delete();
        });

        return redirect()
            ->route('game.players.index')
            ->with('success', 'Akun pemain berhasil dihapus permanen.');
    }

    private function lockPlayer(Player $player): Player
    {
        return Player::query()->lockForUpdate()->findOrFail($player->getKey());
    }

    private function recordActivity(Player $player, string $action, ?string $details = null): void
    {
        $admin = auth('game_admin')->user();

        AdminActivity::create([
            'admin_id' => $admin->id,
            'admin_username' => $admin->username,
            'player_id' => $player->id,
            'player_username' => $player->username,
            'action' => $action,
            'details' => $details,
        ]);
    }

    private function usernameRules(?Player $player = null): array
    {
        $unique = Rule::unique('players', 'username');

        if ($player !== null) {
            $unique->ignore($player);
        }

        return [
            'required',
            'string',
            'min:3',
            'max:20',
            'regex:/\A[a-zA-Z0-9_]+\z/',
            $unique,
        ];
    }
}
