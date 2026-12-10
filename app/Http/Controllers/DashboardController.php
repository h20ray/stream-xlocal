<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Banner\Models\Banner;
use Modules\Banner\Models\BannerClickLog;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Models\RadioTaxonomy;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Services\XLocalRewardAnalyticsService;

class DashboardController extends Controller
{
    /**
     * Cache key for the role-agnostic Radio + Banner summary core.
     */
    public const CACHE_KEY = 'dashboard.analytics.summary';

    public function __construct(
        protected XLocalRewardAnalyticsService $rewardAnalytics
    ) {}

    /**
     * Display the main administrative analytics dashboard.
     *
     * The shared cache only ever holds the Radio + Banner core, which every
     * dashboard role may see. Reward/gamification analytics are gated behind the
     * Reward module's `reward.view` ability and composed per-request, so staff
     * who may open the dashboard but not the Reward module (RadioManager) are
     * never handed reward data, and the shared cache cannot leak it.
     */
    public function index(Request $request): Response
    {
        $forceRefresh = $request->boolean('refresh');

        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        /** @var array{radio: array<string, mixed>, banner: array<string, mixed>} $core */
        $core = Cache::remember(self::CACHE_KEY, 30, fn (): array => $this->buildRadioBannerCore());

        $canViewRewards = (bool) $request->user()?->can('reward.view');

        $reward = $canViewRewards
            ? [
                'stats' => $this->rewardAnalytics->getQuickStats(),
                'activity' => $this->rewardAnalytics->getRecentActivity(8),
            ]
            : null;

        return Inertia::render('Dashboard', [
            'summary' => $this->composeSummary($core, $reward),
            'rewardVisible' => $canViewRewards,
        ]);
    }

    /**
     * Build the role-agnostic Radio + Banner metric core that is safe to share.
     *
     * Kept free of any Reward-module query so the cached payload carries no
     * privileged data. Growth deltas are nullable: without a comparable prior
     * window there is no honest growth figure, so the client renders an
     * em-dash instead of a fabricated percentage.
     *
     * @return array{radio: array<string, mixed>, banner: array<string, mixed>}
     */
    protected function buildRadioBannerCore(): array
    {
        $now = Carbon::now();

        // 1. Radio Metrics
        $totalStations = RadioStation::count();
        $onlineStations = RadioStation::where('status', 'published')
            ->where('health_status', 'healthy')
            ->count();
        $plays24h = RadioSongHistory::where('played_at', '>=', $now->copy()->subHours(24))->count();

        // Latest listeners_count per station (analytics table), for the live now-playing feed.
        $latestStationAnalytics = RadioStationAnalytics::select('station_id', 'listeners_count')
            ->whereIn('id', function ($sub) {
                $sub->select(DB::raw('max(id)'))
                    ->from('radio_station_analytics')
                    ->groupBy('station_id');
            })
            ->pluck('listeners_count', 'station_id');

        $activeListeners = (int) $latestStationAnalytics->sum();

        $topGenres = RadioTaxonomy::where('type', 'genre')
            ->whereHas('stations', fn ($q) => $q->where('status', 'published'))
            ->select('id', 'name', 'slug')
            ->withCount(['stations' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('stations_count')
            ->limit(5)
            ->get()
            ->map(fn (RadioTaxonomy $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'count' => $t->stations_count,
            ])
            ->values()
            ->all();

        // Honest fallback to category taxonomies only if no genre is assigned yet.
        // No hardcoded genre list is ever shown as real data — an empty list renders
        // an empty state.
        if ($topGenres === []) {
            $topGenres = RadioTaxonomy::where('type', 'category')
                ->select('id', 'name', 'slug')
                ->withCount('stations')
                ->orderByDesc('stations_count')
                ->limit(5)
                ->get()
                ->map(fn (RadioTaxonomy $t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'count' => $t->stations_count,
                ])
                ->values()
                ->all();
        }

        $liveStations = RadioStation::select('id', 'name', 'slug', 'status', 'health_status', 'logo_url', 'cover_url')
            ->where('status', 'published')
            ->orderByRaw("CASE WHEN health_status = 'healthy' THEN 1 WHEN health_status = 'warning' THEN 2 ELSE 3 END")
            ->latest('updated_at')
            ->limit(3)
            ->get()
            ->map(function (RadioStation $s) use ($latestStationAnalytics) {
                $listeners = (int) ($latestStationAnalytics->get($s->id) ?? 0);

                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'slug' => $s->slug,
                    'status' => $s->health_status === 'healthy' ? 'online' : ($s->health_status ?? 'offline'),
                    'listeners_count' => $listeners,
                    'artwork_url' => $s->cover_url ?: $s->logo_url,
                ];
            })
            ->all();

        $playsPrior24h = RadioSongHistory::whereBetween('played_at', [
            $now->copy()->subHours(48),
            $now->copy()->subHours(24),
        ])->count();

        $radioGrowthPct = $playsPrior24h > 0
            ? round((($plays24h - $playsPrior24h) / $playsPrior24h) * 100, 1)
            : null;

        // 2. Banner Metrics
        $totalBanners = Banner::count();
        $activeBanners = Banner::where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->count();

        $totalBannerClicks = (int) Banner::sum('click_count');
        $bannerClicks7d = BannerClickLog::where('clicked_at', '>=', $now->copy()->subDays(7))->count();

        $priorBannerClicks7d = BannerClickLog::whereBetween('clicked_at', [
            $now->copy()->subDays(14),
            $now->copy()->subDays(7),
        ])->count();

        $bannerGrowthPct = $priorBannerClicks7d > 0
            ? round((($bannerClicks7d - $priorBannerClicks7d) / $priorBannerClicks7d) * 100, 1)
            : null;

        return [
            'radio' => [
                'total_stations' => $totalStations,
                'online_stations' => $onlineStations,
                'active_listeners' => $activeListeners,
                'plays_24h' => $plays24h,
                'growth_pct' => $radioGrowthPct,
                'top_genres' => $topGenres,
                'live_stations' => $liveStations,
            ],
            'banner' => [
                'total_banners' => $totalBanners,
                'active_banners' => $activeBanners,
                'total_clicks' => $totalBannerClicks,
                'clicks_7d' => $bannerClicks7d,
                'growth_pct' => $bannerGrowthPct,
            ],
        ];
    }

    /**
     * Compose the full per-role dashboard summary from the shared core and the
     * (nullable) reward analytics.
     *
     * Reward metrics are only present when the viewer passed `reward.view`. The
     * platform audience/distribution is computed from whatever channels are
     * visible so the numbers always sum consistently and never include a hidden
     * reward contribution.
     *
     * @param  array{radio: array<string, mixed>, banner: array<string, mixed>}  $core
     * @param  array{stats: array<string, mixed>, activity: list<array<string, mixed>>}|null  $reward
     * @return array<string, mixed>
     */
    protected function composeSummary(array $core, ?array $reward): array
    {
        $radio = $core['radio'];
        $banner = $core['banner'];

        // 3. Gamification / Reward metrics (privileged; may be null).
        $gamificationStats = $reward['stats'] ?? null;
        $rewardActivity = $reward['activity'] ?? [];

        $now = Carbon::now();

        // Reward growth compares this month's XP against the prior month. Only
        // computed when the viewer passed `reward.view`, so a masked request never
        // touches the reward tables at all.
        $rewardGrowthPct = null;
        if ($gamificationStats !== null) {
            $priorMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
            $priorMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();
            $priorMonthXP = (int) XLocalRewardEvent::where('currency', XLocalRewardEvent::CURRENCY_XP)
                ->whereBetween('created_at', [$priorMonthStart, $priorMonthEnd])
                ->sum('amount');

            $currentMonthXP = (int) $gamificationStats['current_month_xp'];
            $rewardGrowthPct = $priorMonthXP > 0
                ? round((($currentMonthXP - $priorMonthXP) / $priorMonthXP) * 100, 1)
                : null;
        }

        // 4. Platform Reach & normalized channel distribution (sum = 100%).
        // Each channel is measured in its own unit (live listeners, banner clicks,
        // active reward users); the mix is only a rough operational signal, so we
        // keep radio + banner always visible and fold reward in when permitted.
        $radioAudience = (int) $radio['active_listeners'];
        $bannerAudience = (int) $banner['clicks_7d'];
        $rewardAudience = $gamificationStats !== null ? (int) $gamificationStats['active_users'] : 0;

        $visibleAudience = $radioAudience + $bannerAudience;
        $totalAudience = $visibleAudience + ($gamificationStats !== null ? $rewardAudience : 0);

        if ($totalAudience > 0) {
            $radioShare = (int) round(($radioAudience / $totalAudience) * 100);
            $rewardShare = $gamificationStats !== null
                ? max(0, 100 - $radioShare - (int) round(($bannerAudience / $totalAudience) * 100))
                : 0;
            $bannerShare = 100 - $radioShare - $rewardShare;

            // Guard rounding drift so the three shares still sum to exactly 100.
            if ($bannerShare < 0) {
                $radioShare += $bannerShare;
                $bannerShare = 0;
            }
        } else {
            $radioShare = 0;
            $bannerShare = 0;
            $rewardShare = 0;
        }

        // Overall growth is the mean of the growth figures we can actually compute.
        $growthFigures = array_values(array_filter([
            $radio['growth_pct'],
            $banner['growth_pct'],
            $rewardGrowthPct,
        ], fn ($pct) => $pct !== null));
        $totalGrowthPct = $growthFigures !== []
            ? round(array_sum($growthFigures) / count($growthFigures), 1)
            : null;

        // 5. Activity ledger: real reward events only — never fabricated stand-ins.
        $streamOne = [];
        $streamTwo = [];

        if ($gamificationStats !== null && $rewardActivity !== []) {
            foreach ($rewardActivity as $idx => $event) {
                $item = [
                    'id' => 'reward_'.$event['id'].'_'.$idx,
                    'initials' => $event['user_initials'],
                    'user_name' => $event['user_name'],
                    'time_ago' => $event['time_ago'],
                    'badge' => '+'.$event['amount'].' '.strtoupper($event['currency']),
                    'type' => 'reward',
                ];

                if ($idx % 2 === 0) {
                    $streamOne[] = $item;
                } else {
                    $streamTwo[] = $item;
                }
            }
        }

        $gamification = $gamificationStats !== null
            ? $gamificationStats + ['growth_pct' => $rewardGrowthPct]
            : [
                'active_sessions' => 0,
                'total_sessions' => 0,
                'total_hours' => 0.0,
                'total_points' => 0,
                'total_xp' => 0,
                'total_coins' => 0,
                'active_users' => 0,
                'monthly_xp_goal' => 0,
                'current_month_xp' => 0,
                'monthly_progress_pct' => 0.0,
                'growth_pct' => null,
            ];

        return [
            'radio' => $radio,
            'banner' => $banner,
            'gamification' => $gamification,
            'platform' => [
                'total_audience' => $totalAudience,
                'growth_pct' => $totalGrowthPct,
                'distribution' => [
                    'radio' => $radioShare,
                    'banner' => $bannerShare,
                    'reward' => $rewardShare,
                ],
            ],
            'activity_streams' => [
                'row_one' => $streamOne,
                'row_two' => $streamTwo,
            ],
        ];
    }
}
