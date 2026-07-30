<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Admin\RadioController;
use Modules\Radio\Http\Controllers\Admin\RadioSettingsController;
use Modules\Radio\Http\Controllers\Admin\StationCategoryController;
use Modules\Radio\Http\Controllers\Admin\StationDiscoveryController;
use Modules\Radio\Http\Controllers\Admin\StationImportExportController;
use Modules\Radio\Http\Controllers\Admin\StationLyricsController;
use Modules\Radio\Http\Controllers\Admin\StationMonitoringController;

Route::middleware(['web', 'auth', 'verified', 'staff'])
    ->prefix('admin/radio')
    ->name('admin.radio.')
    ->group(function () {
        // Stations CRUD
        Route::get('stations', [RadioController::class, 'index'])->name('stations.index');
        Route::get('stations/create', [RadioController::class, 'create'])->name('stations.create');
        Route::get('stations/export', [StationImportExportController::class, 'export'])->name('stations.export');
        Route::post('stations/import', [StationImportExportController::class, 'import'])->name('stations.import');
        Route::get('stations/{id}/edit', [RadioController::class, 'edit'])->name('stations.edit');
        Route::post('stations', [RadioController::class, 'store'])->name('stations.store');
        Route::put('stations/{id}', [RadioController::class, 'update'])->name('stations.update');
        Route::put('stations/{id}/quick', [RadioController::class, 'quickUpdate'])->name('stations.quick-update');
        Route::delete('stations/{id}', [RadioController::class, 'destroy'])->name('stations.destroy');
        Route::post('stations/{id}/duplicate', [RadioController::class, 'duplicate'])->name('stations.duplicate');

        // Categories CRUD
        Route::get('categories', [StationCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [StationCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{id}', [StationCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{id}', [StationCategoryController::class, 'destroy'])->name('categories.destroy');

        // Discovery & Validation
        Route::post('discover', [StationDiscoveryController::class, 'discover'])->name('discover');
        Route::get('discover/{token}', [StationDiscoveryController::class, 'checkDiscoveryStatus'])->name('discover.status');
        Route::post('validate', [StationDiscoveryController::class, 'validateStation'])->name('validate');
        Route::get('validate/{token}', [StationDiscoveryController::class, 'checkValidationStatus'])->name('validate.status');

        // Manual triggers
        Route::post('{id}/refresh', [StationMonitoringController::class, 'refreshMetadata'])->name('refresh');
        Route::post('{id}/health', [StationMonitoringController::class, 'triggerHealthCheck'])->name('health');

        // Song Request lists inside Admin
        Route::get('stations/{id}/requests', [RadioController::class, 'requestableSongs'])->name('stations.requests');
        Route::post('stations/{id}/requests', [RadioController::class, 'submitRequest'])->name('stations.submit-request');
        Route::get('stations/{id}/history', [RadioController::class, 'songHistory'])->name('stations.history');

        // Monitoring
        Route::get('monitoring', [StationMonitoringController::class, 'monitoring'])->name('monitoring');
        Route::post('monitoring/sync', [StationMonitoringController::class, 'syncMonitoring'])->name('monitoring.sync');
        Route::get('monitoring/metadata', [StationMonitoringController::class, 'batchMetadata'])->name('monitoring.metadata');
        Route::get('stations/{id}/health-logs', [StationMonitoringController::class, 'healthLogs'])->name('stations.health-logs');

        // Module Settings
        Route::get('settings', [RadioSettingsController::class, 'settings'])->name('settings.edit');
        Route::post('settings', [RadioSettingsController::class, 'updateSettings'])->name('settings.update');

        // Phase 2 Routes
        Route::get('analytics', [RadioSettingsController::class, 'analytics'])->name('analytics');
        Route::get('integrations', [RadioSettingsController::class, 'integrations'])->name('integrations');
        Route::post('integrations', [RadioSettingsController::class, 'updateIntegrations'])->name('integrations.update');
        Route::get('plugins', [RadioSettingsController::class, 'plugins'])->name('plugins');
        Route::post('plugins/toggle', [RadioSettingsController::class, 'togglePlugin'])->name('plugins.toggle');
        Route::get('plugins/lyrics', [StationLyricsController::class, 'lyricsManager'])->name('plugins.lyrics');
        Route::get('plugins/lyrics/content/{filename}', [StationLyricsController::class, 'getLyricContent'])->name('plugins.lyrics.content');
        Route::post('plugins/lyrics/scan', [StationLyricsController::class, 'scanLyrics'])->name('plugins.lyrics.scan');
        Route::post('plugins/lyrics/check-duplicates', [StationLyricsController::class, 'checkLyricDuplicates'])->name('plugins.lyrics.check_duplicates');
        Route::post('plugins/lyrics/upload', [StationLyricsController::class, 'uploadLyricFile'])->name('plugins.lyrics.upload');
        Route::delete('plugins/lyrics/{filename}', [StationLyricsController::class, 'deleteLyricFile'])->name('plugins.lyrics.delete');
        Route::get('imports', [StationImportExportController::class, 'imports'])->name('imports');
    });
