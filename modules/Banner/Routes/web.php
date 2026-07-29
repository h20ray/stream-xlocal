<?php

use Illuminate\Support\Facades\Route;
use Modules\Banner\Http\Controllers\Admin\BannerController;
use Modules\Banner\Http\Controllers\Admin\BannerSettingsController;

Route::middleware(['web', 'auth', 'verified', 'staff'])
    ->prefix('admin/banner')
    ->name('admin.banner.')
    ->group(function () {
        // Banners CRUD
        Route::get('banners', [BannerController::class, 'index'])->name('banners.index');
        Route::post('banners', [BannerController::class, 'store'])->name('banners.store');
        Route::put('banners/{id}', [BannerController::class, 'update'])->name('banners.update');
        Route::post('banners/{id}/toggle', [BannerController::class, 'toggleActive'])->name('banners.toggle');
        Route::delete('banners/{id}', [BannerController::class, 'destroy'])->name('banners.destroy');
        Route::post('banners/reorder', [BannerController::class, 'reorder'])->name('banners.reorder');

        // Settings
        Route::get('settings', [BannerSettingsController::class, 'settings'])->name('settings.edit');
        Route::post('settings', [BannerSettingsController::class, 'updateSettings'])->name('settings.update');

        // Analytics
        Route::get('analytics', [BannerSettingsController::class, 'analytics'])->name('analytics');
    });
