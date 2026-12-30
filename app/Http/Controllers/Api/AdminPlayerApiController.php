<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Player;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPlayerApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $at = now();

        $input = $request->query('q', '');
        $search = is_string($input) ? mb_substr(trim($input), 0, 20) : '';

        $filter = $request->query('status', 'all');
        if (! in_array($filter, ['all', 'active', 'temporary', 'permanent'], true)) {
            $filter = 'all';
        }

        $stats = [
            'total' => Player::query()->count(),
            'active' => Player::query()->effectiveStatus('active', $at)->count(),
            'temporary' => Player::query()->effectiveStatus('temporary', $at)->count(),
            'permanent' => Player::query()->effectiveStatus('permanent', $at)->count(),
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
            $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $query->whereRaw("username LIKE ? ESCAPE '!'", ['%'.$literal.'%']);
        }

        $paginator = $query
            ->effectiveStatus($filter, $at)
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar pemain berhasil diambil.',
            'data' => [
                'stats' => $stats,
                'search' => $search,
                'filter' => $filter,
                'at' => $at->toIso8601String(),
                'players' => [
                    'data' => array_map(fn (Player $p) => $this->serializePlayer($p), $paginator->items()),
                    'total' => $paginator->total(),
                    'per_page' => $paginator->perPage(),
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
        ], 200);
    }

    public function show(Player $player): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail pemain berhasil diambil.',
            'data' => $this->serializePlayer($player),
        ], 200);
    }

    public function store(Request $request): JsonResponse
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
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Password tidak valid atau melebihi 72 byte.');
                    }
                },
            ],
        ]);

        try {
            $player = DB::transaction(function () use ($request, $data) {
                $player = Player::create([
                    'username' => $data['username'],
                    'password' => Hash::make($data['password']),
                    'status' => 'active',
                ]);

                $this->recordActivity($request, $player, 'create');

                return $player;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'username' => 'Username sudah digunakan.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Akun pemain berhasil dibuat.',
            'data' => $this->serializePlayer($player),
        ], 201);
    }

    public function update(Request $request, Player $player): JsonResponse
    {
        $data = $request->validate([
            'username' => $this->usernameRules($player),
        ]);

        try {
            $updated = DB::transaction(function () use ($request, $player, $data) {
                $player = $this->lockPlayer($player);
                $previous = $player->username;

                $player->update(['username' => $data['username']]);

                if ($previous !== $player->username) {
                    $this->recordActivity($request, $player, 'update', $previous.' → '.$player->username);
                }

                return $player;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'username' => 'Username sudah digunakan.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Username pemain berhasil diperbarui.',
            'data' => $this->serializePlayer($updated),
        ], 200);
    }

    public function ban(Request $request, Player $player): JsonResponse
    {
        $data = $request->validate([
            'ban_type' => ['required', Rule::in(['temporary', 'permanent'])],
            'ban_reason' => ['required', 'string', 'max:500'],
        ]);

        $at = now();
        $until = null;

        if ($data['ban_type'] === 'temporary') {
            $duration = $request->validate([
                'duration_mode' => ['required', Rule::in(['preset', 'custom', 'datetime'])],
                'preset_days' => ['exclude_unless:duration_mode,preset', 'required', Rule::in([1, 3, 7, 30])],
                'custom_days' => ['exclude_unless:duration_mode,custom', 'required', 'integer', 'min:1', 'max:3650'],
                'ends_at' => ['exclude_unless:duration_mode,datetime', 'required', 'date_format:Y-m-d\TH:i'],
            ]);

            $until = match ($duration['duration_mode']) {
                'preset' => $at->copy()->addDays((int) $duration['preset_days']),
                'custom' => $at->copy()->addDays((int) $duration['custom_days']),
                'datetime' => CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $duration['ends_at'], 'Asia/Jakarta')
                    ->setTimezone(config('app.timezone')),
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

        $banned = DB::transaction(function () use ($request, $player, $at, $until, $data) {
            $player = $this->lockPlayer($player);

            $player->update([
                'status' => 'banned',
                'banned_at' => $at,
                'banned_until' => $until,
                'ban_reason' => $data['ban_reason'],
            ]);

            $player->tokens()->delete();

            $details = 'Alasan: '.$data['ban_reason'];
            if ($until !== null) {
                $details .= "\nBerakhir: ".$until->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB';
            }

            $this->recordActivity(
                $request,
                $player,
                $data['ban_type'] === 'temporary' ? 'temporary_ban' : 'permanent_ban',
                $details
            );

            return $player;
        });

        return response()->json([
            'success' => true,
            'message' => 'Akun pemain berhasil diblokir.',
            'data' => $this->serializePlayer($banned),
        ], 200);
    }

    public function unban(Request $request, Player $player): JsonResponse
    {
        $unbanned = DB::transaction(function () use ($request, $player) {
            $player = $this->lockPlayer($player);

            $player->update([
                'status' => 'active',
                'banned_at' => null,
                'banned_until' => null,
                'ban_reason' => null,
            ]);

            $this->recordActivity($request, $player, 'unban');

            return $player;
        });

        return response()->json([
            'success' => true,
            'message' => 'Akun pemain berhasil diaktifkan kembali.',
            'data' => $this->serializePlayer($unbanned),
        ], 200);
    }

    public function destroy(Request $request, Player $player): JsonResponse
    {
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

            if ($request->input('confirm_username') !== $player->username) {
                throw ValidationException::withMessages([
                    'confirm_username' => 'Username konfirmasi tidak cocok.',
                ]);
            }

            $this->recordActivity($request, $player, 'delete');
            $player->tokens()->delete();
            $player->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Akun pemain berhasil dihapus permanen.',
            'data' => null,
        ], 200);
    }

    private function lockPlayer(Player $player): Player
    {
        return Player::query()->lockForUpdate()->findOrFail($player->getKey());
    }

    private function recordActivity(Request $request, Player $player, string $action, ?string $details = null): void
    {
        $admin = $request->user('admin_sanctum');

        AdminActivity::create([
            'admin_id' => $admin->id,
            'admin_username' => $admin->username,
            'player_id' => $player->id,
            'player_username' => $player->username,
            'action' => $action,
            'details' => $details,
        ]);
    }

    private function serializePlayer(Player $player): array
    {
        return [
            'id' => $player->id,
            'username' => $player->username,
            'status' => $player->status,
            'effective_status' => $player->effectiveStatus(),
            'last_login_at' => $player->last_login_at?->toIso8601String(),
            'banned_at' => $player->banned_at?->toIso8601String(),
            'banned_until' => $player->banned_until?->toIso8601String(),
            'ban_reason' => $player->ban_reason,
            'created_at' => $player->created_at?->toIso8601String(),
            'updated_at' => $player->updated_at?->toIso8601String(),
        ];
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
