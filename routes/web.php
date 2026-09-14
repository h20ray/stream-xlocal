<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForcePasswordChangeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\ProController;
use App\Http\Controllers\RouteAliasController;
use App\Http\Controllers\StationSubmissionController;
use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\Front\RadioController;

Route::get('/', [RadioController::class, 'home'])->name('home');

Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');
});

// Legal pages
Route::get('privacy', [LegalPageController::class, 'privacy'])->name('legal.privacy');
Route::redirect('privacy-policy', '/privacy');
Route::get('terms', [LegalPageController::class, 'terms'])->name('legal.terms');
Route::redirect('terms-of-service', '/terms');

// Contact and Pro subscription request pages
Route::get('contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('contact', [ContactController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('contact.store');
Route::get('contact/thanks', [ContactController::class, 'thanks'])->name('contact.thanks');
Route::get('pro', [ProController::class, 'show'])->name('pro.show');
Route::post('pro/request', [ProController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('pro.request');

// Radio owner onboarding — list your station
Route::get('for-radio-owners', [StationSubmissionController::class, 'show'])->name('owners.show');
Route::post('for-radio-owners', [StationSubmissionController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('owners.submit');

Route::middleware('auth')->group(function () {
    Route::get('force-password-change', [ForcePasswordChangeController::class, 'edit'])
        ->name('force-password-change.edit');
    Route::post('force-password-change', [ForcePasswordChangeController::class, 'update'])
        ->name('force-password-change.update');
});

Route::middleware(['auth', 'verified', 'dashboard.access'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

use App\Http\Controllers\InstallController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;

Route::withoutMiddleware([
    HandleInertiaRequests::class,
    HandleAppearance::class,
    EnsurePasswordIsChanged::class,
])->group(function () {
    Route::get('install', [InstallController::class, 'index'])->name('install.index');
    Route::post('install/test-db', [InstallController::class, 'testDbConnection'])->name('install.test-db');
    Route::post('install/proceed', [InstallController::class, 'install'])->name('install.proceed');
});

use App\Http\Controllers\PwaController;
use App\Http\Controllers\RobotsController;

// PWA routes
Route::get('manifest.json', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('pwa-icon-{size}.png', [PwaController::class, 'icon'])->name('pwa.icon')->where('size', '[0-9]+');
Route::get('pwa-maskable-icon-{size}.png', [PwaController::class, 'maskableIcon'])->name('pwa.maskable-icon')->where('size', '[0-9]+');
Route::get('pwa-station-{station}-icon-{size}.png', [PwaController::class, 'stationIcon'])->name('pwa.station-icon')->where(['station' => '[0-9]+', 'size' => '[0-9]+']);
Route::get('pwa-station-{station}-maskable-icon-{size}.png', [PwaController::class, 'stationIconMaskable'])->name('pwa.station-icon-maskable')->where(['station' => '[0-9]+', 'size' => '[0-9]+']);
Route::get('offline', [PwaController::class, 'offline'])->name('pwa.offline');

// PTCG convenience redirect routes
Route::redirect('packs', '/ptcg/packs');
Route::redirect('binder', '/ptcg/binder');

use App\Http\Controllers\SitemapController;

// Sitemap XML routes
Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('sitemap-static.xml', [SitemapController::class, 'staticPages'])->name('sitemap.static');
Route::get('sitemap-categories.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('sitemap-stations.xml', [SitemapController::class, 'stations'])->name('sitemap.stations');

// robots.txt served dynamically so the sitemap directive follows config('app.url')
Route::get('robots.txt', RobotsController::class)->name('robots');

Route::fallback(RouteAliasController::class);
