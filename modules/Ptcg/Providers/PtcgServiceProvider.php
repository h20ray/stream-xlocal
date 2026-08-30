<?php

/**
 * xLocal Pokémon TCG Engine - Service Provider
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Providers;

use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Modules\Ptcg\Console\Commands\ImportPokemonDataCommand;

class PtcgServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../Config/ptcg.php',
            'xlocal-ptcg'
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        $this->shareRoutePrefix();

        if ($this->app->runningInConsole()) {
            $this->commands([
                ImportPokemonDataCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../Config/ptcg.php' => config_path('xlocal-ptcg.php'),
            ], 'xlocal-ptcg-config');

            $this->publishes([
                __DIR__.'/../Database/Migrations' => database_path('migrations'),
            ], 'xlocal-ptcg-migrations');
        }
    }

    /**
     * Share the route prefix so the frontend can build URLs that match the
     * host's configured prefix (the host owns the page shell / routing, the
     * module exposes the base path).
     */
    protected function shareRoutePrefix(): void
    {
        Inertia::share('ptcg', fn (): array => [
            'route_prefix' => config('xlocal-ptcg.prefix', 'ptcg'),
        ]);
    }
}
