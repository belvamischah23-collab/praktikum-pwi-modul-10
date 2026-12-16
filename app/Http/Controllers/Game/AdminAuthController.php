<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    // Menampilkan halaman login.
    public function showLogin()
    {
        return view('game.auth.login');
    }

    // Memproses login admin.
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => [
                'required',
                'string',
                'max:30',
            ],

            'password' => [
                'required',
                'string',
                'max:72',
            ],
        ]);

        $credentials['username'] = strtolower(
            trim($credentials['username'])
        );

        if (
            strlen($credentials['password']) <= 72 &&
            Auth::guard('game_admin')->attempt($credentials)
        ) {
            $request->session()->regenerate();

            return redirect()->route('game.dashboard.index');
        }

        return back()
            ->withErrors([
                'username' => 'Username atau password salah.',
            ])
            ->withInput($request->only('username'));
    }

    // Memproses logout admin.
    public function logout(Request $request)
    {
        Auth::guard('game_admin')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()
            ->route('game.admin.login')
            ->with('success', 'Anda berhasil logout.');
    }
}
