<?php

declare(strict_types=1);

namespace Modules\Reward\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;

class XLocalRewardAnalyticsService
{
    /**
     * Get quick summary metrics for gamification and rewards.
     *
     * @return array{
     *     active_sessions: int,
     *     total_sessions: int,
     *     total_hours: float,
     *     total_points: int,
     *     total_xp: int,
     *     total_coins: int,
     *     active_users: int,
     *     monthly_xp_goal: int,
     *     current_month_xp: int,
     *     monthly_progress_pct: float
     * }
     */
    public function getQuickStats(): array
    {
        $activeSessions = XLocalListeningSession::where('status', XLocalListeningSession::STATUS_ACTIVE)->count();
        $totalSessions = XLocalListeningSession::count();
        $totalEligibleSeconds = (int) XLocalListeningSession::sum('eligible_seconds');
        $totalHours = round($totalEligibleSeconds / 3600, 1);

        $totalPoints = (int) XLocalRewardEvent::where('currency', XLocalRewardEvent::CURRENCY_POINTS)->sum('amount');
        $totalXP = (int) XLocalRewardEvent::where('currency', XLocalRewardEvent::CURRENCY_XP)
            ->where('type', '!=', XLocalRewardEvent::TYPE_LEVEL_UP)
            ->sum('amount');
        $totalCoins = (int) XLocalRewardEvent::where('currency', XLocalRewardEvent::CURRENCY_COINS)->sum('amount');

        $activeUsers = User::whereHas('listeningSessions', function ($query) {
            $query->where('status', XLocalListeningSession::STATUS_ACTIVE)
                ->orWhere('last_heartbeat_at', '>=', Carbon::now()->subDays(7));
        })->count();

        // Calculate current month XP awarded vs target goal
        $startOfMonth = Carbon::now()->startOfMonth();
        $currentMonthXP = (int) XLocalRewardEvent::where('currency', XLocalRewardEvent::CURRENCY_XP)
            ->where('type', '!=', XLocalRewardEvent::TYPE_LEVEL_UP)
            ->where('created_at', '>=', $startOfMonth)
            ->sum('amount');

        $monthlyGoal = 25000;
        $progressPct = min(100.0, round(($currentMonthXP / $monthlyGoal) * 100, 1));

        return [
            'active_sessions' => $activeSessions,
            'total_sessions' => $totalSessions,
            'total_hours' => $totalHours,
            'total_points' => $totalPoints,
            'total_xp' => $totalXP,
            'total_coins' => $totalCoins,
            'active_users' => $activeUsers,
            'monthly_xp_goal' => $monthlyGoal,
            'current_month_xp' => $currentMonthXP,
            'monthly_progress_pct' => $progressPct,
        ];
    }

    /**
     * Get recent reward events for activity feeds.
     *
     * @return list<array{
     *     id: string,
     *     type: string,
     *     amount: int,
     *     currency: string,
     *     user_name: string,
     *     user_initials: string,
     *     time_ago: string,
     *     created_at: string
     * }>
     */
    public function getRecentActivity(int $limit = 8): array
    {
        $records = XLocalRewardEvent::with('user')
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(function (XLocalRewardEvent $event): array {
                /** @var User|null $user */
                $user = $event->user;
                $userName = $user !== null ? $user->name : "Listener #{$event->user_id}";

                $words = explode(' ', trim($userName));
                $initials = count($words) >= 2
                    ? mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1))
                    : mb_strtoupper(mb_substr($userName, 0, 2));

                return [
                    'id' => $event->id,
                    'type' => $event->type,
                    'amount' => (int) $event->amount,
                    'currency' => (string) $event->currency,
                    'user_name' => $userName,
                    'user_initials' => $initials !== '' ? $initials : 'US',
                    'time_ago' => $event->created_at->diffForHumans(),
                    'created_at' => $event->created_at->toIso8601String(),
                ];
            })
            ->all();

        return array_values($records);
    }
}
