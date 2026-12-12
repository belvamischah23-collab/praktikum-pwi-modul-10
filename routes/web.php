<?php

use App\Http\Controllers\Game\AdminAuthController;
use App\Http\Controllers\Game\GameBattleController;
use App\Http\Controllers\Game\GameCardController;
use App\Http\Controllers\Game\GameDashboardController;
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

            Route::get('/dashboard', [
                GameDashboardController::class,
                'index',
            ])->name('game.dashboard');

            Route::post('/players', [
                PlayerManagementController::class,
                'store',
            ])->name('game.players.store');

            Route::get('/players/{player}', [
                PlayerManagementController::class,
                'show',
            ])->name('game.players.show');

            Route::put('/players/{player}', [
                PlayerManagementController::class,
                'update',
            ])->name('game.players.update');

            Route::post('/players/{player}/reset-story', [
                PlayerManagementController::class,
                'resetStory',
            ])->name('game.players.reset-story');

            Route::delete('/players/{player}', [
                PlayerManagementController::class,
                'destroy',
            ])->name('game.players.destroy');

            Route::get('/cards', [
                GameCardController::class,
                'index',
            ])->name('game.cards.index');

            Route::post('/cards', [
                GameCardController::class,
                'store',
            ])->name('game.cards.store');

            Route::put('/cards/{card}', [
                GameCardController::class,
                'update',
            ])->name('game.cards.update');

            Route::delete('/cards/{card}', [
                GameCardController::class,
                'destroy',
            ])->name('game.cards.destroy');

            Route::get('/battles', [
                GameBattleController::class,
                'index',
            ])->name('game.battles.index');

            Route::get('/battles/{battle}', [
                GameBattleController::class,
                'show',
            ])->name('game.battles.show');

            Route::delete('/battles/{battle}', [
                GameBattleController::class,
                'destroy',
            ])->name('game.battles.destroy');

            Route::post('/logout', [
                AdminAuthController::class,
                'logout',
            ])->name('game.admin.logout');

        });

});
