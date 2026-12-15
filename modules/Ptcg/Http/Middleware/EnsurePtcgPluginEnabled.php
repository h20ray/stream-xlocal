<?php

namespace Modules\Ptcg\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePtcgPluginEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Setting::get('ptcg_plugin_enabled', 'true') !== 'true') {
            abort(404);
        }

        return $next($request);
    }
}
