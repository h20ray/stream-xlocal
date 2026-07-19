<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Partner\PartnerDashboardController;

Route::middleware(['web', 'auth', 'verified', 'radio-manager'])
    ->prefix('partner')
    ->name('partner.')
    ->group(function () {
        Route::get('/', [PartnerDashboardController::class, 'overview'])->name('overview');
        Route::get('branding', [PartnerDashboardController::class, 'branding'])->name('branding');
        Route::post('branding', [PartnerDashboardController::class, 'updateBranding'])->name('branding.update');
        Route::get('seo', [PartnerDashboardController::class, 'seo'])->name('seo');
        Route::post('seo', [PartnerDashboardController::class, 'updateSeo'])->name('seo.update');
        Route::get('analytics', [PartnerDashboardController::class, 'analytics'])->name('analytics');
        Route::get('media', [PartnerDashboardController::class, 'media'])->name('media');
        Route::get('team', [PartnerDashboardController::class, 'team'])->name('team');
    });
