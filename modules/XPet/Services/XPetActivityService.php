<?php

namespace Modules\XPet\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;

class XPetActivityService
{
    public function __construct(
        private readonly XLocalRewardCurrencyService $currencyService,
        private readonly XPetGrowthService $growthService,
        private readonly XPetQuestService $questService
    ) {}

    /**
     * Compute mood with gentle decay if last interaction was more than 1 day ago (floor 30).
     */
    public function getEffectiveMood(XPet $pet): int
    {
        $mood = (int) ($pet->mood ?? 80);

        if ($pet->last_interaction_at !== null) {
            $daysSince = (int) Carbon::parse($pet->last_interaction_at)
                ->startOfDay()
                ->diffInDays(now()->startOfDay());

            if ($daysSince > 1) {
                $mood = max(30, $mood - (($daysSince - 1) * 10));
            }
        }

        return min(100, max(0, $mood));
    }

    /**
     * Advance streak when a user listens to a radio station today.
     * Evaluates organic evolution and streak bonuses.
     *
     * @return array<string, mixed>
     */
    public function recordListeningDay(XPet $existingPet, int $userId, ?string $date = null): array
    {
        if ($date !== null && Carbon::parse($date)->toDateString() !== now()->toDateString()) {
            throw new \RuntimeException('Listening day must be recorded for today only.');
        }

        $dateCarbon = $date ? Carbon::parse($date) : now();
        $todayDate = $dateCarbon->toDateString();

        if ($existingPet->last_listening_date && Carbon::parse($existingPet->last_listening_date)->toDateString() === $todayDate) {
            return [
                'already_recorded' => true,
                'exp_gained' => 0,
                'coins_gained' => 0,
                'leveled_up' => false,
                'evolved' => false,
                'evolution' => null,
                'current_streak' => (int) $existingPet->current_streak,
                'from_stage' => null,
                'to_stage' => null,
                'unlocked_skin' => null,
                'bonus_exp' => 0,
                'bonus_coins' => 0,
                'evolved_at' => null,
                'pending_evolution' => $existingPet->pending_evolution,
            ];
        }

        $previousLevel = 1;
        $expGained = 0;
        $coinsGained = 0;
        $evolutionResult = null;
        $currentStreak = 0;
        $newLevel = 1;
        $pendingEvolution = null;

        DB::transaction(function () use (
            $userId,
            $dateCarbon,
            $todayDate,
            &$previousLevel,
            &$expGained,
            &$coinsGained,
            &$evolutionResult,
            &$currentStreak,
            &$newLevel,
            &$pendingEvolution
        ): void {
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $sameDay = $pet->last_listening_date && Carbon::parse($pet->last_listening_date)->toDateString() === $todayDate;
            $previousLevel = $pet->level;

            if (! $sameDay) {
                if (! $pet->last_listening_date) {
                    $pet->current_streak = 1;
                } else {
                    $lastDate = Carbon::parse($pet->last_listening_date)->startOfDay();
                    $diffDays = (int) $lastDate->diffInDays($dateCarbon->copy()->startOfDay());

                    if ($diffDays <= 2) {
                        $pet->current_streak += 1;
                    } else {
                        $pet->current_streak = 1;
                    }
                }

                $pet->longest_streak = max($pet->longest_streak, $pet->current_streak);
                $pet->last_listening_date = $todayDate;

                $expGained = $this->questService->getDailyListeningRewardExp();
                $baseCoins = $this->questService->getDailyListeningRewardCoins();
                $levelCoinBonus = max(0, $pet->level - 1);
                $coinsGained = $baseCoins + $levelCoinBonus;

                if ($pet->current_streak > 0 && $pet->current_streak % 7 === 0) {
                    $coinsGained += 100;
                }

                if ($pet->current_streak > 0 && $pet->current_streak % 5 === 0) {
                    $expGained += 100;
                }

                if ($coinsGained > 0) {
                    $refId = "xpet:streak:bonus:{$userId}:{$todayDate}";
                    $this->currencyService->credit(
                        userId: $userId,
                        amount: $coinsGained,
                        type: 'xpet_level_bonus',
                        source: 'xpet_daily_listening_streak',
                        referenceId: $refId,
                        metadata: ['streak' => $pet->current_streak, 'coins' => $coinsGained]
                    );
                }

                if ($expGained > 0) {
                    $pet->total_exp += $expGained;
                }
                $pet->level = XPet::calculateLevel($pet->total_exp);
                $pet->save();

                $evolutionResult = $this->growthService->checkDailyEvolution($pet, $expGained, $coinsGained);
            }

            $currentStreak = $pet->current_streak;
            $newLevel = $pet->level;
            $pendingEvolution = $pet->pending_evolution;
        });

        $evolved = $evolutionResult !== null && $evolutionResult['evolved'];

        return [
            'already_recorded' => false,
            'exp_gained' => $expGained,
            'coins_gained' => $coinsGained,
            'leveled_up' => $newLevel > $previousLevel,
            'evolved' => $evolved,
            'evolution' => $evolutionResult,
            'current_streak' => $currentStreak,
            'from_stage' => $evolved ? $evolutionResult['previous_stage'] : null,
            'to_stage' => $evolved ? $evolutionResult['new_stage'] : null,
            'unlocked_skin' => $evolved ? $evolutionResult['new_skin'] : null,
            'bonus_exp' => $evolved ? ($pendingEvolution['bonus_exp'] ?? $expGained) : 0,
            'bonus_coins' => $evolved ? ($pendingEvolution['bonus_coins'] ?? $coinsGained) : 0,
            'evolved_at' => $evolved ? ($pendingEvolution['evolved_at'] ?? null) : null,
            'pending_evolution' => $pendingEvolution,
        ];
    }

    /**
     * Interactive pat/petting with companion.
     * Up to 3 rewarded pats per day: Pat 1 = +5 Coins + +10 EXP; Pat 2 = +5 EXP; Pat 3 = +5 EXP; Pat 4+ = cosmetic.
     *
     * @return array<string, mixed>
     */
    public function interact(int $userId, int $maxRewardedPats): array
    {
        $expGained = 0;
        $coinsGained = 0;
        $leveledUp = false;
        $newMood = 80;
        $interactionCount = 0;
        $quote = 'Vibing to the rhythm with you! 🎧';
        $today = now()->toDateString();

        DB::transaction(function () use (
            $userId,
            $today,
            &$expGained,
            &$coinsGained,
            &$leveledUp,
            &$newMood,
            &$interactionCount,
            &$quote
        ): void {
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $previousLevel = $pet->level;
            $baseMood = $this->getEffectiveMood($pet);
            $isToday = $pet->last_interaction_at !== null && Carbon::parse($pet->last_interaction_at)->isToday();
            $interactionCount = ($isToday ? (int) $pet->interaction_count_today : 0) + 1;

            if ($interactionCount === 1) {
                $expGained = (int) config('xpet.daily_interaction_exp', 10);
                $coinsGained = 5;

                $refId = "xpet:interact:{$userId}:{$today}:1";
                $this->currencyService->credit(
                    userId: $userId,
                    amount: $coinsGained,
                    type: 'xpet_interaction_bonus',
                    source: 'xpet_daily_pat',
                    referenceId: $refId,
                    metadata: ['pat' => 1, 'date' => $today]
                );
            } elseif ($interactionCount === 2 || $interactionCount === 3) {
                $expGained = 5;
            }

            if ($expGained > 0) {
                $pet->total_exp += $expGained;
                $pet->level = XPet::calculateLevel($pet->total_exp);
            }

            $newMood = min(100, $baseMood + 10);
            $pet->mood = $newMood;
            $pet->interaction_count_today = min(255, $interactionCount);
            $pet->last_interaction_at = now();
            $pet->save();

            $leveledUp = $pet->level > $previousLevel;
            $quote = $pet->custom_bubble ?: 'Vibing to the rhythm with you! 🎧';
        });

        return [
            'exp_gained' => $expGained,
            'coins_gained' => $coinsGained,
            'leveled_up' => $leveledUp,
            'mood' => $newMood,
            'interaction_count_today' => $interactionCount,
            'max_rewarded_pats' => $maxRewardedPats,
            'can_interact_today' => $interactionCount < $maxRewardedPats,
            'quote' => $quote,
        ];
    }
}
