<?php

use App\Http\Controllers\ForcePasswordChangeController;
use App\Http\Controllers\RouteAliasController;
use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Front\FrontOfficeController;

Route::get('/', [FrontOfficeController::class, 'home'])->name('home');

Route::middleware('auth')->group(function () {
    Route::get('force-password-change', [ForcePasswordChangeController::class, 'edit'])
        ->name('force-password-change.edit');
    Route::post('force-password-change', [ForcePasswordChangeController::class, 'update'])
        ->name('force-password-change.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

Route::fallback(RouteAliasController::class);
