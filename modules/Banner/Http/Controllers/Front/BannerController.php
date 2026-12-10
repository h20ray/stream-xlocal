<?php

declare(strict_types=1);

namespace Modules\Banner\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Banner\Http\Resources\BannerResource;
use Modules\Banner\Models\Banner;
use Modules\Banner\Models\BannerClickLog;

class BannerController extends Controller
{
    /**
     * Return active banners for a given page placement.
     */
    public function index(Request $request): JsonResponse
    {
        $page = $request->query('page', 'home');

        // Validate placement page key
        if (! in_array($page, ['home', 'discover'], true)) {
            return response()->json(['data' => []]);
        }

        if (Setting::get('banner_enabled', 'true') !== 'true') {
            return response()->json(['data' => []]);
        }

        $cacheTtl = (int) config('banner.cache_ttl', 60);
        $cacheKey = "banners.{$page}";

        $banners = Cache::remember($cacheKey, $cacheTtl, function () use ($page): array {
            return Banner::active()
                ->forPage($page)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Banner $banner) => (new BannerResource($banner))->resolve())
                ->values()
                ->all();
        });

        return response()->json(['data' => $banners]);
    }

    /**
     * Track a banner click from the frontend.
     */
    public function click(Request $request, int $id): JsonResponse
    {
        $banner = Banner::active()->findOrFail($id);

        $page = $request->input('page', 'home');
        if (! in_array($page, ['home', 'discover'], true)) {
            $page = 'home';
        }

        $userAgent = $request->userAgent();
        $referer = $request->header('referer');

        // Log the click event
        BannerClickLog::create([
            'banner_id' => $banner->id,
            'page' => $page,
            'ip' => $request->ip(),
            'user_agent' => is_string($userAgent) ? Str::substr($userAgent, 0, 255) : null,
            'referer' => is_string($referer) ? Str::substr($referer, 0, 255) : null,
            'clicked_at' => now(),
        ]);

        // Increment denormalized counter for fast reads
        $banner->increment('click_count');

        return response()->json(['status' => 'ok']);
    }
}
