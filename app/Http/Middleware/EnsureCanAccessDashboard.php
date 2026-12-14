<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanAccessDashboard
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->canAccessDashboard()) {
            return $next($request);
        }

        if ($user->canAccessPartnerPortal()) {
            return redirect()->route('partner.overview');
        }

        // Regular listeners trying to access the staff dashboard are smoothly
        // redirected to their listener experience instead of a 403 error.
        return redirect()->route('profile.me');
    }
}
