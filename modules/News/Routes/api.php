<?php

use Illuminate\Support\Facades\Route;
use Modules\News\Http\Controllers\Api\NewsApiController;

/*
|--------------------------------------------------------------------------
| Public News API (api/v1)
|--------------------------------------------------------------------------
|
| JSON newsroom for native apps (xlocal-mobile-app `news.type: xlocal`).
| {slug} is the station slug or id, the same key as stations/{slug}/nowplaying.
| A station without an available newsroom (flag off or Pro lapsed) is a 404.
|
*/

Route::get('stations/{slug}/news', [NewsApiController::class, 'index'])->name('api.news.index');
Route::get('stations/{slug}/news/{postSlug}', [NewsApiController::class, 'show'])->name('api.news.show');
