<?php

namespace Modules\Reward\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserListeningStat;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalLevelProgressionService;

class XLocalRewardDashboardController extends Controller
{
    public function __construct(
        protected XLocalLevelProgressionService $progressionService
    ) {}

    /**
     * Render the dedicated Listener Rewards Hub (/rewards).
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $balance = XLocalUserRewardBalance::where('user_id', $user->id)->first()
            ?? new XLocalUserRewardBalance(['points' => 0, 'xp' => 0, 'level' => 1]);

        $stats = XLocalUserListeningStat::where('user_id', $user->id)->first()
            ?? new XLocalUserListeningStat([
                'total_seconds' => 0,
                'total_eligible_seconds' => 0,
                'total_sessions' => 0,
                'unique_stations_count' => 0,
                'current_streak_days' => 0,
            ]);

        $progression = $this->progressionService->calculateProgression($balance->xp);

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
            ?? new XLocalUserRewardBalance(['points' => 0, 'xp' => 0, 'level' => 1]);

        $stats = XLocalUserListeningStat::where('user_id', $user->id)->first()
            ?? new XLocalUserListeningStat([
                'total_seconds' => 0,
                'total_eligible_seconds' => 0,
                'total_sessions' => 0,
                'unique_stations_count' => 0,
                'current_streak_days' => 0,
            ]);

        $progression = $this->progressionService->calculateProgression($balance->xp);

        return response()->json([
            'points' => $balance->points,
            'xp' => $balance->xp,
            'level' => $progression['level'],
            'current_level_xp' => $progression['currentLevelXP'],
            'next_level_xp' => $progression['nextLevelXP'],
            'progress' => $progression['progress'],
            'total_eligible_seconds' => $stats->total_eligible_seconds,
            'current_streak_days' => $stats->current_streak_days,
        ]);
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
