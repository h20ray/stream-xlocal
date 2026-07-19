<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\PublicApiController;

Route::get('stations', [PublicApiController::class, 'index'])->name('api.radio.stations.index');
Route::get('stations/{slug}', [PublicApiController::class, 'show'])->name('api.radio.stations.show');
Route::get('stations/{slug}/nowplaying', [PublicApiController::class, 'nowPlaying'])->name('api.radio.stations.nowplaying');
