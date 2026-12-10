<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Front\ArtworkProxyController;
use Modules\Radio\Http\Controllers\Front\LyricsController;
use Modules\Radio\Http\Controllers\Front\MetadataController;
use Modules\Radio\Http\Controllers\Front\RadioController;
use Modules\Radio\Http\Controllers\Front\SongRequestController;
use Modules\Radio\Http\Controllers\Front\StationController;
use Modules\Radio\Http\Controllers\Front\StreamProxyController;
use Modules\Radio\Http\Controllers\Front\TopChartController;

Route::middleware('web')->group(function () {
    Route::get('discover', [RadioController::class, 'discover'])->name('discover');
    Route::get('radio', [RadioController::class, 'discover'])->name('radio');
    Route::get('stations', [RadioController::class, 'discover'])->name('stations');
    Route::get('city/{city}', [RadioController::class, 'city'])->name('city');
    Route::get('genre/{genre}', [RadioController::class, 'genre'])->name('genre');
    Route::get('top-chart', [TopChartController::class, 'index'])->name('top-chart');
});

Route::middleware('web')
    ->prefix('radio')
    ->name('radio.')
    ->group(function () {
        Route::get('discover', [RadioController::class, 'discover'])->name('discover');
        Route::get('search', [RadioController::class, 'search'])->name('search')->middleware('throttle:30,1');
        Route::get('fallback-candidates', [RadioController::class, 'fallbackCandidates'])->name('fallback-candidates')->middleware('throttle:30,1');
        Route::match(['GET', 'HEAD', 'OPTIONS'], '{station}/live-stream', [StreamProxyController::class, 'stream'])->name('stream.proxy');
        Route::get('{id}/metadata', [MetadataController::class, 'metadata'])->name('metadata');
        Route::get('{id}/lyrics', [LyricsController::class, 'lyrics'])->name('lyrics')->middleware('throttle:30,1');
        Route::get('{id}/requests', [SongRequestController::class, 'requestableSongs'])->name('requests');
        Route::get('{country}/{slug}', [StationController::class, 'show'])->name('show');
    });

// Song request submission — rate-limited to 5 per minute per IP to prevent spam.
Route::middleware(['web', 'throttle:5,1'])
    ->prefix('radio')
    ->name('radio.')
    ->group(function () {
        Route::post('{id}/requests', [SongRequestController::class, 'submitRequest'])->name('submit-request');
    });

Route::middleware(['web', 'auth'])
    ->prefix('radio')
    ->name('radio.')
    ->group(function () {
        Route::post('{id}/follow', [StationController::class, 'toggleFollow'])->name('follow.toggle');
    });

// Artwork proxy — rate-limited, no auth required.
// 10 requests per minute per IP is generous for normal use.
Route::middleware(['web', 'throttle:10,1'])
    ->post('radio/artwork/proxy', [ArtworkProxyController::class, 'store'])
    ->name('radio.artwork.proxy');
