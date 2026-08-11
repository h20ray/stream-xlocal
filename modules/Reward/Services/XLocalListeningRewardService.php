<?php

namespace Modules\Reward\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserListeningStat;
use Modules\Reward\Models\XLocalUserRewardBalance;

class XLocalListeningRewardService
{
    public function __construct(
        protected XLocalLevelProgressionService $progressionService,
        protected XLocalRewardSettings $settings
    ) {}

    /**
     * Evaluate and process eligible listening rewards for a session.
     *
     * Runs inside a transaction that locks the session and balance rows so two
     * concurrent evaluations cannot both read the same projection and lose an
     * update. Payouts are also capped by a daily ceiling (see
     * `max_daily_eligible_seconds`) so scripted 24/7 heartbeats cannot farm more
     * than a day's worth of eligible time.
     *
     * @return array{rewarded_chunks: int, points_awarded: int, xp_awarded: int, new_level: int|null}
     */
    public function evaluateAndAward(XLocalListeningSession $session): array
    {
        $intervalSeconds = (int) $this->settings->get(
            'interval_seconds',
            config('xlocal_reward.reward_interval_seconds', 600)
        );
        $pointsPerMinute = (int) $this->settings->get(
            'points_per_minute',
            config('xlocal_reward.points_per_minute', 1)
        );
        $xpPerMinute = (int) $this->settings->get(
            'xp_per_minute',
            config('xlocal_reward.xp_per_minute', 1)
        );
        $maxDailyEligibleSeconds = (int) config('xlocal_reward.max_daily_eligible_seconds', 28800);

        if ($session->eligible_seconds - $session->rewarded_seconds < $intervalSeconds) {
            return [
                'rewarded_chunks' => 0,
                'points_awarded' => 0,
                'xp_awarded' => 0,
                'new_level' => null,
            ];
        }

        $minutesPerChunk = (int) ($intervalSeconds / 60);

        /** @var User|null $user */
        $user = User::find($session->user_id);
        if (! $user) {
            return [
                'rewarded_chunks' => 0,
                'points_awarded' => 0,
                'xp_awarded' => 0,
                'new_level' => null,
            ];
        }

        $chunksCount = 0;
        $pointsToAward = 0;
        $xpToAward = 0;
        $newLevelResult = null;

        DB::transaction(function () use (
            $session,
            $user,
            $intervalSeconds,
            $minutesPerChunk,
            $pointsPerMinute,
            $xpPerMinute,
            $maxDailyEligibleSeconds,
            &$chunksCount,
            &$pointsToAward,
            &$xpToAward,
            &$newLevelResult
        ) {
            // Lock the session row so two concurrent evaluations cannot both
            // read the same unrewarded_seconds and double-pay the same chunk.
            /** @var XLocalListeningSession $locked */
            $locked = XLocalListeningSession::whereKey($session->id)
                ->lockForUpdate()
                ->first() ?? $session;

            // Enforce the daily accrual ceiling, derived from today's already-paid
            // points so it survives across sessions. Chunks that would exceed the
            // cap are simply not paid (they are not recorded, so they never
            // double-pay either).
            $today = Carbon::today();
            $todayPaidPoints = (int) DB::table('xlocal_reward_events')
                ->where('user_id', $user->id)
                ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
                ->where('currency', XLocalRewardEvent::CURRENCY_POINTS)
                ->whereBetween('created_at', [$today->copy()->startOfDay(), $today->copy()->endOfDay()])
                ->sum('amount');
            $secondsPaidToday = $pointsPerMinute > 0
                ? (int) round($todayPaidPoints / $pointsPerMinute) * 60
                : 0;
            $remainingToday = max(0, $maxDailyEligibleSeconds - $secondsPaidToday);

            $unrewardedSeconds = $locked->eligible_seconds - $locked->rewarded_seconds;
            $chunksCount = (int) floor($unrewardedSeconds / $intervalSeconds);
            $chunksCount = min($chunksCount, (int) floor($remainingToday / $intervalSeconds));

            if ($chunksCount <= 0) {
                return;
            }

            $pointsToAward = $chunksCount * $minutesPerChunk * $pointsPerMinute;
            $xpToAward = $chunksCount * $minutesPerChunk * $xpPerMinute;

            $startChunkIndex = (int) floor($locked->rewarded_seconds / $intervalSeconds);

            for ($i = 0; $i < $chunksCount; $i++) {
                $chunkIndex = $startChunkIndex + $i;
                $referenceId = "{$locked->id}:chunk:{$chunkIndex}";

                // 1. Points Ledger Event (Idempotent insertOrIgnore)
                DB::table('xlocal_reward_events')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                    'amount' => $minutesPerChunk * $pointsPerMinute,
                    'currency' => XLocalRewardEvent::CURRENCY_POINTS,
                    'source' => 'listening_session',
                    'reference_id' => $referenceId,
                    'metadata' => json_encode(['session_id' => $locked->id, 'station_id' => $locked->station_id]),
                    'created_at' => now(),
                ]);

                // 2. XP Ledger Event (Idempotent insertOrIgnore)
                DB::table('xlocal_reward_events')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                    'amount' => $minutesPerChunk * $xpPerMinute,
                    'currency' => XLocalRewardEvent::CURRENCY_XP,
                    'source' => 'listening_session',
                    'reference_id' => $referenceId,
                    'metadata' => json_encode(['session_id' => $locked->id, 'station_id' => $locked->station_id]),
                    'created_at' => now(),
                ]);
            }

            // Update session rewarded_seconds
            $locked->increment('rewarded_seconds', $chunksCount * $intervalSeconds);

            // Update user balance projection (locked so concurrent evaluations
            // serialize their read-modify-write instead of losing an update).
            $balance = XLocalUserRewardBalance::where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrCreate(
                    ['user_id' => $user->id],
                    ['points' => 0, 'xp' => 0, 'level' => 1]
                );

            $oldLevel = $balance->level;
            $newPoints = $balance->points + $pointsToAward;
            $newXP = $balance->xp + $xpToAward;

            $progression = $this->progressionService->calculateProgression($newXP);
            $newLevel = $progression['level'];

            $balance->update([
                'points' => $newPoints,
                'xp' => $newXP,
                'level' => $newLevel,
            ]);

            if ($newLevel > $oldLevel) {
                $newLevelResult = $newLevel;

                // Create Level Up Event
                XLocalRewardEvent::create([
                    'user_id' => $user->id,
                    'type' => XLocalRewardEvent::TYPE_LEVEL_UP,
                    'amount' => $newLevel,
                    'currency' => XLocalRewardEvent::CURRENCY_XP,
                    'source' => 'level_progression',
                    'reference_id' => "level_up:{$user->id}:{$newLevel}",
                    'metadata' => ['old_level' => $oldLevel, 'new_level' => $newLevel],
                ]);
            }

            // Update Listening Stats & Streak
            $this->updateUserStats($user, $chunksCount * $intervalSeconds, $locked->station_id);
        });

        return [
            'rewarded_chunks' => $chunksCount,
            'points_awarded' => $pointsToAward,
            'xp_awarded' => $xpToAward,
            'new_level' => $newLevelResult,
        ];
    }

    /**
     * Update user listening statistics and daily streak.
     */
    protected function updateUserStats(User $user, int $addedEligibleSeconds, int $stationId): void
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

        // Check if qualifying daily streak condition met today
        if ($addedEligibleSeconds >= $minStreakSeconds || $newEligibleTotal >= $minStreakSeconds) {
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
