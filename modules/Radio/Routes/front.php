<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Front\FrontOfficeController;

Route::middleware('web')
    ->prefix('radio')
    ->name('radio.')
    ->group(function () {
        Route::get('discover', [FrontOfficeController::class, 'discover'])->name('discover');
        Route::get('{id}/metadata', [FrontOfficeController::class, 'metadata'])->name('metadata');
        Route::get('{country}/{slug}', [FrontOfficeController::class, 'show'])->name('show');
    });

Route::middleware(['web', 'auth'])
    ->prefix('radio')
    ->name('radio.')
    ->group(function () {
        Route::post('{id}/follow', [FrontOfficeController::class, 'toggleFollow'])->name('follow.toggle');
    });
