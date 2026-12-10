<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfNotInstalled
{
    /**
     * Determine whether the application is already installed.
     */
    public static function isInstalled(): bool
    {
        $configured = config('app.installed');

        if ($configured === true) {
            return true;
        }

        if (app()->isProduction()) {
            try {
                if (Schema::hasTable('users') && User::query()->exists()) {
                    return true;
                }
            } catch (\Throwable) {
                // Database is not yet reachable or migrated.
            }
        }

        return $configured ?? file_exists(storage_path('installed'));
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isInstalled = self::isInstalled();
        $isInstallRoute = $request->is('install') || $request->is('install/*');

        if (! $isInstalled && ! $isInstallRoute) {
            return redirect()->route('install.index');
        }

        if ($isInstalled && $isInstallRoute) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
