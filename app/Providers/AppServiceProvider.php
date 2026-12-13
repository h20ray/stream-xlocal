<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\Ptcg\RewardTrainerWallet;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Modules\Ptcg\Contracts\TrainerWallet;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! file_exists(storage_path('installed'))) {
            config(['session.driver' => 'file']);
        }

        // Decouple the ptcg engine from the Reward module: the engine consumes
        // the TrainerWallet contract; this host bridges it to the coin ledger.
        $this->app->bind(TrainerWallet::class, RewardTrainerWallet::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->shareViewSettings();
        $this->handleInertiaExceptions();
    }

    /**
     * Render HTTP exceptions as Inertia error pages. 403/404 include shared
     * props so the error page can use the site shell data. 503 is handled by
     * the custom resources/views/errors/503.blade.php maintenance view.
     */
    protected function handleInertiaExceptions(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $status = $response->statusCode();

            if (in_array($status, [403, 404])) {
                return $response->render('ErrorPage', ['status' => $status])->withSharedData();
            }

            if ($status === 500) {
                return $response->render('ErrorPage', ['status' => $status]);
            }

            return null;
        });
    }

    /**
     * Share site settings with all views for things like favicon and site title.
     */
    protected function shareViewSettings(): void
    {
        try {
            $siteTitle = Setting::get('site_title', config('app.name'));
            $siteIcon = Setting::get('site_icon');
            View::share('siteIcon', $siteIcon);
            View::share('siteTitle', $siteTitle);
            View::share('pwaIcon', Setting::get('pwa_icon') ?: $siteIcon);
            View::share('pwaBackgroundColor', Setting::get('pwa_background_color', '#0f172a'));
            View::share('seoTitle', Setting::get('radio_seo_default_title', $siteTitle));
            View::share('seoDescription', Setting::get('radio_seo_default_description', 'Listen to live radio stations'));
            View::share('seoOgImage', Setting::get('radio_seo_default_og_image', ''));
            View::share('seoKeywords', Setting::get('radio_seo_meta_keywords', 'radio, streaming, live'));
            View::share('seoUrl', request()->url());
        } catch (\Throwable) {
            $siteTitle = config('app.name');
            View::share('siteIcon', null);
            View::share('siteTitle', $siteTitle);
            View::share('pwaIcon', null);
            View::share('pwaBackgroundColor', '#0f172a');
            View::share('seoTitle', $siteTitle);
            View::share('seoDescription', 'Listen to live radio stations');
            View::share('seoOgImage', '');
            View::share('seoKeywords', 'radio, streaming, live');
            View::share('seoUrl', request()->url());
        }
    }

    /**
     * Named limiter for the public api/v1 groups (Radio, News). Native apps
     * on mobile carrier NAT share one IP, so the budget is wider than the
     * anonymous throttle:60,1 used by web groups, and kept separate from it.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('public-api', fn (Request $request): Limit => Limit::perMinute(300)->by($request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        $trustedProxies = config('app.trusted_proxies', '127.0.0.1,::1');
        if (is_string($trustedProxies) || is_array($trustedProxies)) {
            TrustProxies::at($trustedProxies);
        }

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
