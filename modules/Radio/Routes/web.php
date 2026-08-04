<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Admin\RadioController;
use Modules\Radio\Http\Controllers\Admin\RadioSettingsController;
use Modules\Radio\Http\Controllers\Admin\SanitizationRuleController;
use Modules\Radio\Http\Controllers\Admin\StationCategoryController;
use Modules\Radio\Http\Controllers\Admin\StationDiscoveryController;
use Modules\Radio\Http\Controllers\Admin\StationImportExportController;
use Modules\Radio\Http\Controllers\Admin\StationLyricsController;
use Modules\Radio\Http\Controllers\Admin\StationMonitoringController;
use Modules\Radio\Http\Controllers\Front\SongRequestController;

Route::middleware(['web'])->group(function () {
    // Admin routes
    Route::middleware(['auth', 'verified', 'radio-manager'])->prefix('admin/radio')->name('admin.radio.')->group(function () {
        // Station management (CRUD)
        Route::get('stations', [RadioController::class, 'index'])->name('stations.index');
        Route::get('stations/create', [RadioController::class, 'create'])->name('stations.create');
        Route::get('stations/export', [StationImportExportController::class, 'export'])->name('stations.export');
        Route::post('stations/import', [StationImportExportController::class, 'import'])->name('stations.import');
        Route::get('imports', [StationImportExportController::class, 'imports'])->name('imports');
        Route::get('stations/{id}/edit', [RadioController::class, 'edit'])->name('stations.edit');
        Route::post('stations', [RadioController::class, 'store'])->name('stations.store');
        Route::put('stations/{id}', [RadioController::class, 'update'])->name('stations.update');
        Route::put('stations/{id}/quick', [RadioController::class, 'quickUpdate'])->name('stations.quick-update');
        Route::delete('stations/{id}', [RadioController::class, 'destroy'])->name('stations.destroy');
        Route::post('stations/{id}/duplicate', [RadioController::class, 'duplicate'])->name('stations.duplicate');
        Route::get('stations/{id}/history', [RadioController::class, 'songHistory'])->name('stations.history');

        // Categories CRUD
        Route::get('categories', [StationCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [StationCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{id}', [StationCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{id}', [StationCategoryController::class, 'destroy'])->name('categories.destroy');

        // Discovery & Validation
        Route::post('discover', [StationDiscoveryController::class, 'discover'])->name('discover');
        Route::get('discover/{token}', [StationDiscoveryController::class, 'checkDiscoveryStatus'])->name('discover.status');
        Route::match(['get', 'post'], 'stations/discover/{token?}', function (?string $token = null) {
            if ($token !== null) {
                return app()->call(StationDiscoveryController::class.'@checkDiscoveryStatus', ['token' => $token]);
            }

            return app()->call(StationDiscoveryController::class.'@discover');
        });
        Route::post('validate', [StationDiscoveryController::class, 'validateStation'])->name('validate');
        Route::get('validate/{token}', [StationDiscoveryController::class, 'checkValidationStatus'])->name('validate.status');

        // Manual triggers
        Route::post('{id}/refresh', [StationMonitoringController::class, 'refreshMetadata'])->name('refresh');
        Route::post('{id}/health', [StationMonitoringController::class, 'triggerHealthCheck'])->name('health');

        // Song Request lists inside Admin
        Route::get('stations/{id}/requests', [RadioController::class, 'requestableSongs'])->name('stations.requests');

        // Radio Settings & Integrations
        Route::get('settings', [RadioSettingsController::class, 'settings'])->name('settings.edit');
        Route::post('settings', [RadioSettingsController::class, 'updateSettings'])->name('settings.update');
        Route::get('integrations', [RadioSettingsController::class, 'integrations'])->name('integrations');
        Route::post('integrations', [RadioSettingsController::class, 'updateIntegrations'])->name('integrations.update');
        Route::get('plugins', [RadioSettingsController::class, 'plugins'])->name('plugins');
        Route::post('plugins/toggle', [RadioSettingsController::class, 'togglePlugin'])->name('plugins.toggle');
        Route::post('plugins/auto-harvester/settings', [RadioSettingsController::class, 'updateHarvesterSettings'])->name('plugins.auto-harvester.settings');
        Route::post('plugins/auto-harvester/trigger', [RadioSettingsController::class, 'triggerManualHarvest'])->name('plugins.auto-harvester.trigger');
        Route::get('plugins/auto-harvester/stations', [RadioSettingsController::class, 'searchHarvesterStations'])->name('plugins.auto-harvester.stations');
        Route::get('plugins/auto-harvester/report', [RadioSettingsController::class, 'harvesterReport'])->name('plugins.auto-harvester.report');

        // Lyrics Plugin Settings
        Route::get('plugins/lyrics', [StationLyricsController::class, 'lyricsManager'])->name('plugins.lyrics');
        // Note: content/{filename} must stay ahead of any future static GET routes under plugins/lyrics, as {filename} is a catch-all.
        Route::get('plugins/lyrics/content/{filename}', [StationLyricsController::class, 'getLyricContent'])->where('filename', '.*')->name('plugins.lyrics.content');
        Route::post('plugins/lyrics/check-duplicates', [StationLyricsController::class, 'checkLyricDuplicates'])->name('plugins.lyrics.check-duplicates');
        Route::post('plugins/lyrics/scan', [StationLyricsController::class, 'scanLyrics'])->name('plugins.lyrics.scan');
        Route::post('plugins/lyrics/upload', [StationLyricsController::class, 'uploadLyricFile'])->name('plugins.lyrics.upload');
        Route::delete('plugins/lyrics/{filename}', [StationLyricsController::class, 'deleteLyricFile'])->where('filename', '.*')->name('plugins.lyrics.delete');

        // Dynamic Metadata Sanitization Plugin
        Route::get('plugins/sanitization', [SanitizationRuleController::class, 'index'])->name('plugins.sanitization');
        Route::post('plugins/sanitization', [SanitizationRuleController::class, 'store'])->name('plugins.sanitization.store');
        Route::put('plugins/sanitization/{rule}', [SanitizationRuleController::class, 'update'])->name('plugins.sanitization.update');
        Route::delete('plugins/sanitization/{rule}', [SanitizationRuleController::class, 'destroy'])->name('plugins.sanitization.destroy');
        Route::get('plugins/sanitization/export', [SanitizationRuleController::class, 'exportJson'])->name('plugins.sanitization.export');
        Route::post('plugins/sanitization/import', [SanitizationRuleController::class, 'importJson'])->name('plugins.sanitization.import');
        Route::post('plugins/sanitization/test', [SanitizationRuleController::class, 'testRule'])->name('plugins.sanitization.test');

        // Monitoring & Analytics
        Route::get('monitoring', [StationMonitoringController::class, 'monitoring'])->name('monitoring');
        Route::get('analytics', [RadioSettingsController::class, 'analytics'])->name('analytics');
        Route::get('analytics/export', [RadioSettingsController::class, 'exportAnalytics'])->name('analytics.export');
        Route::get('analytics/classification-items', [RadioSettingsController::class, 'getClassificationItems'])->name('analytics.classification-items');
        Route::get('analytics/classification-suggestions', [RadioSettingsController::class, 'getClassificationSuggestions'])->name('analytics.classification-suggestions');
        Route::post('analytics/recategorize', [RadioSettingsController::class, 'recategorizeMetadata'])->name('analytics.recategorize');
        Route::post('analytics/merge-tracks', [RadioSettingsController::class, 'mergeTracks'])->name('analytics.merge-tracks');
    });

    // Public / Front station song requests API (client side)
    Route::prefix('api/radio')->name('api.radio.')->group(function () {
        Route::get('stations/{id}/requestable-songs', [SongRequestController::class, 'requestableSongs'])->name('requests.list');
        Route::post('stations/{id}/request', [SongRequestController::class, 'submitRequest'])->name('requests.submit');
    });

    // Radio SSE metadata event stream endpoint
    Route::get('radio/{id}/stream', [RadioController::class, 'stream'])->name('radio.stream');
});
