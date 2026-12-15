<?php

/**
 * xLocal Pokémon TCG Engine - Web Routes
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

use Illuminate\Support\Facades\Route;
use Modules\Ptcg\Http\Controllers\BinderController;
use Modules\Ptcg\Http\Controllers\CurrencyController;
use Modules\Ptcg\Http\Controllers\PackController;
use Modules\Ptcg\Http\Middleware\EnsurePtcgPluginEnabled;

Route::middleware([...(array) config('xlocal-ptcg.middleware', ['web', 'auth']), EnsurePtcgPluginEnabled::class])
    ->prefix(config('xlocal-ptcg.prefix', 'ptcg'))
    ->group(function () {
        Route::get('/binder', [BinderController::class, 'index'])->name('binder');
        Route::get('/packs', [PackController::class, 'index'])->name('packs.index');
        Route::post('/packs/open', [PackController::class, 'open'])
            ->middleware('throttle:30,1')
            ->name('packs.open');
        Route::post('/currency/claim-daily', [CurrencyController::class, 'claimDaily'])
            ->middleware('throttle:15,1')
            ->name('currency.claim-daily');
    });
