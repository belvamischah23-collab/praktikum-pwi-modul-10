<?php

use App\Http\Controllers\Game\AdminActivityController;
use App\Http\Controllers\Game\AdminAuthController;
use App\Http\Controllers\Game\BattleLogController;
use App\Http\Controllers\Game\CardLibraryController;
use App\Http\Controllers\Game\DashboardController;
use App\Http\Controllers\Game\PlayerDetailController;
use App\Http\Controllers\Game\PlayerManagementController;
use App\Http\Controllers\Game\StoryManagementController;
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
                DashboardController::class,
                'index',
            ])->name('game.dashboard.index');

            Route::get('/players', [
                PlayerManagementController::class,
                'index',
            ])->name('game.players.index');

            Route::get('/activity', [
                AdminActivityController::class,
                'index',
            ])->name('game.activity.index');

            Route::prefix('cards')
                ->name('game.cards.')
                ->group(function () {
                    Route::get('/', [CardLibraryController::class, 'index'])->name('index');
                    Route::get('/create', [CardLibraryController::class, 'create'])->name('create');
                    Route::post('/', [CardLibraryController::class, 'store'])->name('store');
                    Route::get('/{card}/edit', [CardLibraryController::class, 'edit'])->whereNumber('card')->name('edit');
                    Route::patch('/{card}', [CardLibraryController::class, 'update'])->whereNumber('card')->name('update');
                    Route::patch('/{card}/archive', [CardLibraryController::class, 'archive'])->whereNumber('card')->name('archive');
                });

            Route::get('/battles', [BattleLogController::class, 'index'])->name('game.battles.index');
            Route::get('/battles/{battle}', [BattleLogController::class, 'show'])->whereNumber('battle')->name('game.battles.show');

            Route::get('/story', [StoryManagementController::class, 'index'])->name('game.story.index');

            Route::post('/logout', [
                AdminAuthController::class,
                'logout',
            ])->name('game.admin.logout');

            Route::prefix('players')
                ->name('game.players.')
                ->group(function () {

                    Route::post('/', [
                        PlayerManagementController::class,
                        'store',
                    ])->name('store');

                    Route::get('/{player}', [
                        PlayerDetailController::class,
                        'show',
                    ])->whereNumber('player')->name('show');

                    Route::patch('/{player}', [
                        PlayerManagementController::class,
                        'update',
                    ])->whereNumber('player')->name('update');

                    Route::patch('/{player}/ban', [
                        PlayerManagementController::class,
                        'ban',
                    ])->whereNumber('player')->name('ban');

                    Route::patch('/{player}/unban', [
                        PlayerManagementController::class,
                        'unban',
                    ])->whereNumber('player')->name('unban');

                    Route::delete('/{player}', [
                        PlayerManagementController::class,
                        'destroy',
                    ])->whereNumber('player')->name('destroy');

                });

        });

});