<?php

use App\Http\Middleware\EnsureCanAccessDashboard;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsRadioManager;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectIfNotInstalled;
use App\Http\Middleware\RestrictImpersonation;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Deployed behind a reverse proxy (Plesk Nginx -> Apache/PHP-FPM).
        // Trusted proxy IPs are configured from config('app.trusted_proxies') in
        // AppServiceProvider so config:cache is respected; only trust IP/Proto/Port
        // forwarded headers so clients cannot spoof Host or X-Forwarded-Prefix.
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PORT,
        );

        $middleware->append(SecurityHeaders::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'cookie_consent']);

        // Public banner API endpoints are called via fetch() without CSRF tokens
        $middleware->validateCsrfTokens(except: ['api/v1/banners/*']);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'staff' => EnsureUserIsStaff::class,
            'radio-manager' => EnsureUserIsRadioManager::class,
            'dashboard.access' => EnsureCanAccessDashboard::class,
        ]);

        $middleware->web(prepend: [
            RedirectIfNotInstalled::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            RestrictImpersonation::class,
            EnsurePasswordIsChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
