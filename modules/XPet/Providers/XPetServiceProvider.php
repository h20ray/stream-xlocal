<?php

namespace Modules\XPet\Providers;

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Modules\Core\Services\MenuRegistry;
use Modules\XPet\Services\XPetActivityService;
use Modules\XPet\Services\XPetAdminService;
use Modules\XPet\Services\XPetGachaConfigResolver;
use Modules\XPet\Services\XPetGachaDuplicateService;
use Modules\XPet\Services\XPetGachaService;
use Modules\XPet\Services\XPetGardenService;
use Modules\XPet\Services\XPetGrowthService;
use Modules\XPet\Services\XPetItemService;
use Modules\XPet\Services\XPetOutfitService;
use Modules\XPet\Services\XPetQuestService;
use Modules\XPet\Services\XPetService;

class XPetServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../Config/xpet.php',
            'xpet'
        );

        $this->app->singleton(XPetItemService::class);
        $this->app->singleton(XPetGrowthService::class);
        $this->app->singleton(XPetGachaConfigResolver::class);
        $this->app->singleton(XPetGachaDuplicateService::class);
        $this->app->singleton(XPetGachaService::class);
        $this->app->singleton(XPetQuestService::class);
        $this->app->singleton(XPetOutfitService::class);
        $this->app->singleton(XPetGardenService::class);
        $this->app->singleton(XPetActivityService::class);
        $this->app->singleton(XPetAdminService::class);
        $this->app->singleton(XPetService::class);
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
        $this->shareXPetConfig();
    }

    /**
     * Share whether xPet is enabled so the frontend dock hides cleanly for
     * guests as well as authenticated listeners when disabled.
     */
    protected function shareXPetConfig(): void
    {
        Inertia::share('xpet', fn (): array => [
            'enabled' => $this->app->make(XPetService::class)->isEnabled(),
        ]);
    }

    /**
     * Register module routes.
     */
    protected function registerRoutes(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        Route::prefix('api/v1/xpet')
            ->middleware(['web', 'throttle:60,1'])
            ->group(__DIR__.'/../Routes/api.php');
    }

    /**
     * Register authorization gates for xPet.
     */
    protected function registerGates(): void
    {
        Gate::define('xpet.manage', function (User $user): bool {
            return in_array($user->role, [UserRole::Admin, UserRole::SuperAdmin], true);
        });

        Gate::define('xpet.view', function (User $user): bool {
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

            // The xPet item lives inside the Gamification group owned by the
            // Reward module (group meta + ordering are registered there).
            $menu->register('reward', [
                'title' => 'xpet.admin.menu_title',
                'route' => 'admin.xpet.index',
            ]);
        }
    }
}
