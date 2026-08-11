<?php

use Illuminate\Support\Facades\Route;
use Modules\Reward\Http\Controllers\XLocalListeningSessionController;
use Modules\Reward\Http\Controllers\XLocalRewardDashboardController;

Route::middleware('auth')->group(function () {
    Route::post('/listening/sessions', [XLocalListeningSessionController::class, 'start'])->name('api.listening.sessions.start');
    Route::post('/listening/sessions/{id}/heartbeat', [XLocalListeningSessionController::class, 'heartbeat'])->name('api.listening.sessions.heartbeat');
    Route::post('/listening/sessions/{id}/pause', [XLocalListeningSessionController::class, 'pause'])->name('api.listening.sessions.pause');
    Route::post('/listening/sessions/{id}/stop', [XLocalListeningSessionController::class, 'stop'])->name('api.listening.sessions.stop');

    Route::get('/me/rewards', [XLocalRewardDashboardController::class, 'me'])->name('api.me.rewards');
    Route::get('/me/reward-history', [XLocalRewardDashboardController::class, 'history'])->name('api.me.reward-history');
});
