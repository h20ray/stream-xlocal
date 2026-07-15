<?php

use App\Http\Controllers\Admin\GeneralSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('settings', '/admin/settings/general');

    Route::get('settings/general', [GeneralSettingsController::class, 'edit'])->name('settings.general.edit');
    Route::post('settings/general', [GeneralSettingsController::class, 'update'])->name('settings.general.update');
});
