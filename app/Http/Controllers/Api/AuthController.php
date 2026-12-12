<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     * Mendaftarkan player baru dan mengembalikan Sanctum Bearer token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'alpha_dash', 'unique:players,username'],
            'password' => ['required', 'string', 'min:6'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $player = Player::create([
            'username' => $validated['username'],
            'password' => $validated['password'],
            'status' => 'active',
            'last_login_at' => now(),
        ]);

        $token = $player->createToken($validated['device_name'] ?? 'game-client')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi player berhasil',
            'data' => [
                'player' => $player,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    /**
     * POST /api/auth/login
     * Login player dan mengembalikan Sanctum Bearer token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $player = Player::where('username', $validated['username'])->first();

        if (!$player || !Hash::check($validated['password'], $player->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Username atau password salah',
                'data' => null,
            ], 401);
        }

        if ($player->status === 'banned' || $player->banned_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Akun player sedang dibanned',
                'data' => null,
            ], 403);
        }

        $player->update([
            'last_login_at' => now(),
        ]);

        $token = $player->createToken($validated['device_name'] ?? 'game-client')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login player berhasil',
            'data' => [
                'player' => $player->fresh(),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 200);
    }

    /**
     * GET /api/auth/me
     * Mengambil profil player yang sedang login via token Sanctum.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data profil player berhasil diambil',
            'data' => $request->user(),
        ], 200);
    }

    /**
     * PUT /api/auth/me
     * Memperbarui username atau password player yang sedang login.
     */
    public function updateMe(Request $request): JsonResponse
    {
        /** @var Player $player */
        $player = $request->user();

        $validated = $request->validate([
            'username' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:20',
                'alpha_dash',
                Rule::unique('players', 'username')->ignore($player->id),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:6'],
        ]);

        if (!empty($validated)) {
            $player->update($validated);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil player berhasil diperbarui',
            'data' => $player->fresh(),
        ], 200);
    }

    /**
     * DELETE /api/auth/me
     * Menghapus akun player yang sedang login beserta seluruh token-nya.
     */
    public function deleteMe(Request $request): JsonResponse
    {
        /** @var Player $player */
        $player = $request->user();
        $player->tokens()->delete();
        $player->delete();

        return response()->json([
            'success' => true,
            'message' => 'Akun player berhasil dihapus',
            'data' => null,
        ], 200);
    }

    /**
     * POST /api/auth/logout
     * Mencabut token Sanctum yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil, token telah dicabut',
            'data' => null,
        ], 200);
    }
}
