<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Front\ArtworkProxyController;
use Modules\Radio\Http\Controllers\Front\FrontOfficeController;

Route::middleware('web')
    ->prefix('radio')
    ->name('radio.')
    ->group(function () {
        Route::get('discover', [FrontOfficeController::class, 'discover'])->name('discover');
        Route::get('{id}/metadata', [FrontOfficeController::class, 'metadata'])->name('metadata');
        Route::get('{id}/requests', [FrontOfficeController::class, 'requestableSongs'])->name('requests');
        Route::post('{id}/requests', [FrontOfficeController::class, 'submitRequest'])->name('submit-request');
        Route::get('{country}/{slug}', [FrontOfficeController::class, 'show'])->name('show');
    });

Route::middleware(['web', 'auth'])
    ->prefix('radio')
    ->name('radio.')
    ->group(function () {
        Route::post('{id}/follow', [FrontOfficeController::class, 'toggleFollow'])->name('follow.toggle');
    });

// Artwork proxy — rate-limited, no auth required.
// 10 requests per minute per IP is generous for normal use.
Route::middleware(['web', 'throttle:10,1'])
    ->post('radio/artwork/proxy', [ArtworkProxyController::class, 'store'])
    ->name('radio.artwork.proxy');
