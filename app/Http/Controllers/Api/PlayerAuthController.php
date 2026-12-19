<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlayerAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => [...$this->usernameRules(), Rule::unique('players', 'username')],
            'password' => $this->passwordRules(true),
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            return DB::transaction(function () use ($data) {
                $player = Player::create([
                    'username' => $data['username'],
                    'password' => Hash::make($data['password']),
                    'status' => 'active',
                    'last_login_at' => now(),
                ]);

                return $this->issueToken($player, $data, 'Registrasi berhasil.', 201);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'username' => 'Username sudah digunakan.',
            ]);
        }
    }

    // The shipped Unity account panel sends a single password field.
    // Only this compatibility endpoint accepts that shape; v1 stays unchanged.
    public function registerForUnity(Request $request): JsonResponse
    {
        if (! $request->exists('password_confirmation') && is_string($request->input('password'))) {
            $request->merge(['password_confirmation' => $request->input('password')]);
        }

        return $this->register($request);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => $this->usernameRules(),
            'password' => $this->passwordRules(),
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        return DB::transaction(function () use ($data) {
            // Serialize login with admin ban/delete using the same player lock.
            $player = Player::query()
                ->where('username', $data['username'])
                ->lockForUpdate()
                ->first();

            if ($player === null) {
                // Spend a hash operation even when the username does not exist.
                Hash::make($data['password']);

                return $this->invalidCredentials();
            }

            if (! Hash::check($data['password'], $player->password)) {
                return $this->invalidCredentials();
            }

            if (! $player->isActive()) {
                return $this->reply(false, 'Akun pemain sedang diblokir atau tidak aktif.', [
                    'status' => $player->effectiveStatus(),
                    'banned_until' => $player->banned_until?->toIso8601String(),
                ], 403);
            }

            $player->last_login_at = now();

            if (Hash::needsRehash($player->password)) {
                $player->password = Hash::make($data['password']);
            }

            $player->save();

            return $this->issueToken($player, $data, 'Login berhasil.');
        });
    }

    public function me(Request $request): JsonResponse
    {
        return $this->reply(
            true,
            'Profil pemain berhasil diambil.',
            $this->profile($request->user('sanctum'))
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user('sanctum')->currentAccessToken()->delete();

        return $this->reply(true, 'Logout berhasil.');
    }

    private function issueToken(Player $player, array $data, string $message, int $status = 200): JsonResponse
    {
        $expiresAt = now()->addDays(7);

        $token = $player->createToken(
            $data['device_name'] ?? 'unity-client',
            ['player'],
            $expiresAt
        );

        return $this->reply(true, $message, [
            'player' => $this->profile($player),
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
        ], $status);
    }

    private function profile(Player $player): array
    {
        return [
            'id' => $player->id,
            'username' => $player->username,
            'display_name' => $player->username,
            'status' => $player->effectiveStatus(),
            'last_login_at' => $player->last_login_at?->toIso8601String(),
            'created_at' => $player->created_at?->toIso8601String(),
        ];
    }

    private function invalidCredentials(): JsonResponse
    {
        return $this->reply(false, 'Username atau password salah.', null, 401);
    }

    private function reply(bool $success, string $message, ?array $data = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => $success,
            'message' => $message,
            'data' => $data,
        ], $status)->header('Cache-Control', 'no-store, private');
    }

    private function usernameRules(): array
    {
        return [
            'bail',
            'required',
            'string',
            'min:3',
            'max:20',
            'regex:/\A[a-zA-Z0-9_]+\z/',
        ];
    }

    private function passwordRules(bool $register = false): array
    {
        $rules = ['bail', 'required', 'string'];

        if ($register) {
            $rules[] = 'min:8';
            $rules[] = 'confirmed';
        }

        $rules[] = function ($attribute, $value, $fail) {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Password tidak valid atau melebihi 72 byte.');
            }
        };

        return $rules;
    }
}
