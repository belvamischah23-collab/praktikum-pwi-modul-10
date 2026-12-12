<?php

use App\Http\Controllers\Game\AdminAuthController;
use App\Http\Controllers\Game\PlayerManagementController;
use App\Http\Middleware\GameAdminAccess;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/website');

Route::prefix('website')->group(function () {

    Route::middleware(GameAdminAccess::class.':guest')
        ->group(function () {

            Route::get('/login', [
                AdminAuthController::class,
                'showLogin',
            ])->name('game.admin.login');

            Route::post('/login', [
                AdminAuthController::class,
                'login',
            ])->middleware('throttle:5,1')
                ->name('game.admin.authenticate');

        });

    Route::middleware(GameAdminAccess::class)
        ->group(function () {

            Route::get('/', [
                PlayerManagementController::class,
                'index',
            ])->name('game.players.index');

            Route::post('/logout', [
                AdminAuthController::class,
                'logout',
            ])->name('game.admin.logout');

        });

});
