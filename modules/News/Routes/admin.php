<?php

use Illuminate\Support\Facades\Route;
use Modules\News\Http\Controllers\Admin\StationNewsroomController;

/*
|--------------------------------------------------------------------------
| Admin newsroom routes
|--------------------------------------------------------------------------
|
| Pro controls shown in the admin station edit form ("Newsroom" panel).
| Same middleware as the admin station routes (modules/Radio/Routes/web.php);
| the controller checks the radio.update gate.
|
*/

Route::middleware(['web', 'auth', 'verified', 'radio-manager'])
    ->prefix('admin/radio/stations/{station}')
    ->whereNumber('station')
    ->name('admin.news.')
    ->group(function (): void {
        Route::put('newsroom', [StationNewsroomController::class, 'update'])->name('stations.newsroom.update');
    });
