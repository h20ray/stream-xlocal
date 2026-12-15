<?php

use Illuminate\Support\Facades\Route;
use Modules\XPet\Http\Controllers\XPetController;
use Modules\XPet\Http\Controllers\XPetGachaController;
use Modules\XPet\Http\Middleware\EnsureXPetEnabled;

Route::middleware('auth')->group(function () {
    Route::get('/me', [XPetController::class, 'me'])->name('api.xpet.me');
    Route::get('/garden', [XPetController::class, 'garden'])->name('api.xpet.garden');

    Route::middleware(EnsureXPetEnabled::class)->group(function () {
        Route::post('/hatch', [XPetController::class, 'hatch'])->name('api.xpet.hatch');
        Route::post('/evolution/ack', [XPetController::class, 'acknowledgeEvolution'])->name('api.xpet.evolution.ack');
        Route::post('/interact', [XPetController::class, 'interact'])->name('api.xpet.interact');
        Route::post('/rename', [XPetController::class, 'rename'])->name('api.xpet.rename');
        Route::post('/custom-bubble', [XPetController::class, 'updateCustomBubble'])->name('api.xpet.custom-bubble');
        Route::post('/outfit', [XPetController::class, 'updateOutfit'])->name('api.xpet.outfit');
        Route::post('/purchase', [XPetController::class, 'purchase'])->name('api.xpet.purchase');
        Route::post('/quest/claim', [XPetController::class, 'claimQuest'])->name('api.xpet.quest.claim');

        Route::post('/gacha/roll', [XPetGachaController::class, 'roll'])->name('api.xpet.gacha.roll');
        Route::post('/gacha/claim', [XPetGachaController::class, 'claim'])->name('api.xpet.gacha.claim');
        Route::post('/gacha/sell', [XPetGachaController::class, 'sell'])->name('api.xpet.gacha.sell');
        Route::post('/gacha/sell-all', [XPetGachaController::class, 'sellAll'])->name('api.xpet.gacha.sell-all');
    });
});
