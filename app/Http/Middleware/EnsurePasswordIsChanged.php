<?php

namespace App\Http\Middleware;

use App\Services\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Routes exempt from the force-password-change check.
     *
     * @var array<int, string>
     */
    protected array $except = [
        'force-password-change.*',
        'logout',
        'login',
        'verification.*',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($this->shouldPassThrough($request)) {
            return $next($request);
        }

        // A super admin signed in as this user must not set their password.
        if ($request->session()->has(Impersonation::SESSION_KEY)) {
            return $next($request);
        }

        if ($user->password_changed_at === null) {
            return redirect()->route('force-password-change.edit');
        }

        return $next($request);
    }

    /**
     * Determine if the request should bypass the check.
     */
    protected function shouldPassThrough(Request $request): bool
    {
        foreach ($this->except as $pattern) {
            if ($request->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }
}
