<?php

namespace Modules\XPet\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;

class XPetGachaService
{
    public function __construct(
        private readonly XLocalRewardCurrencyService $currencyService,
        private readonly XPetItemService $itemService,
        private readonly XPetGrowthService $growthService
    ) {}

    public function getGachaBoxPrice(string $rarity): int
    {
        $rarity = strtolower($rarity);
        $custom = Setting::get("xpet_gacha_price_{$rarity}");
        if ($custom !== null && is_numeric($custom) && (int) $custom > 0) {
            return (int) $custom;
        }

        $defaultPrices = (array) config('xpet.gacha_prices', [
            'common' => 15,
            'uncommon' => 45,
            'rare' => 100,
            'epic' => 200,
            'legendary' => 400,
        ]);

        return (int) ($defaultPrices[$rarity] ?? 15);
    }

    public function getGachaRefundAmount(string $rarity): int
    {
        $rarity = strtolower($rarity);
        $custom = Setting::get("xpet_gacha_refund_{$rarity}");
        if ($custom !== null && is_numeric($custom) && (int) $custom > 0) {
            return (int) $custom;
        }

        $defaultRefunds = (array) config('xpet.gacha_refunds', [
            'common' => 10,
            'uncommon' => 30,
            'rare' => 75,
            'epic' => 150,
            'legendary' => 300,
        ]);

        return (int) ($defaultRefunds[$rarity] ?? 10);
    }

    /**
     * @return array<string, mixed>
     */
    public function getGachaConfig(): array
    {
        return [
            'prices' => [
                'common' => $this->getGachaBoxPrice('common'),
                'uncommon' => $this->getGachaBoxPrice('uncommon'),
                'rare' => $this->getGachaBoxPrice('rare'),
                'epic' => $this->getGachaBoxPrice('epic'),
                'legendary' => $this->getGachaBoxPrice('legendary'),
            ],
            'refunds' => [
                'common' => $this->getGachaRefundAmount('common'),
                'uncommon' => $this->getGachaRefundAmount('uncommon'),
                'rare' => $this->getGachaRefundAmount('rare'),
                'epic' => $this->getGachaRefundAmount('epic'),
                'legendary' => $this->getGachaRefundAmount('legendary'),
            ],
        ];
    }

    /**
     * Roll an Adoption Gacha box. Debits unified coins atomically and records duplicate copies if owned.
     *
     * @return array{skin: string, rarity: string, is_new: bool, refund_coins: int, coins_spent: int}
     */
    public function rollGachaCat(int $userId, string $rarity): array
    {
        $rarity = strtolower($rarity);
        $price = $this->getGachaBoxPrice($rarity);

        return DB::transaction(function () use ($userId, $rarity, $price) {
            $refId = 'xpet:gacha:roll:'.Str::uuid();

            // 1. Atomically debit user's shared coin wallet
            $this->currencyService->debit(
                userId: $userId,
                amount: $price,
                type: 'xpet_gacha_roll',
                source: 'xpet_adoption',
                referenceId: $refId,
                metadata: ['rarity' => $rarity, 'price' => $price]
            );

            // 2. Pick rolled skin using drop weights
            $rolledSkin = $this->pickWeightedSkinByRarity($rarity);
            $actualRarity = $this->itemService->getSkinRarity($rolledSkin);
            $refundAmount = $this->getGachaRefundAmount($actualRarity);

            $pet = XPet::where('user_id', $userId)->lockForUpdate()->first();
            if (! $pet) {
                $pet = XPet::create([
                    'user_id' => $userId,
                    'pet_name' => 'xPet',
                    'stage' => XPet::STAGE_CAT,
                    'level' => 1,
                    'total_exp' => 0,
                    'current_streak' => 0,
                    'longest_streak' => 0,
                ]);
            }

            $unlocked = (array) ($pet->unlocked_skins ?? ['Cat']);
            $isNew = ! in_array($rolledSkin, $unlocked, true);

            if ($isNew) {
                $unlocked[] = $rolledSkin;
                $pet->unlocked_skins = array_values(array_unique($unlocked));
                $pet->save();
            } else {
                // Record duplicate count
                $duplicates = (array) ($pet->gacha_duplicates ?? []);
                $duplicates[$rolledSkin] = ($duplicates[$rolledSkin] ?? 0) + 1;
                $pet->gacha_duplicates = $duplicates;
                $pet->save();
            }

            return [
                'skin' => $rolledSkin,
                'rarity' => $actualRarity,
                'is_new' => $isNew,
                'refund_coins' => $refundAmount,
                'coins_spent' => $price,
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
     * Derives the skin's authoritative rarity server-side (ignoring client-supplied
     * rarity) and locks the pet row inside a transaction so concurrent sells
     * cannot mint duplicate refunds from a single copy.
     *
     * @return array{success: bool, refund_coins: int, message: string}
     */
    public function sellGachaCat(int $userId, string $rarity, string $skin): array
    {
        $actualRarity = $this->itemService->getSkinRarity($skin);
        $refundAmount = $this->getGachaRefundAmount($actualRarity);

        return DB::transaction(function () use ($userId, $actualRarity, $skin, $refundAmount): array {
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $duplicates = (array) ($pet->gacha_duplicates ?? []);

            if (empty($duplicates[$skin])) {
                throw new \RuntimeException('No duplicate copies of this companion to sell.');
            }

            $duplicates[$skin] -= 1;
            if ($duplicates[$skin] <= 0) {
                unset($duplicates[$skin]);
            }
            $pet->gacha_duplicates = $duplicates;
            $pet->save();

            // Credit coins back to user wallet atomically inside the same transaction
            $refId = 'xpet:gacha:refund:'.Str::uuid();
            $this->currencyService->credit(
                userId: $userId,
                amount: $refundAmount,
                type: 'xpet_gacha_refund',
                source: 'xpet_adoption_refund',
                referenceId: $refId,
                metadata: ['skin' => $skin, 'rarity' => $actualRarity, 'refund' => $refundAmount]
            );

            return [
                'success' => true,
                'refund_coins' => $refundAmount,
                'message' => "Duplicate companion sold for {$refundAmount} Coins.",
            ];
        });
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

        $roll = mt_rand(1, 100);
        $cumulative = 0;
        $selectedRarity = 'common';

        foreach ($defaultWeights as $rarity => $weight) {
            $cumulative += (int) $weight;
            if ($roll <= $cumulative) {
                $selectedRarity = $rarity;
                break;
            }
        }

        return $this->growthService->pickRandomSkinByRarity($selectedRarity);
    }
}
