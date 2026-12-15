<?php

namespace Modules\Reward\Services;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalUserListeningStat;
use Modules\Reward\Models\XLocalUserRewardBalance;

class XLocalListeningStatsService
{
    public function __construct(
        protected XLocalRewardSettings $settings
    ) {}

    /**
     * Lock (or create) the user's balance row for an update.
     *
     * `lockForUpdate()->firstOrCreate()` on a user with no balance row yet can
     * race: two concurrent requests both SELECT a miss, both try to INSERT, and
     * one hits the `user_id` primary-key duplicate. Catch that and re-fetch the
     * row the other request just created.
     */
    public function lockingBalance(int $userId): XLocalUserRewardBalance
    {
        try {
            return XLocalUserRewardBalance::where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrCreate(
                    ['user_id' => $userId],
                    ['points' => 0, 'xp' => 0, 'level' => 1, 'coins' => 0]
                );
        } catch (QueryException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return XLocalUserRewardBalance::where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();
        }
    }

    /**
     * Update user listening statistics and daily streak.
     */
    public function updateUserStats(User $user, int $addedEligibleSeconds, int $stationId): void
    {
        $stats = XLocalUserListeningStat::where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'total_seconds' => 0,
                    'total_eligible_seconds' => 0,
                    'total_sessions' => 0,
                    'unique_stations_count' => 0,
                    'current_streak_days' => 0,
                    'last_qualifying_date' => null,
                    'last_listened_at' => null,
                ]
            );

        $today = Carbon::today();
        $minStreakSeconds = (int) $this->settings->get(
            'min_streak_seconds',
            config('xlocal_reward.min_streak_qualifying_seconds', 600)
        );
        $newEligibleTotal = $stats->total_eligible_seconds + $addedEligibleSeconds;

        $streakDays = $stats->current_streak_days;
        $lastQualifying = $stats->last_qualifying_date;

        // Compute today's rewarded seconds (rather than lifetime total) so daily
        // streak qualification requires hitting min_streak_seconds *today*.
        $todayEligibleSeconds = (int) XLocalListeningSession::where('user_id', $user->id)
            ->where(function ($query) use ($today): void {
                $query->whereDate('started_at', $today)
                    ->orWhereDate('last_heartbeat_at', $today);
            })
            ->sum('rewarded_seconds');

        // Check if qualifying daily streak condition met today
        if ($addedEligibleSeconds >= $minStreakSeconds || $todayEligibleSeconds >= $minStreakSeconds) {
            if ($lastQualifying === null) {
                $streakDays = 1;
                $lastQualifying = $today;
            } elseif ($lastQualifying->isYesterday()) {
                $streakDays += 1;
                $lastQualifying = $today;
            } elseif (! $lastQualifying->isToday()) {
                // Streak broken, reset to 1
                $streakDays = 1;
                $lastQualifying = $today;
            }
        }

        // Count unique stations
        $uniqueCount = XLocalListeningSession::where('user_id', $user->id)
            ->distinct('station_id')
            ->count('station_id');

        $stats->update([
            'total_eligible_seconds' => $newEligibleTotal,
            'total_seconds' => $stats->total_seconds + $addedEligibleSeconds,
            'unique_stations_count' => $uniqueCount,
            'current_streak_days' => $streakDays,
            'last_qualifying_date' => $lastQualifying,
            'last_listened_at' => now(),
        ]);
    }
}
