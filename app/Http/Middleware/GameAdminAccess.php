<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class GameAdminAccess
{
    public function handle(
        Request $request,
        Closure $next,
        string $mode = 'auth'
    ): Response {

        // Website hanya untuk pengembangan lokal
        // sampai siap dipublikasikan.
        abort_unless(
            app()->environment('local') &&
            in_array(
                $request->ip(),
                ['127.0.0.1', '::1'],
                true
            ),
            404
        );

        $loggedIn = Auth::guard('game_admin')->check();

        // Halaman login untuk admin yang belum masuk.
        if ($mode === 'guest') {

            if ($loggedIn) {
                return redirect()->route(
                    'game.dashboard.index'
                );
            }

            return $next($request);
        }

        // Halaman management wajib login.
        if (! $loggedIn) {
            return redirect()->route('game.admin.login');
        }

        return $next($request);
    }
}
