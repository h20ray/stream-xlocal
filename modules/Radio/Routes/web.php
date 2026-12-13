<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Admin\GeoIpAdminController;
use Modules\Radio\Http\Controllers\Admin\RadioIntegrationsController;
use Modules\Radio\Http\Controllers\Admin\SanitizationRuleController;
use Modules\Radio\Http\Controllers\Admin\StationAnalyticsController;
use Modules\Radio\Http\Controllers\Admin\StationCategoryController;
use Modules\Radio\Http\Controllers\Admin\StationDiscoveryController;
use Modules\Radio\Http\Controllers\Admin\StationHarvesterController;
use Modules\Radio\Http\Controllers\Admin\StationImportExportController;
use Modules\Radio\Http\Controllers\Admin\StationLyricsController;
use Modules\Radio\Http\Controllers\Admin\StationMonitoringController;
use Modules\Radio\Http\Controllers\Admin\StationNetworkController;
use Modules\Radio\Http\Controllers\Admin\StationTeamController;
use Modules\Radio\Http\Controllers\Admin\XLocalSettingsController;
use Modules\Radio\Http\Controllers\Admin\XLocalStationController;
use Modules\Radio\Http\Controllers\Front\SongRequestController;

Route::middleware(['web'])->group(function () {
    // Admin routes
    Route::middleware(['auth', 'verified', 'radio-manager'])->prefix('admin/radio')->name('admin.radio.')->group(function () {
        // Station management (CRUD)
        Route::get('stations', [XLocalStationController::class, 'index'])->name('stations.index');
        Route::get('stations/create', [XLocalStationController::class, 'create'])->name('stations.create');
        Route::get('stations/export', [StationImportExportController::class, 'export'])->name('stations.export');
        Route::post('stations/import', [StationImportExportController::class, 'import'])->name('stations.import');
        Route::get('imports', [StationImportExportController::class, 'imports'])->name('imports');
        Route::get('stations/{id}/edit', [XLocalStationController::class, 'edit'])->name('stations.edit');
        Route::post('stations', [XLocalStationController::class, 'store'])->name('stations.store');
        Route::put('stations/{id}', [XLocalStationController::class, 'update'])->name('stations.update');
        Route::put('stations/{id}/quick', [XLocalStationController::class, 'quickUpdate'])->name('stations.quick-update');
        Route::delete('stations/{id}', [XLocalStationController::class, 'destroy'])->name('stations.destroy');
        Route::post('stations/{id}/duplicate', [XLocalStationController::class, 'duplicate'])->name('stations.duplicate');
        Route::post('stations/{id}/team', [StationTeamController::class, 'store'])->name('stations.team.store');
        Route::put('stations/{id}/team/{user}', [StationTeamController::class, 'update'])->name('stations.team.update');
        Route::delete('stations/{id}/team/{user}', [StationTeamController::class, 'destroy'])->name('stations.team.destroy');
        Route::post('stations/{id}/team/{user}/invite', [StationTeamController::class, 'resendInvite'])->name('stations.team.invite');
        Route::get('stations/{id}/history', [XLocalStationController::class, 'songHistory'])->name('stations.history');

        // Categories CRUD
        Route::get('categories', [StationCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [StationCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{id}', [StationCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{id}', [StationCategoryController::class, 'destroy'])->name('categories.destroy');

        // Networks (List & Quick Store)
        Route::get('networks', [StationNetworkController::class, 'index'])->name('networks.index');
        Route::post('networks', [StationNetworkController::class, 'store'])->name('networks.store');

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
        Route::get('stations/{id}/requests', [XLocalStationController::class, 'requestableSongs'])->name('stations.requests');

        // Radio Settings & Integrations
        Route::get('settings', [XLocalSettingsController::class, 'settings'])->name('settings.edit');
        Route::post('settings', [XLocalSettingsController::class, 'updateSettings'])->name('settings.update');
        Route::get('geoip/status', [GeoIpAdminController::class, 'status'])->name('geoip.status');
        Route::post('geoip/download', [GeoIpAdminController::class, 'download'])->name('geoip.download');
        Route::post('geoip/test', [GeoIpAdminController::class, 'test'])->name('geoip.test');
        Route::get('integrations', [RadioIntegrationsController::class, 'integrations'])->name('integrations');
        Route::post('integrations', [RadioIntegrationsController::class, 'updateIntegrations'])->name('integrations.update');
        Route::get('plugins', [StationHarvesterController::class, 'plugins'])->name('plugins');
        Route::post('plugins/toggle', [StationHarvesterController::class, 'togglePlugin'])->name('plugins.toggle');
        Route::post('plugins/auto-harvester/settings', [StationHarvesterController::class, 'updateHarvesterSettings'])->name('plugins.auto-harvester.settings');
        Route::post('plugins/auto-harvester/trigger', [StationHarvesterController::class, 'triggerManualHarvest'])->name('plugins.auto-harvester.trigger');
        Route::get('plugins/auto-harvester/stations', [StationHarvesterController::class, 'searchHarvesterStations'])->name('plugins.auto-harvester.stations');
        Route::get('plugins/auto-harvester/report', [StationHarvesterController::class, 'harvesterReport'])->name('plugins.auto-harvester.report');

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
        Route::get('analytics', [StationAnalyticsController::class, 'analytics'])->name('analytics');
        Route::get('analytics/export', [StationAnalyticsController::class, 'exportAnalytics'])->name('analytics.export');
        Route::get('analytics/classification-items', [StationAnalyticsController::class, 'getClassificationItems'])->name('analytics.classification-items');
        Route::get('analytics/classification-suggestions', [StationAnalyticsController::class, 'getClassificationSuggestions'])->name('analytics.classification-suggestions');
        Route::post('analytics/recategorize', [StationAnalyticsController::class, 'recategorizeMetadata'])->name('analytics.recategorize');
        Route::post('analytics/merge-tracks', [StationAnalyticsController::class, 'mergeTracks'])->name('analytics.merge-tracks');
    });

    // Public / Front station song requests API (client side)
    Route::prefix('api/radio')->name('api.radio.')->group(function () {
        Route::get('stations/{id}/requestable-songs', [SongRequestController::class, 'requestableSongs'])->name('requests.list');
        Route::post('stations/{id}/request', [SongRequestController::class, 'submitRequest'])
            ->middleware('throttle:5,1')
            ->name('requests.submit');
    });
});
