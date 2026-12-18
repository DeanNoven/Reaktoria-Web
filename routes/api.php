<?php

use App\Http\Controllers\Api\V1\BootstrapController;
use App\Http\Controllers\Api\V1\LeaderboardController;
use App\Http\Controllers\Api\V1\PlayerApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/bootstrap', BootstrapController::class);

    Route::post('/players', [PlayerApiController::class, 'store']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/players/{player}', [PlayerApiController::class, 'show']);
        Route::patch('/players/{player}', [PlayerApiController::class, 'update']);
        Route::put('/players/{player}/progress', [PlayerApiController::class, 'syncProgress']);
        Route::post('/players/{player}/battle-runs', [PlayerApiController::class, 'storeBattleRun']);
        Route::delete('/players/{player}/progress', [PlayerApiController::class, 'resetProgress']);
        Route::delete('/players/{player}', [PlayerApiController::class, 'destroy']);
    });

    Route::get('/leaderboards/{stageId}', LeaderboardController::class);
});
