<?php

use App\Http\Controllers\Api\BattleReportController;
use App\Http\Controllers\Api\PlayerAuthController;
use App\Http\Controllers\Api\StoryProgressController;
use App\Http\Middleware\PlayerApiAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/register', [PlayerAuthController::class, 'register'])
        ->middleware('throttle:player-register')
        ->name('register');

    Route::post('/login', [PlayerAuthController::class, 'login'])
        ->middleware('throttle:player-login')
        ->name('login');

    Route::middleware(['auth:sanctum', PlayerApiAccess::class, 'throttle:60,1'])
        ->group(function () {
            Route::get('/me', [PlayerAuthController::class, 'me'])->name('me');
            Route::get('/story/progress', [StoryProgressController::class, 'show'])->name('story.show');
            Route::put('/story/progress', [StoryProgressController::class, 'save'])->name('story.save');
            Route::post('/story/autosave', [StoryProgressController::class, 'save'])->name('story.autosave');
            Route::delete('/story/progress', [StoryProgressController::class, 'destroy'])->name('story.destroy');
            Route::post('/battles', [BattleReportController::class, 'start'])->name('battles.start');
            Route::get('/battles/active', [BattleReportController::class, 'active'])->name('battles.active');
            Route::post('/battles/{battle}/disconnect', [BattleReportController::class, 'disconnect'])->where('battle', '[0-9]{1,18}')->name('battles.disconnect');
            Route::post('/battles/{battle}/reconnect', [BattleReportController::class, 'reconnect'])->where('battle', '[0-9]{1,18}')->name('battles.reconnect');
            Route::post('/battles/{battle}/hits', [BattleReportController::class, 'hit'])->where('battle', '[0-9]{1,18}')->name('battles.hit');
            Route::post('/battles/{battle}/finish', [BattleReportController::class, 'finish'])->where('battle', '[0-9]{1,18}')->name('battles.finish');
            Route::post('/logout', [PlayerAuthController::class, 'logout'])->name('logout');
        });
});

// Compatibility routes for the current Unity client (BaseUrl ends in /api).
// The named authentication limiters are shared with v1, not duplicated.
Route::prefix('auth')->name('api.unity.auth.')->group(function () {
    Route::post('/register', [PlayerAuthController::class, 'registerForUnity'])
        ->middleware('throttle:player-register')->name('register');
    Route::post('/login', [PlayerAuthController::class, 'login'])
        ->middleware('throttle:player-login')->name('login');
});

Route::middleware(['auth:sanctum', PlayerApiAccess::class, 'throttle:60,1'])
    ->name('api.unity.')->group(function () {
        Route::get('/auth/me', [PlayerAuthController::class, 'me'])->name('me');
        Route::post('/auth/logout', [PlayerAuthController::class, 'logout'])->name('logout');
        Route::get('/story/progress', [StoryProgressController::class, 'show'])->name('story.show');
        Route::post('/story/autosave', [StoryProgressController::class, 'save'])->name('story.autosave');
        Route::delete('/story/progress', [StoryProgressController::class, 'destroy'])->name('story.destroy');
        Route::post('/battles', [BattleReportController::class, 'start'])->name('battles.start');
        Route::get('/battles/active', [BattleReportController::class, 'active'])->name('battles.active');
        Route::post('/battles/{battle}/disconnect', [BattleReportController::class, 'disconnect'])->where('battle', '[0-9]{1,18}')->name('battles.disconnect');
        Route::post('/battles/{battle}/reconnect', [BattleReportController::class, 'reconnect'])->where('battle', '[0-9]{1,18}')->name('battles.reconnect');
        Route::post('/battles/{battle}/hits', [BattleReportController::class, 'hit'])->where('battle', '[0-9]{1,18}')->name('battles.hit');
        Route::post('/battles/{battle}/finish', [BattleReportController::class, 'finish'])->where('battle', '[0-9]{1,18}')->name('battles.finish');
    });
