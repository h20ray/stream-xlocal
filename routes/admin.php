<?php

use App\Http\Controllers\Admin\GeneralSettingsController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\PwaSettingsController;
use App\Http\Controllers\Admin\ThemeSettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('settings', '/admin/settings/general');

    Route::resource('users', UserController::class)->except(['show']);
    Route::post('users/{user}/impersonate', [ImpersonationController::class, 'store'])->name('users.impersonate');

    Route::get('inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
    Route::patch('inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])->name('inquiries.status');

    Route::get('settings/general', [GeneralSettingsController::class, 'edit'])->name('settings.general.edit');
    Route::post('settings/general', [GeneralSettingsController::class, 'update'])->name('settings.general.update');

    Route::get('settings/theme', [ThemeSettingsController::class, 'edit'])->name('settings.theme.edit');
    Route::post('settings/theme', [ThemeSettingsController::class, 'update'])->name('settings.theme.update');

    Route::get('settings/pwa', [PwaSettingsController::class, 'edit'])->name('settings.pwa.edit');
    Route::post('settings/pwa', [PwaSettingsController::class, 'update'])->name('settings.pwa.update');
});

Route::middleware('auth')->delete('impersonation', [ImpersonationController::class, 'destroy'])->name('impersonation.destroy');
