<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminPanelController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.home');
});

Route::get('/world', function () {
    return view('pages.world');
});

Route::get('/foundation', function () {
    return view('pages.foundation');
});

Route::get('/preview/parchment', function () {
    return view('preview.parchment');
});

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/unlock', [AdminAuthController::class, 'unlock'])
    ->middleware('throttle:10,1')
    ->name('admin.unlock');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware('reactoria.admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [AdminPanelController::class, 'index'])->name('dashboard');
        Route::post('/seed-defaults', [AdminPanelController::class, 'seedDefaults'])->name('seed');
        Route::patch('/golems/{golem}', [AdminPanelController::class, 'updateGolem'])->name('golems.update');
        Route::patch('/weapons/{weapon}', [AdminPanelController::class, 'updateWeapon'])->name('weapons.update');
        Route::patch('/player-stats', [AdminPanelController::class, 'updatePlayerStats'])->name('player-stats.update');
        Route::patch('/stages/{stage}', [AdminPanelController::class, 'updateStage'])->name('stages.update');
        Route::patch('/players/{player}/status', [AdminPanelController::class, 'updatePlayerStatus'])->name('players.status');
        Route::post('/players/{player}/reset-progress', [AdminPanelController::class, 'resetPlayerProgress'])->name('players.reset');
        Route::post('/publish', [AdminPanelController::class, 'publishConfig'])->name('publish');
        Route::patch('/settings', [AdminPanelController::class, 'updateAppSettings'])->name('settings.update');
        Route::patch('/access-code', [AdminPanelController::class, 'updateAccessCode'])->name('access-code.update');
    });
