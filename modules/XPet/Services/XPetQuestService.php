<?php

namespace Modules\XPet\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;

class XPetQuestService
{
    public function __construct(private readonly XLocalRewardCurrencyService $currencyService) {}

    public function getDailyListeningTargetSeconds(): int
    {
        $custom = Setting::get('xpet_daily_listening_target_seconds');
        if ($custom !== null && is_numeric($custom) && (int) $custom > 0) {
            return (int) $custom;
        }

        return (int) config('xpet.daily_listening_target_seconds', 1200);
    }

    public function getDailyListeningRewardCoins(): int
    {
        $custom = Setting::get('xpet_daily_listening_reward_coins');
        if ($custom !== null && is_numeric($custom) && (int) $custom > 0) {
            return (int) $custom;
        }

        return (int) config('xpet.daily_listening_reward_coins', 25);
    }

    public function getDailyListeningRewardExp(): int
    {
        $custom = Setting::get('xpet_daily_listening_reward_exp');
        if ($custom !== null && is_numeric($custom) && (int) $custom > 0) {
            return (int) $custom;
        }

        return (int) config('xpet.daily_listening_reward_exp', 50);
    }

    /**
     * @return array{target_seconds: int, listened_today_seconds: int, progress_percentage: float, is_achieved: bool, is_claimed: bool, reward_coins: int, reward_exp: int}
     */
    public function getDailyQuestStatus(int $userId): array
    {
        $targetSeconds = $this->getDailyListeningTargetSeconds();
        $rewardCoins = $this->getDailyListeningRewardCoins();
        $rewardExp = $this->getDailyListeningRewardExp();

        $today = now()->toDateString();

        // Calculate user listening seconds today from listening sessions
        $listenedSeconds = (int) XLocalListeningSession::query()
            ->where('user_id', $userId)
            ->whereDate('started_at', $today)
            ->sum('rewarded_seconds');

        $progress = $targetSeconds > 0 ? min(100.0, round(($listenedSeconds / $targetSeconds) * 100, 1)) : 0.0;
        $isAchieved = $listenedSeconds >= $targetSeconds;

        $refId = "xpet:quest:daily:{$userId}:{$today}";
        $isClaimed = DB::table('xlocal_reward_events')
            ->where('user_id', $userId)
            ->where('reference_id', $refId)
            ->exists();

        return [
            'target_seconds' => $targetSeconds,
            'listened_today_seconds' => $listenedSeconds,
            'progress_percentage' => $progress,
            'is_achieved' => $isAchieved,
            'is_claimed' => $isClaimed,
            'reward_coins' => $rewardCoins,
            'reward_exp' => $rewardExp,
        ];
    }

    /**
     * Claim daily listening quest reward.
     *
     * @return array{success: bool, coins_awarded: int, exp_awarded: int, message: string}
     */
    public function claimDailyQuest(int $userId): array
    {
        $status = $this->getDailyQuestStatus($userId);

        if (! $status['is_achieved']) {
            throw new \RuntimeException('Daily listening quest target has not been reached yet.');
        }

        if ($status['is_claimed']) {
            throw new \RuntimeException('Daily listening quest has already been claimed today.');
        }

        $today = now()->toDateString();
        $refId = "xpet:quest:daily:{$userId}:{$today}";
        $coins = $status['reward_coins'];
        $exp = $status['reward_exp'];

        return DB::transaction(function () use ($userId, $today, $refId, $coins, $exp) {
            // Lock the pet row first so concurrent claims serialize: the second
            // claim blocks here and, once the first commits, sees the ledger row
            // in its consistent snapshot below.
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $alreadyClaimed = DB::table('xlocal_reward_events')
                ->where('user_id', $userId)
                ->where('reference_id', $refId)
                ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
                ->exists();

            if ($alreadyClaimed) {
                throw new \RuntimeException('Daily listening quest has already been claimed today.');
            }

            // 1. Credit coins via unified currency service (idempotent by reference id)
            $this->currencyService->credit(
                userId: $userId,
                amount: $coins,
                type: 'xpet_quest_reward',
                source: 'xpet_daily_listening_quest',
                referenceId: $refId,
                metadata: ['quest' => 'daily_listening', 'date' => $today, 'coins' => $coins, 'exp' => $exp]
            );

            // 2. Add EXP to pet
            $pet->total_exp += $exp;
            $pet->level = XPet::calculateLevel($pet->total_exp);
            $pet->save();

            return [
                'success' => true,
                'coins_awarded' => $coins,
                'exp_awarded' => $exp,
                'message' => "Daily quest completed! Awarded {$coins} Coins and {$exp} Sonic EXP.",
            ];
        });
    }
}
