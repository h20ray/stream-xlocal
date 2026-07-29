<?php

use Illuminate\Support\Facades\Route;
use Modules\Banner\Http\Controllers\Front\BannerController;

// Public banner API — cached, rate-limited
Route::middleware(['throttle:60,1'])
    ->prefix('api/v1')
    ->name('api.banner.')
    ->group(function () {
        Route::get('banners', [BannerController::class, 'index'])->name('index');
        Route::post('banners/{id}/click', [BannerController::class, 'click'])->name('click');
    });
