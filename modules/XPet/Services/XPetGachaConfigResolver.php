<?php

namespace Modules\XPet\Services;

use App\Models\Setting;
use Modules\XPet\Models\XPet;

class XPetGachaConfigResolver
{
    /** @var array<string, int> */
    public const RARITY_RANK = [
        'common' => 1,
        'uncommon' => 2,
        'rare' => 3,
        'epic' => 4,
        'legendary' => 5,
    ];

    /** @var list<string> */
    public const PITY_TIERS = ['rare', 'epic', 'legendary'];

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
     * @return array<string, int>
     */
    public function getPityThresholds(): array
    {
        $configured = (array) config('xpet.pity_thresholds', [
            'rare' => 8,
            'epic' => 10,
            'legendary' => 10,
        ]);

        return [
            'rare' => max(1, (int) ($configured['rare'] ?? 8)),
            'epic' => max(1, (int) ($configured['epic'] ?? 10)),
            'legendary' => max(1, (int) ($configured['legendary'] ?? 10)),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $rawPity
     * @return array<string, int>
     */
    public function normalizePity(?array $rawPity): array
    {
        $pity = [];
        foreach (self::PITY_TIERS as $tier) {
            $pity[$tier] = max(0, (int) ($rawPity[$tier] ?? 0));
        }

        return $pity;
    }

    /**
     * @return array<string, mixed>
     */
    public function getGachaConfig(?XPet $pet = null): array
    {
        $weights = (array) config('xpet.gacha_weights', []);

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
            'weights' => $weights,
            'pity_thresholds' => $this->getPityThresholds(),
            'pity' => $this->normalizePity($pet?->gacha_pity),
        ];
    }

    public function getRarityRank(string $rarity): int
    {
        return self::RARITY_RANK[strtolower($rarity)] ?? 1;
    }

    public function isPityTier(string $rarity): bool
    {
        return in_array(strtolower($rarity), self::PITY_TIERS, true);
    }
}
