<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BattleController;
use App\Http\Controllers\Api\CardApiController;
use App\Http\Controllers\Api\PlayerApiController;
use App\Http\Controllers\Api\StoryProgressController;
use Illuminate\Support\Facades\Route;

// 1. Healthcheck REST API MediClash
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'REST API MediClash berjalan!',
    ], 200);
});

// 2. Master Data Game & Leaderboard (Publik Read untuk Unity)
Route::get('/cards', [CardApiController::class, 'index'])->name('api.cards.index');
Route::get('/cards/{card}', [CardApiController::class, 'show'])->name('api.cards.show');
Route::get('/players', [PlayerApiController::class, 'index'])->name('api.players.index');
Route::get('/players/{player}', [PlayerApiController::class, 'show'])->name('api.players.show');
Route::get('/leaderboard', [PlayerApiController::class, 'index'])->name('api.leaderboard');

// 3. Autentikasi Player (Laravel Sanctum)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('api.auth.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::put('/me', [AuthController::class, 'updateMe'])->name('api.auth.update');
        Route::delete('/me', [AuthController::class, 'deleteMe'])->name('api.auth.delete');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    });
});

// 4. Endpoint Game Unity (CRUD Kartu, Battle Log, Checkpoint, DC/Reconnect, & Story Autosave)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/cards', [CardApiController::class, 'store'])->name('api.cards.store');
    Route::put('/cards/{card}', [CardApiController::class, 'update'])->name('api.cards.update');
    Route::delete('/cards/{card}', [CardApiController::class, 'destroy'])->name('api.cards.destroy');

    Route::get('/battles', [BattleController::class, 'index'])->name('api.battles.index');
    Route::get('/battles/active', [BattleController::class, 'active'])->name('api.battles.active');
    Route::post('/battles', [BattleController::class, 'store'])->name('api.battles.store');
    Route::get('/battles/{battle}', [BattleController::class, 'show'])->name('api.battles.show');
    Route::delete('/battles/{battle}', [BattleController::class, 'destroy'])->name('api.battles.destroy');
    Route::post('/battles/{battle}/hits', [BattleController::class, 'recordHit'])->name('api.battles.hits');
    Route::post('/battles/{battle}/checkpoint', [BattleController::class, 'saveCheckpoint'])->name('api.battles.checkpoint');
    Route::post('/battles/{battle}/disconnect', [BattleController::class, 'disconnect'])->name('api.battles.disconnect');
    Route::post('/battles/{battle}/reconnect', [BattleController::class, 'reconnect'])->name('api.battles.reconnect');
    Route::post('/battles/{battle}/finish', [BattleController::class, 'finish'])->name('api.battles.finish');

    Route::get('/story/progress', [StoryProgressController::class, 'show'])->name('api.story.progress.show');
    Route::put('/story/progress', [StoryProgressController::class, 'upsert'])->name('api.story.progress.update');
    Route::post('/story/autosave', [StoryProgressController::class, 'upsert'])->name('api.story.autosave');
    Route::post('/story/reset', [StoryProgressController::class, 'reset'])->name('api.story.reset');
});
