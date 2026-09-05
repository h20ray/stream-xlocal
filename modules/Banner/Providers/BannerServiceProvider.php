<?php

declare(strict_types=1);

namespace Modules\Banner\Providers;

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Services\MenuRegistry;

class BannerServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../Config/banner.php', 'banner'
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        // Load admin routes
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        // Load public API routes (no prefix — the file sets its own prefix)
        Route::middleware('web')
            ->group(__DIR__.'/../Routes/api.php');

        // Register authorization gates
        $this->registerGates();

        // Register sidebar menu items
        $this->registerSidebarMenu();
    }

    /**
     * Register the module's authorization gates.
     */
    protected function registerGates(): void
    {
        Gate::define('banner.view', function (User $user) {
            return in_array($user->role, [UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('banner.manage', function (User $user) {
            return in_array($user->role, [UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin], true);
        });
    }

    /**
     * Register sidebar menu items in the dynamic MenuRegistry.
     */
    protected function registerSidebarMenu(): void
    {
        if ($this->app->bound(MenuRegistry::class)) {
            $menu = $this->app->make(MenuRegistry::class);

            // Render the Banner group after the Radio group in the sidebar.
            $menu->group('banner', label: 'banner.admin.title', icon: 'image', order: 2);

            $menu->register('banner', [
                'title' => 'banner.banners.title',
                'route' => 'admin.banner.banners.index',
            ]);

            $menu->register('banner', [
                'title' => 'banner.analytics.title',
                'route' => 'admin.banner.analytics',
            ]);

            $menu->register('banner', [
                'title' => 'banner.settings.title',
                'route' => 'admin.banner.settings.edit',
            ]);
        }
    }
}
