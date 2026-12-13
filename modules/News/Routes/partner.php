<?php

use Illuminate\Support\Facades\Route;
use Modules\News\Http\Controllers\Partner\NewsCategoryController;
use Modules\News\Http\Controllers\Partner\NewsMediaController;
use Modules\News\Http\Controllers\Partner\NewsPostAutosaveController;
use Modules\News\Http\Controllers\Partner\NewsPostEditorController;
use Modules\News\Http\Controllers\Partner\NewsPostIndexController;
use Modules\News\Http\Controllers\Partner\NewsPostPreviewController;
use Modules\News\Http\Controllers\Partner\NewsPostTrashController;
use Modules\News\Http\Controllers\Partner\NewsroomDashboardController;
use Modules\News\Http\Controllers\Partner\NewsroomHomeController;
use Modules\News\Http\Controllers\Partner\NewsroomSettingsController;
use Modules\News\Http\Controllers\Partner\NewsTagSearchController;
use Modules\News\Http\Controllers\Partner\NewsTeamController;

/*
|--------------------------------------------------------------------------
| Partner newsroom routes: /partner/newsroom/{newsStation}/...
|--------------------------------------------------------------------------
|
| Station-scoped editor routes for newsroom members. Follows
| modules/Radio/Routes/partner.php (web + auth + verified, "partner."
| names) but does NOT use the `radio-manager` middleware: reporters are
| plain users whose access comes from radio_station_user.newsroom_role.
|
| {newsStation} is a RadioStation id (Route::model in NewsServiceProvider).
| `can:news.access,newsStation` allows global admins and members of a
| station whose newsroom is available (premium + enabled). Per-post checks
| go through NewsPostPolicy; categories through `news.manage-categories`;
| the team screen through `news.manage-team`.
|
*/

// Entry point from the user menu: redirects to the first available newsroom.
Route::middleware(['web', 'auth', 'verified'])
    ->get('partner/newsroom', NewsroomHomeController::class)
    ->name('partner.news.home');

Route::middleware(['web', 'auth', 'verified', 'can:news.access,newsStation'])
    ->prefix('partner/newsroom/{newsStation}')
    ->whereNumber('newsStation')
    ->name('partner.news.')
    ->group(function (): void {
        Route::get('/', NewsroomDashboardController::class)->name('dashboard');

        // Posts ("Semua Berita", "Tambah Baru", editor, autosave, trash)
        Route::get('posts', NewsPostIndexController::class)->name('posts.index');
        Route::get('posts/create', [NewsPostEditorController::class, 'create'])->name('posts.create');
        Route::post('posts', [NewsPostEditorController::class, 'store'])->name('posts.store');
        Route::post('posts/autosave', [NewsPostAutosaveController::class, 'store'])->name('posts.autosave.store');
        Route::get('posts/{newsPost}/edit', [NewsPostEditorController::class, 'edit'])->whereNumber('newsPost')->name('posts.edit');
        Route::put('posts/{newsPost}', [NewsPostEditorController::class, 'update'])->whereNumber('newsPost')->name('posts.update');
        Route::put('posts/{newsPost}/autosave', [NewsPostAutosaveController::class, 'update'])->whereNumber('newsPost')->name('posts.autosave.update');
        Route::get('posts/{newsPost}/preview', NewsPostPreviewController::class)->whereNumber('newsPost')->name('posts.preview');
        Route::delete('posts/{newsPost}', [NewsPostTrashController::class, 'trash'])->whereNumber('newsPost')->name('posts.trash');
        Route::post('posts/{newsPost}/restore', [NewsPostTrashController::class, 'restore'])->whereNumber('newsPost')->name('posts.restore');
        Route::delete('posts/{newsPost}/permanent', [NewsPostTrashController::class, 'destroy'])->whereNumber('newsPost')->name('posts.destroy');

        // Media library ("Pustaka Media"), JSON for the editor dialog
        Route::get('media', [NewsMediaController::class, 'index'])->name('media.index');
        Route::post('media', [NewsMediaController::class, 'store'])->name('media.store');
        Route::patch('media/{newsMedia}', [NewsMediaController::class, 'update'])->whereNumber('newsMedia')->name('media.update');
        Route::delete('media/{newsMedia}', [NewsMediaController::class, 'destroy'])->whereNumber('newsMedia')->name('media.destroy');

        Route::get('tags/search', NewsTagSearchController::class)->name('tags.search');

        // Categories (owner/editor)
        Route::get('categories', [NewsCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [NewsCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{newsCategory}', [NewsCategoryController::class, 'update'])->whereNumber('newsCategory')->name('categories.update');
        Route::delete('categories/{newsCategory}', [NewsCategoryController::class, 'destroy'])->whereNumber('newsCategory')->name('categories.destroy');

        // Team (owner + global admins)
        Route::get('team', [NewsTeamController::class, 'index'])->name('team.index');
        Route::post('team', [NewsTeamController::class, 'store'])->name('team.store');
        Route::put('team/{member}', [NewsTeamController::class, 'update'])->whereNumber('member')->name('team.update');
        Route::delete('team/{member}', [NewsTeamController::class, 'destroy'])->whereNumber('member')->name('team.destroy');

        // Settings (read-only; Pro controls live in the admin station form)
        Route::get('settings', NewsroomSettingsController::class)->name('settings');
    });
