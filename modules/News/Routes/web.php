<?php

use Illuminate\Support\Facades\Route;
use Modules\News\Http\Controllers\Front\NewsArticleController;
use Modules\News\Http\Controllers\Front\NewsCategoryController;
use Modules\News\Http\Controllers\Front\NewsFeedController;
use Modules\News\Http\Controllers\Front\NewsIndexController;
use Modules\News\Http\Controllers\Front\NewsSitemapController;
use Modules\News\Http\Controllers\Front\NewsTagController;
use Modules\News\Http\Middleware\RedirectToCanonicalNewsroomAlias;
use Modules\News\Services\NewsroomSettings;
use Modules\News\Services\NewsroomStationResolver;

/*
|--------------------------------------------------------------------------
| Public newsroom routes: xlocal.id/{alias}/{newsPath}/...
|--------------------------------------------------------------------------
|
| Loaded by NewsServiceProvider after the app has booted, so these come
| after every routes/web.php and module route (and Route::fallback still
| matches last). {newsroomStation} is bound by NewsroomStationResolver: it
| resolves to a RadioStation or 404s unless the station is published,
| public, premium, newsroom-enabled and {newsPath} is its newsroom path.
| Controllers receive (RadioStation $newsroomStation, string $newsPath, ...).
|
| Build URLs with:
|   route('news.index', app(NewsroomStationResolver::class)->routeParameters($station))
|
| Register literal routes (e.g. 'rss.xml', 'kategori/{category}') BEFORE
| the catch-all '{slug}' show route. Requests through a non-canonical
| alias (e.g. the plain slug of a station with a route alias) get a 301
| to the canonical one (RedirectToCanonicalNewsroomAlias).
|
*/

Route::middleware(['web', RedirectToCanonicalNewsroomAlias::class])
    ->prefix('{newsroomStation}/{newsPath}')
    ->where([
        'newsroomStation' => NewsroomStationResolver::ALIAS_PATTERN,
        'newsPath' => NewsroomSettings::PATH_PATTERN,
    ])
    ->name('news.')
    ->group(function (): void {
        Route::get('/', NewsIndexController::class)->name('index');
        Route::get('rss.xml', NewsFeedController::class)->name('rss');
        Route::get('sitemap.xml', NewsSitemapController::class)->name('sitemap');
        Route::get('kategori/{category}', NewsCategoryController::class)->name('category');
        Route::get('tag/{tag}', NewsTagController::class)->name('tag');

        // Catch-all article route: keep it last.
        Route::get('{slug}', NewsArticleController::class)->name('show');
    });
