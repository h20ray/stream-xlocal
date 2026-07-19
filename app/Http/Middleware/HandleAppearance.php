<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        View::share('appearance', $request->cookie('appearance') ?? 'system');

        try {
            View::share('theme', Setting::get('theme', 'xlocal'));
            View::share('baseColor', Setting::get('base_color', 'xlocal'));
            View::share('radius', Setting::get('radius', '0.5'));
        } catch (\Throwable) {
            View::share('theme', 'xlocal');
            View::share('baseColor', 'xlocal');
            View::share('radius', '0.5');
        }

        return $next($request);
    }
}
