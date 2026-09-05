<?php

namespace Modules\Reward\Providers;

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Services\MenuRegistry;

class RewardServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../Config/xlocal_reward.php',
            'xlocal_reward'
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->registerRoutes();
        $this->registerGates();
        $this->registerSidebarMenu();
    }

    /**
     * Register module routes.
     */
    protected function registerRoutes(): void
    {
        // Web routes (Front /rewards + Admin /admin/reward/*)
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        // API routes (/api/v1/listening/* & /api/v1/me/*)
        //
        // These endpoints authenticate with the session-based `auth` guard, so
        // they must run under the `web` middleware group. The `api` group never
        // starts the session, so `auth` under it can never resolve the user and
        // every request would 401 in production (the song-request API in the
        // Radio module follows the same pattern).
        Route::prefix('api/v1')
            ->middleware(['web', 'throttle:60,1'])
            ->group(__DIR__.'/../Routes/api.php');
    }

    /**
     * Register authorization gates for the module.
     */
    protected function registerGates(): void
    {
        Gate::define('reward.manage', function (User $user): bool {
            return in_array($user->role, [UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('reward.view', function (User $user): bool {
            return in_array($user->role, [UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin], true);
        });
    }

    /**
     * Register sidebar menu items in MenuRegistry for Admin dashboard.
     */
    protected function registerSidebarMenu(): void
    {
        if ($this->app->bound(MenuRegistry::class)) {
            $menu = $this->app->make(MenuRegistry::class);

            // Render the Gamification group after the Banner group. The xPet
            // module registers its item into this same group.
            $menu->group('reward', label: 'reward.admin.title', icon: 'gift', order: 3);

            $menu->register('reward', [
                'title' => 'radio.settings.reward_title',
                'route' => 'admin.reward.settings.edit',
            ]);

            $menu->register('reward', [
                'title' => 'radio.settings.reward_levels',
                'route' => 'admin.reward.levels.index',
            ]);

            $menu->register('reward', [
                'title' => 'radio.settings.reward_ledger',
                'route' => 'admin.reward.ledger.index',
            ]);

            $menu->register('reward', [
                'title' => 'radio.settings.reward_sessions',
                'route' => 'admin.reward.sessions.index',
            ]);
        }
    }
}
