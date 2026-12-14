<?php

namespace Modules\Radio\Providers;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Services\MenuRegistry;
use Modules\Radio\Console\Commands\ClassifyHistoryCommand;
use Modules\Radio\Console\Commands\ClearLyricsCacheCommand;
use Modules\Radio\Console\Commands\EnrichGenresCommand;
use Modules\Radio\Console\Commands\HarvestMetadataCommand;
use Modules\Radio\Console\Commands\ReindexStationSearchCommand;
use Modules\Radio\Console\Commands\UpdateGeoIpDatabaseCommand;
use Modules\Radio\Console\Commands\WarmTopChartCommand;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Http\Controllers\Admin\RadioController;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\GeoIp\GeoIpService;
use Modules\Radio\Services\Lyrics\LyricsProviderManager;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\StationRevisionService;
use Modules\Radio\Services\StationSearchService;

class RadioServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Merge configuration
        $this->mergeConfigFrom(
            __DIR__.'/../Config/radio.php', 'radio'
        );

        // Bind ProviderManager singleton
        $this->app->singleton(ProviderManager::class);

        // Bind ArtworkResolverManager singleton
        $this->app->singleton(ArtworkResolverManager::class);

        // Bind LyricsProviderManager singleton
        $this->app->singleton(LyricsProviderManager::class);

        // Bind StationRevisionService singleton
        $this->app->singleton(StationRevisionService::class);

        // Bind StationSearchService singleton
        $this->app->singleton(StationSearchService::class);

        // Bind GeoIpService singleton
        $this->app->singleton(GeoIpService::class);

        // Dynamically resolve ProviderContract to default driver
        $this->app->bind(ProviderContract::class, function ($app) {
            return $app->make(ProviderManager::class)->driver();
        });

        // Register enabled plugins
        $this->registerPlugins();
    }

    /**
     * Discover and register enabled plugins from modules/Radio/Plugins/*
     */
    protected function registerPlugins(): void
    {
        $pluginsPath = __DIR__.'/../Plugins';
        if (! is_dir($pluginsPath)) {
            return;
        }

        $pluginDirs = glob($pluginsPath.'/*', GLOB_ONLYDIR);
        if (! is_array($pluginDirs)) {
            return;
        }

        foreach ($pluginDirs as $dir) {
            $pluginName = basename($dir);
            $pluginKey = strtolower($pluginName);

            // Check feature flag in config (plugins enabled by default if not set)
            if (! config("radio.plugins.{$pluginKey}", true)) {
                continue;
            }

            $providerName = "{$pluginName}ServiceProvider";
            $providerClass = "Modules\\Radio\\Plugins\\{$pluginName}\\{$providerName}";

            if (class_exists($providerClass)) {
                $this->app->register($providerClass);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Load migrations dynamically from module structure
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        // Public SSE stream — must be registered before front routes
        // to prevent radio/{country}/{slug} from matching radio/{id}/stream
        Route::middleware('web')
            ->get('radio/{id}/stream', [RadioController::class, 'stream'])
            ->name('radio.stream');

        // Load module routes
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/front.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/partner.php');

        Route::prefix('api/v1')
            ->middleware(['api', 'throttle:public-api'])
            ->group(__DIR__.'/../Routes/api.php');

        // Allow publishing the config file
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../Config/radio.php' => config_path('radio.php'),
            ], 'radio-config');
        }

        // Register commands unconditionally so they can also be triggered from
        // HTTP (e.g. the admin "Harvest All Now" button via Artisan::call()).
        $this->commands([
            ClassifyHistoryCommand::class,
            ClearLyricsCacheCommand::class,
            EnrichGenresCommand::class,
            HarvestMetadataCommand::class,
            ReindexStationSearchCommand::class,
            UpdateGeoIpDatabaseCommand::class,
            WarmTopChartCommand::class,
        ]);

        // Register authorization gates
        $this->registerGates();

        // Register sidebar menu items in MenuRegistry
        $this->registerSidebarMenu();
    }

    /**
     * Register sidebar menu items in the dynamic MenuRegistry.
     */
    protected function registerSidebarMenu(): void
    {
        if ($this->app->bound(MenuRegistry::class)) {
            $menu = $this->app->make(MenuRegistry::class);

            // Render the Radio group first in the sidebar (Banner follows).
            $menu->group('radio', label: 'radio.admin.title', icon: 'radio', order: 1);

            $menu->register('radio', [
                'title' => 'radio.stations.title',
                'route' => 'admin.radio.stations.index',
            ]);

            $menu->register('radio', [
                'title' => 'radio.categories.title',
                'route' => 'admin.radio.categories.index',
            ]);

            $menu->register('radio', [
                'title' => 'radio.monitoring.title',
                'route' => 'admin.radio.monitoring',
            ]);

            $menu->register('radio', [
                'title' => 'radio.analytics.title',
                'route' => 'admin.radio.analytics',
            ]);

            $menu->register('radio', [
                'title' => 'radio.integrations.title',
                'route' => 'admin.radio.integrations',
            ]);

            $menu->register('radio', [
                'title' => 'radio.plugins.title',
                'route' => 'admin.radio.plugins',
            ]);

            if ($this->app->runningInConsole() || request()->is('admin', 'admin/*')) {
                try {
                    if (Setting::get('lyrics_plugin_enabled', 'false') === 'true') {
                        $menu->register('radio', [
                            'title' => 'radio.plugins.lyrics.title',
                            'route' => 'admin.radio.plugins.lyrics',
                        ]);
                    }
                } catch (\Throwable) {
                    // Table not migrated yet
                }
            }

            $menu->register('radio', [
                'title' => 'radio.imports.title',
                'route' => 'admin.radio.imports',
            ]);

            $menu->register('radio', [
                'title' => 'radio.settings.title',
                'route' => 'admin.radio.settings.edit',
            ]);
        }
    }

    /**
     * Register the module's authorization gates.
     */
    protected function registerGates(): void
    {
        Gate::define('radio.view', function (User $user) {
            return in_array($user->role, [UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('radio.create', function (User $user) {
            return in_array($user->role, [UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('radio.update', function (User $user) {
            return in_array($user->role, [UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('radio.delete', function (User $user) {
            return in_array($user->role, [UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('radio.monitor', function (User $user) {
            return in_array($user->role, [UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('radio.manage', function (User $user) {
            return in_array($user->role, [UserRole::RadioManager, UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('radio.manage-station', function (User $user, RadioStation $station) {
            if (in_array($user->role, [UserRole::Admin, UserRole::SuperAdmin], true)) {
                return true;
            }

            if ($station->user_id === $user->id) {
                return true;
            }

            return $station->managers()->where('users.id', $user->id)->exists();
        });
    }
}
