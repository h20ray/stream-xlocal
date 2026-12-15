<?php

namespace Modules\XPet\Services;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;

class XPetGachaService
{
    public function __construct(
        private readonly XLocalRewardCurrencyService $currencyService,
        private readonly XPetItemService $itemService,
        private readonly XPetGrowthService $growthService,
        private readonly XPetGachaConfigResolver $configResolver,
        private readonly XPetGachaDuplicateService $duplicateService
    ) {}

    public function getGachaBoxPrice(string $rarity): int
    {
        return $this->configResolver->getGachaBoxPrice($rarity);
    }

    public function getGachaRefundAmount(string $rarity): int
    {
        return $this->configResolver->getGachaRefundAmount($rarity);
    }

    /**
     * @return array<string, int>
     */
    public function getPityThresholds(): array
    {
        return $this->configResolver->getPityThresholds();
    }

    /**
     * @param  array<string, mixed>|null  $rawPity
     * @return array<string, int>
     */
    public function normalizePity(?array $rawPity): array
    {
        return $this->configResolver->normalizePity($rawPity);
    }

    /**
     * @return array<string, mixed>
     */
    public function getGachaConfig(?XPet $pet = null): array
    {
        return $this->configResolver->getGachaConfig($pet);
    }

    /**
     * Roll 1 or 5 Adoption Gacha boxes. Debits unified coins atomically, tracks pity,
     * and records or auto-sells duplicate copies.
     *
     * @return array<string, mixed>
     */
    public function rollGachaCat(int $userId, string $rarity, int $count = 1, bool $autoSellDuplicates = false): array
    {
        $rarity = strtolower($rarity);
        $count = $count === 5 ? 5 : 1;
        $unitPrice = $this->configResolver->getGachaBoxPrice($rarity);
        $totalCost = $unitPrice * $count;
        $thresholds = $this->configResolver->getPityThresholds();

        // Ensure the XPet row exists before entering DB::transaction() so all
        // transactions share the xpets -> xlocal_user_reward_balances lock order.
        $this->ensurePetExists($userId);

        return DB::transaction(function () use ($userId, $rarity, $count, $totalCost, $autoSellDuplicates, $thresholds): array {
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $refId = 'xpet:gacha:roll:'.Str::uuid();

            // Atomically debit user's shared coin wallet after locking xpets
            $this->currencyService->debit(
                userId: $userId,
                amount: $totalCost,
                type: 'xpet_gacha_roll',
                source: 'xpet_adoption',
                referenceId: $refId,
                metadata: [
                    'rarity' => $rarity,
                    'count' => $count,
                    'total_cost' => $totalCost,
                    'auto_sell_duplicates' => $autoSellDuplicates,
                ]
            );

            $unlocked = (array) ($pet->unlocked_skins ?? ['Cat']);
            $duplicates = (array) ($pet->gacha_duplicates ?? []);
            $pity = $this->configResolver->normalizePity($pet->gacha_pity);
            $hasPityTrack = $this->configResolver->isPityTier($rarity);
            $drawerRank = $this->configResolver->getRarityRank($rarity);

            $results = [];
            $coinsRefundedTotal = 0;
            $anyPityTriggered = false;

            for ($i = 0; $i < $count; $i++) {
                $rollPityTriggered = false;

                if ($hasPityTrack) {
                    $pity[$rarity] += 1;
                    if ($pity[$rarity] >= $thresholds[$rarity]) {
                        $rollPityTriggered = true;
                        $anyPityTriggered = true;
                        $rolledSkin = $this->pickGuaranteedRaritySkin($rarity);
                        $actualRarity = $this->itemService->getSkinRarity($rolledSkin);
                        $pity[$rarity] = 0;
                    } else {
                        $rolledSkin = $this->pickWeightedSkinByRarity($rarity);
                        $actualRarity = $this->itemService->getSkinRarity($rolledSkin);
                        $actualRank = $this->configResolver->getRarityRank($actualRarity);
                        if ($actualRank >= $drawerRank) {
                            $pity[$rarity] = 0;
                        }
                    }
                } else {
                    $rolledSkin = $this->pickWeightedSkinByRarity($rarity);
                    $actualRarity = $this->itemService->getSkinRarity($rolledSkin);
                }

                $refundAmount = $this->configResolver->getGachaRefundAmount($actualRarity);
                $isNew = ! in_array($rolledSkin, $unlocked, true);
                $isDuplicate = ! $isNew;
                $autoSold = false;

                if ($isNew) {
                    $unlocked[] = $rolledSkin;
                } elseif ($autoSellDuplicates) {
                    $coinsRefundedTotal += $refundAmount;
                    $autoSold = true;
                } else {
                    $duplicates[$rolledSkin] = ($duplicates[$rolledSkin] ?? 0) + 1;
                }

                $results[] = [
                    'skin' => $rolledSkin,
                    'rarity' => $actualRarity,
                    'is_new' => $isNew,
                    'is_duplicate' => $isDuplicate,
                    'refund_coins' => $refundAmount,
                    'auto_sold' => $autoSold,
                    'pity_triggered' => $rollPityTriggered,
                ];
            }

            $pet->unlocked_skins = array_values(array_unique($unlocked));
            $pet->gacha_duplicates = $duplicates;
            $pet->gacha_pity = $pity;
            $pet->save();

            if ($coinsRefundedTotal > 0) {
                $this->currencyService->credit(
                    userId: $userId,
                    amount: $coinsRefundedTotal,
                    type: 'xpet_gacha_refund',
                    source: 'xpet_adoption_auto_sell',
                    referenceId: 'xpet:gacha:autosell:'.Str::uuid(),
                    metadata: [
                        'rarity' => $rarity,
                        'count' => $count,
                        'coins_refunded_total' => $coinsRefundedTotal,
                    ]
                );
            }

            $first = $results[0];

            return [
                // Backward-compatible single-roll keys
                'skin' => $first['skin'],
                'rarity' => $first['rarity'],
                'is_new' => $first['is_new'],
                'rolled_skin' => $first['skin'],
                'rolled_rarity' => $first['rarity'],
                'is_duplicate' => $first['is_duplicate'],
                'claimed' => $first['is_new'],
                'refund_coins' => $first['refund_coins'],
                'coins_spent' => $totalCost,
                // Multi-pull & pity keys
                'results' => $results,
                'total_cost' => $totalCost,
                'coins_refunded_total' => $coinsRefundedTotal,
                'pity' => $pity,
                'pity_triggered' => $anyPityTriggered,
            ];
        });
    }

    /**
     * Claim newly rolled cat skin into owned collection.
     *
     * @return array{success: bool, skin: string, message: string}
     */
    public function claimGachaCat(int $userId, string $skin, bool $equipNow = true): array
    {
        return DB::transaction(function () use ($userId, $skin, $equipNow): array {
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $unlocked = (array) ($pet->unlocked_skins ?? ['Cat']);

            if (! in_array($skin, $unlocked, true)) {
                return [
                    'success' => false,
                    'skin' => $skin,
                    'message' => 'You do not own this companion skin.',
                ];
            }

            if ($equipNow) {
                $outfits = (array) ($pet->outfits ?? ['skin' => 'Cat', 'hat' => null, 'emote' => null]);
                $outfits['skin'] = $skin;
                $pet->outfits = $outfits;
                $pet->save();
            }

            return [
                'success' => true,
                'skin' => $skin,
                'message' => 'Adopted companion added to your collection!',
            ];
        });
    }

    /**
     * Sell a duplicate cat roll for instant coin refund.
     *
     * @return array{success: bool, refund_coins: int, message: string}
     */
    public function sellGachaCat(int $userId, string $rarity, string $skin): array
    {
        return $this->duplicateService->sellGachaCat($userId, $rarity, $skin);
    }

    /**
     * Sell all accumulated duplicate companions atomically in one transaction.
     *
     * @return array{sold_count: int, coins_refunded: int}
     */
    public function sellAllDuplicates(int $userId): array
    {
        return $this->duplicateService->sellAllDuplicates($userId);
    }

    public function pickWeightedSkinByRarity(string $boxTier): string
    {
        $boxTier = strtolower($boxTier);
        $defaultWeights = (array) config("xpet.gacha_weights.{$boxTier}", [
            'common' => 70,
            'uncommon' => 20,
            'rare' => 8,
            'epic' => 2,
            'legendary' => 0,
        ]);

        $roll = random_int(1, 100);
        $cumulative = 0;
        $selectedRarity = 'common';

        foreach ($defaultWeights as $rarity => $weight) {
            $cumulative += (int) $weight;
            if ($roll <= $cumulative) {
                $selectedRarity = (string) $rarity;
                break;
            }
        }

        return $this->growthService->pickRandomSkinByRarity($selectedRarity);
    }

    /**
     * Pick a skin guaranteed to be at least the requested box tier rarity (used when pity triggers).
     */
    private function pickGuaranteedRaritySkin(string $minRarity): string
    {
        $minRank = $this->configResolver->getRarityRank($minRarity);
        $boxWeights = (array) config("xpet.gacha_weights.{$minRarity}", []);

        $eligibleWeights = [];
        $totalWeight = 0;
        foreach ($boxWeights as $rarity => $weight) {
            $rank = $this->configResolver->getRarityRank((string) $rarity);
            $w = (int) $weight;
            if ($rank >= $minRank && $w > 0) {
                $eligibleWeights[$rarity] = $w;
                $totalWeight += $w;
            }
        }

        if ($totalWeight <= 0) {
            return $this->growthService->pickRandomSkinByRarity($minRarity);
        }

        $roll = random_int(1, $totalWeight);
        $cumulative = 0;
        $selectedRarity = $minRarity;
        foreach ($eligibleWeights as $rarity => $weight) {
            $cumulative += $weight;
            if ($roll <= $cumulative) {
                $selectedRarity = (string) $rarity;
                break;
            }
        }

        return $this->growthService->pickRandomSkinByRarity($selectedRarity);
    }

    private function ensurePetExists(int $userId): XPet
    {
        $existing = XPet::where('user_id', $userId)->first();
        if ($existing) {
            return $existing;
        }

        $user = User::find($userId);
        $defaultName = 'xPet';
        if ($user && ! empty($user->name)) {
            $firstWord = explode(' ', trim($user->name))[0];
            if ($firstWord !== '') {
                $defaultName = $firstWord;
            }
        }

        try {
            return XPet::firstOrCreate(
                ['user_id' => $userId],
                [
                    'pet_name' => $defaultName,
                    'stage' => XPet::STAGE_CAT,
                    'level' => 1,
                    'total_exp' => 0,
                    'current_streak' => 0,
                    'longest_streak' => 0,
                    'mood' => 80,
                    'interaction_count_today' => 0,
                    'has_hatched' => false,
                    'outfits' => ['skin' => 'Cat', 'hat' => null, 'emote' => 'SymbolSparkleEmoji'],
                    'unlocked_skins' => ['Cat'],
                ]
            );
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($sqlState === '23000') {
                return XPet::where('user_id', $userId)->firstOrFail();
            }

            throw $e;
        }
    }
}
