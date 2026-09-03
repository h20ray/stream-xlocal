<?php

use Illuminate\Support\Facades\Route;
use Modules\Profile\Http\Controllers\XLocalProfileController;
use Modules\Profile\Http\Controllers\XLocalProfileSettingsController;

// Public unified profile page. The /x/ prefix is collision-safe and never
// shadows existing front routes.
Route::middleware('web')
    ->get('x/{username}', [XLocalProfileController::class, 'show'])
    ->name('profile.show');

// Profile identity & visibility editing from /settings/profile.
Route::middleware(['web', 'auth'])
    ->patch('settings/profile/identity', [XLocalProfileSettingsController::class, 'update'])
    ->name('profile.identity.update');

// Redirect authenticated user to their own unified profile.
Route::middleware(['web', 'auth'])
    ->get('profile', [XLocalProfileController::class, 'me'])
    ->name('profile.me');
