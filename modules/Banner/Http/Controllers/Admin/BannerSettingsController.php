<?php

declare(strict_types=1);

namespace Modules\Banner\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Banner\Models\Banner;
use Modules\Banner\Models\BannerClickLog;

class BannerSettingsController extends Controller
{
    /**
     * Display banner module settings.
     */
    public function settings(): Response
    {
        Gate::authorize('banner.manage');

        return Inertia::render('banner/Settings', [
            'settings' => [
                'banner_autoplay_interval_ms' => (int) Setting::get('banner_autoplay_interval_ms', (string) config('banner.autoplay_interval_ms', 5000)),
                'banner_transition' => Setting::get('banner_transition', config('banner.transition', 'fade')),
                'banner_enabled' => Setting::get('banner_enabled', 'true') === 'true',
                'banner_show_indicators' => Setting::get('banner_show_indicators', 'true') === 'true',
                'banner_show_arrows' => Setting::get('banner_show_arrows', 'true') === 'true',
            ],
        ]);
    }

    /**
     * Update banner module settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        Gate::authorize('banner.manage');

        foreach (['banner_enabled', 'banner_show_indicators', 'banner_show_arrows'] as $boolKey) {
            if ($request->has($boolKey)) {
                $request->merge([$boolKey => $request->boolean($boolKey)]);
            }
        }

        $validated = $request->validate([
            'banner_autoplay_interval_ms' => ['required', 'integer', 'min:1000', 'max:30000'],
            'banner_transition' => ['required', 'string', 'in:fade,slide'],
            'banner_enabled' => ['boolean'],
            'banner_show_indicators' => ['boolean'],
            'banner_show_arrows' => ['boolean'],
        ]);

        Setting::set('banner_autoplay_interval_ms', (string) $validated['banner_autoplay_interval_ms']);
        Setting::set('banner_transition', $validated['banner_transition']);
        Setting::set('banner_enabled', $request->boolean('banner_enabled') ? 'true' : 'false');
        Setting::set('banner_show_indicators', $request->boolean('banner_show_indicators') ? 'true' : 'false');
        Setting::set('banner_show_arrows', $request->boolean('banner_show_arrows') ? 'true' : 'false');

        Cache::forget('banners.home');
        Cache::forget('banners.discover');

        Inertia::flash('toast', ['type' => 'success', 'message' => __('banner.settings.saved')]);

        return redirect()->back();
    }

    /**
     * Display banner analytics.
     */
    public function analytics(Request $request): Response
    {
        Gate::authorize('banner.manage');

        $timeframe = $request->query('timeframe', '30d');
        $bannerId = $request->query('banner_id') ? (int) $request->query('banner_id') : null;

        $startDate = match ($timeframe) {
            '24h' => now()->subHours(24),
            '7d' => now()->subDays(7),
            '90d' => now()->subDays(90),
            default => now()->subDays(30),
        };

        /** @var array<int, array{id: int, title: string, image_url: string|null, link_url: string|null, placement: array<int, string>, starts_at: string|null, ends_at: string|null, click_count: int, is_active: bool}> $topBanners */
        $topBanners = Banner::select('id', 'title', 'image_url', 'link_url', 'placement', 'starts_at', 'ends_at', 'click_count', 'is_active')
            ->orderByDesc('click_count')
            ->get()
            ->map(fn (Banner $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'image_url' => $b->image_url,
                'link_url' => $b->link_url,
                'placement' => $b->placement,
                'starts_at' => $b->starts_at?->toIso8601String(),
                'ends_at' => $b->ends_at?->toIso8601String(),
                'click_count' => $b->click_count,
                'is_active' => $b->is_active,
            ])
            ->toArray();

        // Daily click trend query
        $dailyTrendQuery = BannerClickLog::select(
            DB::raw('DATE(clicked_at) as date'),
            DB::raw('count(*) as clicks')
        )
            ->where('clicked_at', '>=', $startDate);

        if ($bannerId !== null) {
            $dailyTrendQuery->where('banner_id', $bannerId);
        }

        $dailyTrend = $dailyTrendQuery
            ->groupBy(DB::raw('DATE(clicked_at)'))
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->date,
                'clicks' => (int) $row->clicks,
            ]);

        // Per-page breakdown query
        $pageBreakdownQuery = BannerClickLog::select('page', DB::raw('count(*) as clicks'))
            ->where('clicked_at', '>=', $startDate);
        if ($bannerId !== null) {
            $pageBreakdownQuery->where('banner_id', $bannerId);
        }

        $pageBreakdown = $pageBreakdownQuery
            ->groupBy('page')
            ->get()
            ->map(fn ($row) => [
                'page' => $row->page,
                'clicks' => (int) $row->clicks,
            ]);

        // Per-banner per-page breakdown
        $bannerPageBreakdownQuery = BannerClickLog::select(
            'banner_id',
            'page',
            DB::raw('count(*) as clicks')
        )
            ->where('clicked_at', '>=', $startDate);
        if ($bannerId !== null) {
            $bannerPageBreakdownQuery->where('banner_id', $bannerId);
        }

        $bannerPageBreakdown = $bannerPageBreakdownQuery
            ->groupBy('banner_id', 'page')
            ->with('banner:id,title')
            ->get()
            ->map(fn ($row) => [
                'banner_id' => $row->banner_id,
                'banner_title' => $row->banner?->title ?? 'Deleted',
                'page' => $row->page,
                'clicks' => (int) $row->clicks,
            ]);

        $totalClicksQuery = BannerClickLog::where('clicked_at', '>=', $startDate);
        if ($bannerId !== null) {
            $totalClicksQuery->where('banner_id', $bannerId);
        }
        $totalClicksCount = $totalClicksQuery->count();

        return Inertia::render('banner/Analytics', [
            'topBanners' => $topBanners,
            'dailyTrend' => $dailyTrend,
            'pageBreakdown' => $pageBreakdown,
            'bannerPageBreakdown' => $bannerPageBreakdown,
            'totalClicks' => $totalClicksCount,
            'selectedBannerId' => $bannerId,
            'filters' => [
                'timeframe' => $timeframe,
            ],
        ]);
    }
}
