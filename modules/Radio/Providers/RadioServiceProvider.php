<?php

namespace Modules\Radio\Providers;

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Providers\AzuraCast\AzuraCastProvider;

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

        // Bind core provider interface to concrete AzuraCast provider for MVP
        $this->app->bind(ProviderContract::class, AzuraCastProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Load migrations dynamically from module structure
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        // Load module routes
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        // Allow publishing the config file
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../Config/radio.php' => config_path('radio.php'),
            ], 'radio-config');
        }

        // Register authorization gates
        $this->registerGates();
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
    }
}
