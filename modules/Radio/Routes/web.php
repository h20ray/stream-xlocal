<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Admin\RadioController;

Route::middleware(['web', 'auth', 'verified', 'staff'])
    ->prefix('admin/radio')
    ->name('admin.radio.')
    ->group(function () {
        // Stations CRUD
        Route::get('stations', [RadioController::class, 'index'])->name('stations.index');
        Route::get('stations/create', [RadioController::class, 'create'])->name('stations.create');
        Route::get('stations/export', [RadioController::class, 'export'])->name('stations.export');
        Route::post('stations/import', [RadioController::class, 'import'])->name('stations.import');
        Route::get('stations/{id}/edit', [RadioController::class, 'edit'])->name('stations.edit');
        Route::post('stations', [RadioController::class, 'store'])->name('stations.store');
        Route::put('stations/{id}', [RadioController::class, 'update'])->name('stations.update');
        Route::delete('stations/{id}', [RadioController::class, 'destroy'])->name('stations.destroy');
        Route::post('stations/{id}/duplicate', [RadioController::class, 'duplicate'])->name('stations.duplicate');

        // Categories CRUD
        Route::get('categories', [RadioController::class, 'indexCategories'])->name('categories.index');
        Route::post('categories', [RadioController::class, 'storeCategory'])->name('categories.store');
        Route::put('categories/{id}', [RadioController::class, 'updateCategory'])->name('categories.update');
        Route::delete('categories/{id}', [RadioController::class, 'destroyCategory'])->name('categories.destroy');

        // Discovery & Validation
        Route::post('discover', [RadioController::class, 'discover'])->name('discover');
        Route::get('discover/{token}', [RadioController::class, 'checkDiscoveryStatus'])->name('discover.status');
        Route::post('validate', [RadioController::class, 'validateStation'])->name('validate');
        Route::get('validate/{token}', [RadioController::class, 'checkValidationStatus'])->name('validate.status');

        // Manual triggers
        Route::post('{id}/refresh', [RadioController::class, 'refreshMetadata'])->name('refresh');
        Route::post('{id}/health', [RadioController::class, 'triggerHealthCheck'])->name('health');

        // Song Request lists inside Admin
        Route::get('stations/{id}/requests', [RadioController::class, 'requestableSongs'])->name('stations.requests');
        Route::post('stations/{id}/requests', [RadioController::class, 'submitRequest'])->name('stations.submit-request');
        Route::get('stations/{id}/history', [RadioController::class, 'songHistory'])->name('stations.history');

        // Monitoring
        Route::get('monitoring', [RadioController::class, 'monitoring'])->name('monitoring');
        Route::post('monitoring/sync', [RadioController::class, 'syncMonitoring'])->name('monitoring.sync');
        Route::get('monitoring/metadata', [RadioController::class, 'batchMetadata'])->name('monitoring.metadata');
        Route::get('stations/{id}/health-logs', [RadioController::class, 'healthLogs'])->name('stations.health-logs');

        // Module Settings
        Route::get('settings', [RadioController::class, 'settings'])->name('settings.edit');
        Route::post('settings', [RadioController::class, 'updateSettings'])->name('settings.update');

        // New Phase 2 Routes
        Route::get('analytics', [RadioController::class, 'analytics'])->name('analytics');
        Route::get('integrations', [RadioController::class, 'integrations'])->name('integrations');
        // Let's use name 'plugins' for the plugins index
        Route::get('plugins', [RadioController::class, 'plugins'])->name('plugins');
        Route::post('plugins/toggle', [RadioController::class, 'togglePlugin'])->name('plugins.toggle');
        Route::get('plugins/lyrics', [RadioController::class, 'lyricsManager'])->name('plugins.lyrics');
        Route::post('plugins/lyrics/check-duplicates', [RadioController::class, 'checkLyricDuplicates'])->name('plugins.lyrics.check_duplicates');
        Route::post('plugins/lyrics/upload', [RadioController::class, 'uploadLyricFile'])->name('plugins.lyrics.upload');
        Route::delete('plugins/lyrics/{filename}', [RadioController::class, 'deleteLyricFile'])->name('plugins.lyrics.delete');
        Route::get('imports', [RadioController::class, 'imports'])->name('imports');
    });
