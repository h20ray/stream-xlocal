<?php

use Illuminate\Support\Facades\Route;
use Modules\Reward\Http\Controllers\Admin\XLocalRewardLedgerController;
use Modules\Reward\Http\Controllers\Admin\XLocalRewardLevelsController;
use Modules\Reward\Http\Controllers\Admin\XLocalRewardSessionsController;
use Modules\Reward\Http\Controllers\Admin\XLocalRewardSettingsController;
use Modules\Reward\Http\Controllers\XLocalRewardDashboardController;

// Front-end Listener Page
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/rewards', [XLocalRewardDashboardController::class, 'index'])->name('rewards.index');
});

// Admin CMS Control Panel Routes
Route::middleware(['web', 'auth', 'can:reward.manage'])
    ->prefix('admin/reward')
    ->name('admin.reward.')
    ->group(function () {
        Route::get('/settings', [XLocalRewardSettingsController::class, 'edit'])->name('settings.edit');
        Route::post('/settings', [XLocalRewardSettingsController::class, 'update'])->name('settings.update');

        Route::get('/levels', [XLocalRewardLevelsController::class, 'index'])->name('levels.index');
        Route::post('/levels', [XLocalRewardLevelsController::class, 'update'])->name('levels.update');

        Route::get('/ledger', [XLocalRewardLedgerController::class, 'index'])->name('ledger.index');
        Route::post('/ledger/adjust', [XLocalRewardLedgerController::class, 'adjust'])->name('ledger.adjust');

        Route::get('/sessions', [XLocalRewardSessionsController::class, 'index'])->name('sessions.index');
    });
