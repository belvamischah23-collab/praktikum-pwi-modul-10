<?php

namespace App\Http\Middleware;

use App\Models\GameAdmin;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AdminApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin_sanctum');

        if (! $admin instanceof GameAdmin
            || ! ($admin->currentAccessToken() instanceof PersonalAccessToken)
            || ! $admin->tokenCan('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Token admin tidak valid.',
                'data' => null,
            ], 401);
        }

        return $next($request);
    }
}
