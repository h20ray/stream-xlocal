<?php

namespace Modules\XPet\Services;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\Reward\Services\XLocalRewardSettings;
use Modules\XPet\Models\XPet;

class XPetQuestService
{
    public const TIER_WARMUP = 'warmup';

    public const TIER_GROOVE = 'groove';

    public const TIER_SUPERFAN = 'superfan';

    /** @var list<string> */
    public const VALID_TIERS = [
        self::TIER_WARMUP,
        self::TIER_GROOVE,
        self::TIER_SUPERFAN,
    ];

    public function __construct(
        private readonly XLocalRewardCurrencyService $currencyService,
        private readonly XLocalRewardSettings $rewardSettings
    ) {}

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
     * Build the 3 tiered daily listening milestone definitions.
     *
     * @return list<array{tier: string, target_seconds: int, reward_coins: int, reward_exp: int}>
     */
    public function getMilestoneDefinitions(): array
    {
        return [
            [
                'tier' => self::TIER_WARMUP,
                'target_seconds' => 180,
                'reward_coins' => 10,
                'reward_exp' => 20,
            ],
            [
                'tier' => self::TIER_GROOVE,
                'target_seconds' => 600,
                'reward_coins' => 15,
                'reward_exp' => 30,
            ],
            [
                'tier' => self::TIER_SUPERFAN,
                'target_seconds' => $this->getDailyListeningTargetSeconds(),
                'reward_coins' => $this->getDailyListeningRewardCoins(),
                'reward_exp' => $this->getDailyListeningRewardExp(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getDailyQuestStatus(int $userId): array
    {
        $now = now();

        return $this->computeDailyQuestStatus(
            $userId,
            $now->toDateString(),
            [$now->copy()->startOfDay(), $now->copy()->endOfDay()]
        );
    }

    /**
     * Claim a daily listening quest milestone (or the first claimable milestone when tier is omitted).
     *
     * @return array{
     *     success: bool,
     *     tier: string,
     *     coins_gained: int,
     *     coins_awarded: int,
     *     exp_gained: int,
     *     exp_awarded: int,
     *     leveled_up: bool,
     *     message: string
     * }
     */
    public function claimDailyQuest(int $userId, ?string $tier = null): array
    {
        if ($tier !== null && ! in_array($tier, self::VALID_TIERS, true)) {
            throw new \RuntimeException('Invalid daily quest tier.');
        }

        $now = now();
        $today = $now->toDateString();
        $todayRange = [$now->copy()->startOfDay(), $now->copy()->endOfDay()];

        return DB::transaction(function () use ($userId, $tier, $today, $todayRange): array {
            // Lock the pet row first so concurrent claims serialize.
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $status = $this->computeDailyQuestStatus($userId, $today, $todayRange);
            /** @var list<array{tier: string, target_seconds: int, reward_coins: int, reward_exp: int, is_completed: bool, is_claimed: bool, can_claim: bool}> $milestones */
            $milestones = $status['milestones'];

            $selected = null;
            if ($tier !== null) {
                foreach ($milestones as $milestone) {
                    if ($milestone['tier'] === $tier) {
                        $selected = $milestone;
                        break;
                    }
                }
            } else {
                foreach ($milestones as $milestone) {
                    if ($milestone['can_claim']) {
                        $selected = $milestone;
                        break;
                    }
                }

                if ($selected === null) {
                    $allClaimed = true;
                    foreach ($milestones as $milestone) {
                        if (! $milestone['is_claimed']) {
                            $allClaimed = false;
                            break;
                        }
                    }

                    if ($allClaimed) {
                        throw new \RuntimeException('Daily listening quest has already been claimed today.');
                    }

                    throw new \RuntimeException('Daily listening quest target has not been reached yet.');
                }
            }

            if ($selected === null || ! $selected['is_completed']) {
                throw new \RuntimeException('Daily listening quest target has not been reached yet.');
            }

            if ($selected['is_claimed']) {
                throw new \RuntimeException('Daily listening quest has already been claimed today.');
            }

            $selectedTier = $selected['tier'];
            $refId = $this->buildReferenceId($selectedTier, $userId, $today);
            $legacySuperfanRef = "xpet:quest:daily:{$userId}:{$today}";
            $coins = $selected['reward_coins'];
            $exp = $selected['reward_exp'];

            $refsToCheck = $selectedTier === self::TIER_SUPERFAN ? [$refId, $legacySuperfanRef] : [$refId];
            $alreadyClaimed = DB::table('xlocal_reward_events')
                ->where('user_id', $userId)
                ->whereIn('reference_id', $refsToCheck)
                ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
                ->exists();

            if ($alreadyClaimed) {
                throw new \RuntimeException('Daily listening quest has already been claimed today.');
            }

            $previousLevel = $pet->level;

            // 1. Credit coins via unified currency service (idempotent by reference id)
            $this->currencyService->credit(
                userId: $userId,
                amount: $coins,
                type: 'xpet_quest_reward',
                source: 'xpet_daily_listening_quest',
                referenceId: $refId,
                metadata: [
                    'quest' => 'daily_listening',
                    'tier' => $selectedTier,
                    'date' => $today,
                    'coins' => $coins,
                    'exp' => $exp,
                ]
            );

            // 2. Add EXP to pet
            $pet->total_exp += $exp;
            $pet->level = XPet::calculateLevel($pet->total_exp);
            $pet->save();

            return [
                'success' => true,
                'tier' => $selectedTier,
                'coins_gained' => $coins,
                'coins_awarded' => $coins,
                'exp_gained' => $exp,
                'exp_awarded' => $exp,
                'leveled_up' => $pet->level > $previousLevel,
                'message' => "Daily quest ({$selectedTier}) completed! Awarded {$coins} Coins and {$exp} Sonic EXP.",
            ];
        });
    }

    /**
     * @param  array{0: CarbonInterface, 1: CarbonInterface}  $todayRange
     * @return array<string, mixed>
     */
    private function computeDailyQuestStatus(int $userId, string $today, array $todayRange): array
    {
        $intervalSeconds = (int) $this->rewardSettings->get(
            'interval_seconds',
            config('xlocal_reward.reward_interval_seconds', 600)
        );

        $todayChunkCount = (int) DB::table('xlocal_reward_events')
            ->where('user_id', $userId)
            ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
            ->whereBetween('created_at', $todayRange)
            ->distinct()
            ->count('reference_id');

        $listenedSeconds = $todayChunkCount * $intervalSeconds;

        $definitions = $this->getMilestoneDefinitions();

        $refsToCheck = [
            "xpet:quest:daily:{$userId}:{$today}",
        ];
        foreach ($definitions as $def) {
            $refsToCheck[] = $this->buildReferenceId($def['tier'], $userId, $today);
        }

        $claimedRefs = DB::table('xlocal_reward_events')
            ->where('user_id', $userId)
            ->whereIn('reference_id', $refsToCheck)
            ->pluck('reference_id')
            ->all();

        $claimedSet = array_flip($claimedRefs);
        $legacySuperfanRef = "xpet:quest:daily:{$userId}:{$today}";

        $milestones = [];
        $claimableCount = 0;

        foreach ($definitions as $def) {
            $tier = $def['tier'];
            $refId = $this->buildReferenceId($tier, $userId, $today);
            $isCompleted = $listenedSeconds >= $def['target_seconds'];
            $isClaimed = isset($claimedSet[$refId])
                || ($tier === self::TIER_SUPERFAN && isset($claimedSet[$legacySuperfanRef]));
            $canClaim = $isCompleted && ! $isClaimed;

            if ($canClaim) {
                $claimableCount += 1;
            }

            $milestones[] = [
                'tier' => $tier,
                'target_seconds' => $def['target_seconds'],
                'reward_coins' => $def['reward_coins'],
                'reward_exp' => $def['reward_exp'],
                'is_completed' => $isCompleted,
                'is_claimed' => $isClaimed,
                'can_claim' => $canClaim,
            ];
        }

        $superfan = $milestones[count($milestones) - 1];
        $targetSeconds = $superfan['target_seconds'];
        $percentage = $targetSeconds > 0
            ? min(100.0, round(($listenedSeconds / $targetSeconds) * 100, 1))
            : 0.0;

        return [
            'target_seconds' => $targetSeconds,
            'listened_today_seconds' => $listenedSeconds,
            'progress_seconds' => $listenedSeconds,
            'progress_percentage' => $percentage,
            'percentage' => $percentage,
            'is_achieved' => $superfan['is_completed'],
            'is_completed' => $superfan['is_completed'],
            'is_claimed' => $superfan['is_claimed'],
            'can_claim' => $claimableCount > 0,
            'claimable_count' => $claimableCount,
            'reward_coins' => $superfan['reward_coins'],
            'reward_exp' => $superfan['reward_exp'],
            'milestones' => $milestones,
        ];
    }

    private function buildReferenceId(string $tier, int $userId, string $date): string
    {
        return "xpet:quest:daily:{$tier}:{$userId}:{$date}";
    }
}
