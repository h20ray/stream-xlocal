<?php

namespace Modules\Reward\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserListeningStat;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\XPet\Services\XPetService;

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
     * update. Payouts are also capped by daily ceilings (points/XP via
     * `max_daily_eligible_seconds` and coins via `max_daily_listening_coins`).
     *
     * @return array{rewarded_chunks: int, points_awarded: int, xp_awarded: int, coins_awarded: int, new_level: int|null}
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
        $coinsPerChunk = (int) $this->settings->get(
            'coins_per_chunk',
            config('xlocal_reward.coins_per_chunk', 1)
        );
        $maxDailyEligibleSeconds = (int) $this->settings->get(
            'max_daily_eligible_seconds',
            config('xlocal_reward.max_daily_eligible_seconds', 28800)
        );
        $maxDailyListeningCoins = (int) $this->settings->get(
            'max_daily_listening_coins',
            config('xlocal_reward.max_daily_listening_coins', 20)
        );

        if ($session->eligible_seconds - $session->rewarded_seconds < $intervalSeconds) {
            return [
                'rewarded_chunks' => 0,
                'points_awarded' => 0,
                'xp_awarded' => 0,
                'coins_awarded' => 0,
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
                'coins_awarded' => 0,
                'new_level' => null,
            ];
        }

        $happyHourMultiplier = (int) $this->settings->get(
            'happy_hour_multiplier',
            config('xlocal_reward.happy_hour_multiplier', 2)
        );

        $chunksCount = 0;
        $pointsToAward = 0;
        $xpToAward = 0;
        $coinsToAward = 0;
        $newLevelResult = null;

        DB::transaction(function () use (
            $session,
            $user,
            $intervalSeconds,
            $minutesPerChunk,
            $pointsPerMinute,
            $xpPerMinute,
            $coinsPerChunk,
            $maxDailyEligibleSeconds,
            $maxDailyListeningCoins,
            $happyHourMultiplier,
            &$chunksCount,
            &$pointsToAward,
            &$xpToAward,
            &$coinsToAward,
            &$newLevelResult
        ) {
            // Lock the session row so two concurrent evaluations cannot both
            // read the same unrewarded_seconds and double-pay the same chunk.
            /** @var XLocalListeningSession $locked */
            $locked = XLocalListeningSession::whereKey($session->id)
                ->lockForUpdate()
                ->first() ?? $session;

            // Lock (or create) the user's balance row *before* computing today's
            // accrual ceilings. This serializes every evaluation for a user across
            // all of their sessions: two concurrent evaluations for different
            // sessions would otherwise both read todayEarned=0 and each award up to
            // the cap, letting spendable coins exceed the daily limit. The balance
            // row's user_id primary key is the single stable lock to contend on.
            $balance = $this->lockingBalance($user->id);

            // Enforce the daily accrual ceiling for Points/XP.
            // Count distinct rewarded chunk reference_ids so setting
            // `points_per_minute = 0` cannot bypass the daily ceiling.
            $today = Carbon::today();
            $todayRange = [$today->copy()->startOfDay(), $today->copy()->endOfDay()];

            $todayChunkCount = (int) DB::table('xlocal_reward_events')
                ->where('user_id', $user->id)
                ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
                ->whereBetween('created_at', $todayRange)
                ->distinct()
                ->count('reference_id');
            $secondsFromChunks = $todayChunkCount * $intervalSeconds;

            $todayPaidPoints = (int) DB::table('xlocal_reward_events')
                ->where('user_id', $user->id)
                ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
                ->where('currency', XLocalRewardEvent::CURRENCY_POINTS)
                ->whereBetween('created_at', $todayRange)
                ->sum('amount');
            $secondsFromPoints = $pointsPerMinute > 0
                ? (int) round($todayPaidPoints / $pointsPerMinute) * 60
                : 0;

            $secondsPaidToday = max($secondsFromChunks, $secondsFromPoints);
            $remainingToday = max(0, $maxDailyEligibleSeconds - $secondsPaidToday);

            // Enforce the daily coin accrual ceiling
            $todayEarnedCoins = (int) DB::table('xlocal_reward_events')
                ->where('user_id', $user->id)
                ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
                ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
                ->whereBetween('created_at', $todayRange)
                ->sum('amount');
            $remainingCoinsToday = max(0, $maxDailyListeningCoins - $todayEarnedCoins);

            $unrewardedSeconds = $locked->eligible_seconds - $locked->rewarded_seconds;
            $chunksCount = (int) floor($unrewardedSeconds / $intervalSeconds);
            $chunksCount = min($chunksCount, (int) floor($remainingToday / $intervalSeconds));

            if ($chunksCount <= 0) {
                return;
            }

            $pointsPerChunk = $minutesPerChunk * $pointsPerMinute;
            $xpPerChunk = $minutesPerChunk * $xpPerMinute;

            $startChunkIndex = (int) floor($locked->rewarded_seconds / $intervalSeconds);
            $startAt = $locked->started_at->addSeconds($locked->rewarded_seconds);

            for ($i = 0; $i < $chunksCount; $i++) {
                $chunkIndex = $startChunkIndex + $i;
                $referenceId = "{$locked->id}:chunk:{$chunkIndex}";

                // 1. Points Ledger Event (Idempotent insertOrIgnore; credit balance only if inserted)
                $insertedPoints = DB::table('xlocal_reward_events')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                    'amount' => $pointsPerChunk,
                    'currency' => XLocalRewardEvent::CURRENCY_POINTS,
                    'source' => 'listening_session',
                    'reference_id' => $referenceId,
                    'metadata' => json_encode(['session_id' => $locked->id, 'station_id' => $locked->station_id]),
                    'created_at' => now(),
                ]);
                if ($insertedPoints > 0) {
                    $pointsToAward += $pointsPerChunk;
                }

                // 2. XP Ledger Event (Idempotent insertOrIgnore; credit balance only if inserted)
                $insertedXp = DB::table('xlocal_reward_events')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                    'amount' => $xpPerChunk,
                    'currency' => XLocalRewardEvent::CURRENCY_XP,
                    'source' => 'listening_session',
                    'reference_id' => $referenceId,
                    'metadata' => json_encode(['session_id' => $locked->id, 'station_id' => $locked->station_id]),
                    'created_at' => now(),
                ]);
                if ($insertedXp > 0) {
                    $xpToAward += $xpPerChunk;
                }

                // 3. Coins Ledger Event (Idempotent insertOrIgnore if daily limit allows)
                // Compute the multiplier per-chunk so a batch that straddles a
                // happy-hour boundary (e.g. 21:59 - 22:01) awards each chunk at the
                // multiplier active for that chunk's time.
                $isHappy = $this->isHappyHour($startAt->addSeconds($intervalSeconds * $i));
                $effectiveCoinsPerChunk = max(0, $coinsPerChunk * ($isHappy ? max(1, $happyHourMultiplier) : 1));

                $coinsForChunk = min($effectiveCoinsPerChunk, $remainingCoinsToday);
                if ($coinsForChunk > 0) {
                    $insertedCoins = DB::table('xlocal_reward_events')->insertOrIgnore([
                        'id' => (string) Str::uuid(),
                        'user_id' => $user->id,
                        'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                        'amount' => $coinsForChunk,
                        'currency' => XLocalRewardEvent::CURRENCY_COINS,
                        'source' => 'listening_session',
                        'reference_id' => $referenceId,
                        'metadata' => json_encode([
                            'session_id' => $locked->id,
                            'station_id' => $locked->station_id,
                            'happy_hour' => $isHappy,
                            'multiplier' => $isHappy ? $happyHourMultiplier : 1,
                        ]),
                        'created_at' => now(),
                    ]);
                    if ($insertedCoins > 0) {
                        $remainingCoinsToday -= $coinsForChunk;
                        $coinsToAward += $coinsForChunk;
                    }
                }
            }

            // Update session rewarded_seconds
            $locked->increment('rewarded_seconds', $chunksCount * $intervalSeconds);

            // $balance was locked for update at the top of the transaction, so the
            // read-modify-write below is already serialized against concurrent
            // evaluations (see the lock comment above).
            $oldLevel = $balance->level;
            $newPoints = $balance->points + $pointsToAward;
            $newXP = $balance->xp + $xpToAward;
            $newCoins = $balance->coins + $coinsToAward;

            $progression = $this->progressionService->calculateProgression($newXP);
            $newLevel = $progression['level'];

            $balance->update([
                'points' => $newPoints,
                'xp' => $newXP,
                'level' => $newLevel,
                'coins' => $newCoins,
            ]);

            if ($newLevel > $oldLevel) {
                $newLevelResult = $newLevel;

                // Create Level Up Event idempotently so admin XP/level adjustments
                // cannot trigger a unique-key rollback if the user re-crosses a level.
                DB::table('xlocal_reward_events')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'type' => XLocalRewardEvent::TYPE_LEVEL_UP,
                    'amount' => $newLevel,
                    'currency' => XLocalRewardEvent::CURRENCY_XP,
                    'source' => 'level_progression',
                    'reference_id' => "level_up:{$user->id}:{$newLevel}",
                    'metadata' => json_encode(['old_level' => $oldLevel, 'new_level' => $newLevel]),
                    'created_at' => now(),
                ]);
            }

            // Update Listening Stats & Streak
            $this->updateUserStats($user, $chunksCount * $intervalSeconds, $locked->station_id);
        });

        // Advance xPet daily listening streak & organic evolution when a listening chunk is awarded.
        if ($chunksCount > 0 && app()->bound(XPetService::class)) {
            try {
                /** @var XPetService $xpetService */
                $xpetService = app(XPetService::class);
                if ($xpetService->isEnabled()) {
                    $xpetService->recordListeningDay($user->id);
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to record xPet listening day after reward payout.', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // The profile summary shell is cached; drop it so the header/sidebar
        // coin/level/points capsule reflects freshly earned rewards immediately.
        Cache::forget("profile.summary.{$user->id}");

        return [
            'rewarded_chunks' => $chunksCount,
            'points_awarded' => $pointsToAward,
            'xp_awarded' => $xpToAward,
            'coins_awarded' => $coinsToAward,
            'new_level' => $newLevelResult,
        ];
    }

    /**
     * Check if peak listening time (Happy Hour) is currently active.
     *
     * Accepts any CarbonInterface so both the mutable Carbon default and the
     * CarbonImmutable returned by the model's `datetime` cast work here.
     */
    public function isHappyHour(?CarbonInterface $time = null): bool
    {
        $enabled = filter_var(
            $this->settings->get('happy_hour_enabled', config('xlocal_reward.happy_hour_enabled', true)),
            FILTER_VALIDATE_BOOLEAN
        );

        if (! $enabled) {
            return false;
        }

        $time ??= Carbon::now();
        $startStr = (string) $this->settings->get('happy_hour_start', config('xlocal_reward.happy_hour_start', '19:00'));
        $endStr = (string) $this->settings->get('happy_hour_end', config('xlocal_reward.happy_hour_end', '22:00'));

        $currentTimeStr = $time->format('H:i');

        if ($startStr <= $endStr) {
            return $currentTimeStr >= $startStr && $currentTimeStr <= $endStr;
        }

        // Overnight range (e.g. 22:00 - 04:00)
        return $currentTimeStr >= $startStr || $currentTimeStr <= $endStr;
    }

    /**
     * Lock (or create) the user's balance row for an update.
     *
     * `lockForUpdate()->firstOrCreate()` on a user with no balance row yet can
     * race: two concurrent requests both SELECT a miss, both try to INSERT, and
     * one hits the `user_id` primary-key duplicate. Catch that and re-fetch the
     * row the other request just created.
     */
    protected function lockingBalance(int $userId): XLocalUserRewardBalance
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
