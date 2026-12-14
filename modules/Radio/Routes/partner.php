<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Partner\PartnerDashboardController;

Route::middleware(['web', 'auth', 'verified', 'radio-manager'])
    ->prefix('partner')
    ->name('partner.')
    ->group(function () {
        Route::get('/', [PartnerDashboardController::class, 'overview'])->name('overview');
        Route::post('switch-station', [PartnerDashboardController::class, 'switchStation'])->name('switch-station');
        Route::get('branding', [PartnerDashboardController::class, 'branding'])->name('branding');
        Route::post('branding', [PartnerDashboardController::class, 'updateBranding'])->name('branding.update');
        Route::get('profile', [PartnerDashboardController::class, 'profile'])->name('profile');
        Route::post('profile', [PartnerDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::get('seo', [PartnerDashboardController::class, 'seo'])->name('seo');
        Route::post('seo', [PartnerDashboardController::class, 'updateSeo'])->name('seo.update');
        Route::get('analytics', [PartnerDashboardController::class, 'analytics'])->name('analytics');
        Route::get('history', [PartnerDashboardController::class, 'history'])->name('history');
        Route::post('refresh', [PartnerDashboardController::class, 'refreshMetadata'])->name('refresh');
        Route::get('media', [PartnerDashboardController::class, 'media'])->name('media');
        Route::post('media', [PartnerDashboardController::class, 'uploadGalleryImage'])->name('media.upload');
        Route::delete('media/{galleryImage}', [PartnerDashboardController::class, 'deleteGalleryImage'])->name('media.delete');
        Route::get('team', [PartnerDashboardController::class, 'team'])->name('team');
        Route::post('team/invite', [PartnerDashboardController::class, 'inviteTeamMember'])->name('team.invite');
        Route::delete('team/{manager}', [PartnerDashboardController::class, 'removeTeamMember'])->name('team.remove');
    });
