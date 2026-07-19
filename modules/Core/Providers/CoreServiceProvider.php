<?php

namespace Modules\Core\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Core\Services\MenuRegistry;

class CoreServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind the MenuRegistry as a singleton
        $this->app->singleton(MenuRegistry::class, function () {
            return new MenuRegistry;
        });

        // Run module auto-discovery
        $this->discoverAndRegisterModules();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Auto-discover all modules and register their service providers.
     */
    protected function discoverAndRegisterModules(): void
    {
        $manifests = glob(base_path('modules/*/module.json'));

        if (! is_array($manifests)) {
            return;
        }

        foreach ($manifests as $manifestPath) {
            try {
                $content = file_get_contents($manifestPath);
                if (! $content) {
                    continue;
                }

                $manifest = json_decode($content, true);
                if (! is_array($manifest) || empty($manifest['providers'])) {
                    continue;
                }

                foreach ($manifest['providers'] as $provider) {
                    // Skip registering CoreServiceProvider again since it is booted explicitly
                    if ($provider === self::class) {
                        continue;
                    }

                    if (class_exists($provider)) {
                        $this->app->register($provider);
                    }
                }
            } catch (\Throwable $e) {
                logger()->warning("Failed to register module from manifest [{$manifestPath}]: ".$e->getMessage());
            }
        }
    }
}
