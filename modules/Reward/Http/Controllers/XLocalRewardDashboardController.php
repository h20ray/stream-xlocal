<?php

namespace Modules\Reward\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserListeningStat;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalLevelProgressionService;
use Modules\Reward\Services\XLocalListeningRewardService;
use Modules\Reward\Services\XLocalRewardSettings;

class XLocalRewardDashboardController extends Controller
{
    public function __construct(
        protected XLocalLevelProgressionService $progressionService,
        protected XLocalListeningRewardService $rewardService,
        protected XLocalRewardSettings $rewardSettings
    ) {}

    /**
     * Render the dedicated Listener Rewards Hub (/rewards).
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $balance = XLocalUserRewardBalance::where('user_id', $user->id)->first()
            ?? new XLocalUserRewardBalance(['points' => 0, 'xp' => 0, 'level' => 1, 'coins' => 0]);

        $stats = XLocalUserListeningStat::where('user_id', $user->id)->first()
            ?? new XLocalUserListeningStat([
                'total_seconds' => 0,
                'total_eligible_seconds' => 0,
                'total_sessions' => 0,
                'unique_stations_count' => 0,
                'current_streak_days' => 0,
            ]);

        $progression = $this->progressionService->calculateProgression($balance->xp);

        $coinSnapshot = $this->coinSnapshot($user);

        $history = XLocalRewardEvent::where('user_id', $user->id)
            ->latest('created_at')
            ->paginate(15)
            ->through(fn (XLocalRewardEvent $evt) => [
                'id' => $evt->id,
                'type' => $evt->type,
                'amount' => $evt->amount,
                'currency' => $evt->currency,
                'source' => $evt->source,
                'created_at' => $evt->created_at->toIso8601String(),
            ]);

        return Inertia::render('front/RewardsHub', [
            'rewards' => [
                'points' => $balance->points,
                'xp' => $balance->xp,
                'coins' => $balance->coins,
                'todayListeningCoins' => $coinSnapshot['todayListeningCoins'],
                'maxDailyListeningCoins' => $coinSnapshot['maxDailyListeningCoins'],
                'isHappyHour' => $coinSnapshot['isHappyHour'],
                'happyHourMultiplier' => $coinSnapshot['happyHourMultiplier'],
                'level' => $progression['level'],
                'currentLevelXP' => $progression['currentLevelXP'],
                'nextLevelXP' => $progression['nextLevelXP'],
                'progress' => $progression['progress'],
                'totalEligibleSeconds' => $stats->total_eligible_seconds,
                'totalSessions' => $stats->total_sessions,
                'currentStreakDays' => $stats->current_streak_days,
            ],
            'history' => $history,
        ]);
    }

    /**
     * API endpoint returning current user reward stats & header badge payload.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $balance = XLocalUserRewardBalance::where('user_id', $user->id)->first()
            ?? new XLocalUserRewardBalance(['points' => 0, 'xp' => 0, 'level' => 1, 'coins' => 0]);

        $stats = XLocalUserListeningStat::where('user_id', $user->id)->first()
            ?? new XLocalUserListeningStat([
                'total_seconds' => 0,
                'total_eligible_seconds' => 0,
                'total_sessions' => 0,
                'unique_stations_count' => 0,
                'current_streak_days' => 0,
            ]);

        $progression = $this->progressionService->calculateProgression($balance->xp);

        $coinSnapshot = $this->coinSnapshot($user);

        return response()->json([
            'points' => $balance->points,
            'xp' => $balance->xp,
            'coins' => $balance->coins,
            'today_listening_coins' => $coinSnapshot['todayListeningCoins'],
            'max_daily_listening_coins' => $coinSnapshot['maxDailyListeningCoins'],
            'is_happy_hour' => $coinSnapshot['isHappyHour'],
            'happy_hour_multiplier' => $coinSnapshot['happyHourMultiplier'],
            'level' => $progression['level'],
            'current_level_xp' => $progression['currentLevelXP'],
            'next_level_xp' => $progression['nextLevelXP'],
            'progress' => $progression['progress'],
            'total_eligible_seconds' => $stats->total_eligible_seconds,
            'current_streak_days' => $stats->current_streak_days,
        ]);
    }

    /**
     * Compute today's listening-coin totals and the happy-hour state shared by
     * both the Inertia page and the JSON badge endpoint.
     *
     * @return array{todayListeningCoins: int, maxDailyListeningCoins: int, isHappyHour: bool, happyHourMultiplier: int}
     */
    private function coinSnapshot(User $user): array
    {
        $today = Carbon::today();
        $todayListeningCoins = (int) DB::table('xlocal_reward_events')
            ->where('user_id', $user->id)
            ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
            ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
            ->whereBetween('created_at', [$today->copy()->startOfDay(), $today->copy()->endOfDay()])
            ->sum('amount');

        $maxDailyListeningCoins = (int) $this->rewardSettings->get(
            'max_daily_listening_coins',
            config('xlocal_reward.max_daily_listening_coins', 20)
        );

        return [
            'todayListeningCoins' => $todayListeningCoins,
            'maxDailyListeningCoins' => $maxDailyListeningCoins,
            'isHappyHour' => $this->rewardService->isHappyHour(),
            'happyHourMultiplier' => (int) $this->rewardSettings->get(
                'happy_hour_multiplier',
                config('xlocal_reward.happy_hour_multiplier', 2)
            ),
        ];
    }

    /**
     * API endpoint for paginated reward ledger history.
     */
    public function history(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $history = XLocalRewardEvent::where('user_id', $user->id)
            ->latest('created_at')
            ->paginate(20);

        return response()->json($history);
    }
}
