<?php

use Illuminate\Support\Facades\Route;
use Modules\XPet\Http\Controllers\Admin\XPetAdminController;
use Modules\XPet\Http\Controllers\Admin\XPetItemAdminController;

Route::middleware(['web', 'auth', 'can:xpet.manage'])
    ->prefix('admin/xpet')
    ->name('admin.xpet.')
    ->group(function () {
        Route::get('/', [XPetAdminController::class, 'index'])->name('index');
        Route::get('/overview', [XPetAdminController::class, 'overview'])->name('overview');
        Route::get('/listeners', [XPetAdminController::class, 'listeners'])->name('listeners');
        Route::post('/listeners/{id}', [XPetAdminController::class, 'updateListener'])->name('listeners.update');
        Route::post('/listeners/{id}/reset', [XPetAdminController::class, 'resetListener'])->name('listeners.reset');
        Route::post('/award-all', [XPetAdminController::class, 'awardAll'])->name('award-all');
        Route::post('/recalculate', [XPetAdminController::class, 'recalculate'])->name('recalculate');
        Route::post('/settings', [XPetAdminController::class, 'updateSettings'])->name('settings.update');
        Route::post('/quests', [XPetAdminController::class, 'updateQuests'])->name('quests.update');
        Route::post('/gacha-matrix', [XPetAdminController::class, 'updateGachaMatrix'])->name('gacha-matrix.update');

        Route::get('/items', [XPetItemAdminController::class, 'index'])->name('items.index');
        Route::post('/items', [XPetItemAdminController::class, 'store'])->name('items.store');
        Route::put('/items/{id}', [XPetItemAdminController::class, 'update'])->name('items.update');
        Route::delete('/items/{id}', [XPetItemAdminController::class, 'destroy'])->name('items.destroy');
    });
