<?php

namespace Modules\News\Providers;

use App\Models\User;
use App\UserRole;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Modules\News\Console\Commands\ImportWordPressCommand;
use Modules\News\Console\Commands\PublishScheduledNewsCommand;
use Modules\News\Models\NewsPost;
use Modules\News\Policies\NewsPostPolicy;
use Modules\News\Services\Editor\NewsroomNavigation;
use Modules\News\Services\NewsHtmlSanitizer;
use Modules\News\Services\NewsroomSettings;
use Modules\News\Services\NewsroomStationResolver;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\Radio\Models\RadioStation;

class NewsServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/news.php', 'news');

        $this->app->singleton(NewsHtmlSanitizer::class);
        $this->app->singleton(NewsroomStationResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->registerRouteBindings();

        $this->loadRoutesFrom(__DIR__.'/../Routes/partner.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/admin.php');

        Route::prefix('api/v1')
            ->middleware(['api', 'throttle:public-api'])
            ->group(__DIR__.'/../Routes/api.php');

        // The public newsroom routes start with two wildcards
        // ({alias}/{newsPath}), so they must be registered after every other
        // route (routes/web.php is loaded once all providers have booted) or
        // they would shadow two-segment URLs such as /partner/branding.
        // Route::fallback still matches last.
        $this->app->booted(function (): void {
            $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        });

        $this->commands([
            ImportWordPressCommand::class,
            PublishScheduledNewsCommand::class,
        ]);

        Gate::policy(NewsPost::class, NewsPostPolicy::class);

        $this->registerGates();

        $this->shareNewsroomNavigation();

        $this->bumpCacheOnStationBrandingChange();
    }

    /**
     * Cached newsroom output (API listings, RSS, sitemap) embeds the
     * station's name, slug, logo and colours, so drop it when those change.
     * Other station saves (health checks, metadata) leave the cache alone.
     */
    protected function bumpCacheOnStationBrandingChange(): void
    {
        RadioStation::saved(function (RadioStation $station): void {
            if ($station->wasChanged(['name', 'slug', 'logo_url', 'banner_url', 'cover_url', 'primary_color', 'frequency', 'city', 'settings_json'])) {
                NewsCacheVersion::bump($station->id);
            }
        });
    }

    /**
     * Newsrooms the signed-in user can open, for the partner sidebar
     * "Berita" entry and the user menu link (shared Inertia prop).
     */
    protected function shareNewsroomNavigation(): void
    {
        Inertia::share('newsroomStations', function (): array {
            $user = auth()->user();

            return $user instanceof User
                ? $this->app->make(NewsroomNavigation::class)->stationsFor($user)
                : [];
        });
    }

    protected function registerRouteBindings(): void
    {
        Route::bind('newsroomStation', function (string $value, RoutingRoute $route): RadioStation {
            $newsPath = $route->parameter('newsPath');

            return $this->app->make(NewsroomStationResolver::class)
                ->resolve($value, is_string($newsPath) ? $newsPath : '');
        });

        Route::model('newsStation', RadioStation::class);
    }

    /**
     * Station-level newsroom gates. Post-level rules live in NewsPostPolicy.
     */
    protected function registerGates(): void
    {
        $isGlobalAdmin = fn (User $user): bool => in_array($user->role, [UserRole::SuperAdmin, UserRole::Admin], true);

        Gate::define('news.access', function (User $user, RadioStation $station) use ($isGlobalAdmin): bool {
            if ($isGlobalAdmin($user)) {
                return true;
            }

            return $station->newsroomRoleFor($user) !== null && NewsroomSettings::isAvailable($station);
        });

        Gate::define('news.manage-categories', function (User $user, RadioStation $station) use ($isGlobalAdmin): bool {
            return $isGlobalAdmin($user) || ($station->newsroomRoleFor($user)?->canManageCategories() ?? false);
        });

        Gate::define('news.manage-team', function (User $user, RadioStation $station) use ($isGlobalAdmin): bool {
            return $isGlobalAdmin($user) || ($station->newsroomRoleFor($user)?->canManageTeam() ?? false);
        });
    }
}
