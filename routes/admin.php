<?php

use App\Http\Controllers\Admin\GeneralSettingsController;
use App\Http\Controllers\Admin\ThemeSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('settings', '/admin/settings/general');

    Route::get('settings/general', [GeneralSettingsController::class, 'edit'])->name('settings.general.edit');
    Route::post('settings/general', [GeneralSettingsController::class, 'update'])->name('settings.general.update');

    Route::get('settings/theme', [ThemeSettingsController::class, 'edit'])->name('settings.theme.edit');
    Route::post('settings/theme', [ThemeSettingsController::class, 'update'])->name('settings.theme.update');
});
