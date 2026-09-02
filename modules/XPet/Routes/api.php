<?php

use Illuminate\Support\Facades\Route;
use Modules\XPet\Http\Controllers\XPetController;
use Modules\XPet\Http\Controllers\XPetGachaController;

Route::middleware('auth')->group(function () {
    Route::get('/me', [XPetController::class, 'me'])->name('api.xpet.me');
    Route::post('/interact', [XPetController::class, 'interact'])->name('api.xpet.interact');
    Route::post('/rename', [XPetController::class, 'rename'])->name('api.xpet.rename');
    Route::post('/custom-bubble', [XPetController::class, 'updateCustomBubble'])->name('api.xpet.custom-bubble');
    Route::post('/outfit', [XPetController::class, 'updateOutfit'])->name('api.xpet.outfit');
    Route::post('/purchase', [XPetController::class, 'purchase'])->name('api.xpet.purchase');
    Route::get('/garden', [XPetController::class, 'garden'])->name('api.xpet.garden');
    Route::post('/quest/claim', [XPetController::class, 'claimQuest'])->name('api.xpet.quest.claim');

    Route::post('/gacha/roll', [XPetGachaController::class, 'roll'])->name('api.xpet.gacha.roll');
    Route::post('/gacha/claim', [XPetGachaController::class, 'claim'])->name('api.xpet.gacha.claim');
    Route::post('/gacha/sell', [XPetGachaController::class, 'sell'])->name('api.xpet.gacha.sell');
});
