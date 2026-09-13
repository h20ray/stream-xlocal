<?php

use App\Http\Middleware\EnsureCanAccessDashboard;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsRadioManager;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectIfNotInstalled;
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
        // Deployed behind a load balancer (Laravel Cloud / nginx). Without
        // trusting proxies the rate limiter reads REMOTE_ADDR = the balancer
        // IP, so every visitor shares one throttle bucket. Trust all proxies
        // so request->ip() reads X-Forwarded-For and per-user rate limits work.
        $middleware->trustProxies(at: '*');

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
            EnsurePasswordIsChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
