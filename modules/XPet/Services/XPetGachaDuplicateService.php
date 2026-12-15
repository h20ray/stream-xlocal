<?php

namespace Modules\XPet\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;

class XPetGachaDuplicateService
{
    public function __construct(
        private readonly XLocalRewardCurrencyService $currencyService,
        private readonly XPetItemService $itemService,
        private readonly XPetGachaConfigResolver $configResolver
    ) {}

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
        $refundAmount = $this->configResolver->getGachaRefundAmount($actualRarity);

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

    /**
     * Sell all accumulated duplicate companions atomically in one transaction.
     *
     * @return array{sold_count: int, coins_refunded: int}
     */
    public function sellAllDuplicates(int $userId): array
    {
        return DB::transaction(function () use ($userId): array {
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->first();
            if (! $pet) {
                return ['sold_count' => 0, 'coins_refunded' => 0];
            }

            $duplicates = (array) ($pet->gacha_duplicates ?? []);
            if (empty($duplicates)) {
                return ['sold_count' => 0, 'coins_refunded' => 0];
            }

            $skinNames = array_map('strval', array_keys($duplicates));
            $raritiesBySkin = $this->itemService->getSkinRarities($skinNames);

            $soldCount = 0;
            $coinsRefunded = 0;
            $breakdown = [];

            foreach ($duplicates as $skin => $qty) {
                $count = max(0, (int) $qty);
                if ($count === 0) {
                    continue;
                }

                $skinKey = (string) $skin;
                $actualRarity = $raritiesBySkin[$skinKey] ?? 'common';
                $unitRefund = $this->configResolver->getGachaRefundAmount($actualRarity);
                $soldCount += $count;
                $coinsRefunded += $unitRefund * $count;
                $breakdown[$skinKey] = ['qty' => $count, 'rarity' => $actualRarity, 'refund' => $unitRefund * $count];
            }

            $pet->gacha_duplicates = [];
            $pet->save();

            if ($coinsRefunded > 0) {
                $this->currencyService->credit(
                    userId: $userId,
                    amount: $coinsRefunded,
                    type: 'xpet_gacha_refund',
                    source: 'xpet_adoption_bulk_refund',
                    referenceId: 'xpet:gacha:sellall:'.Str::uuid(),
                    metadata: [
                        'sold_count' => $soldCount,
                        'coins_refunded' => $coinsRefunded,
                        'breakdown' => $breakdown,
                    ]
                );
            }

            return [
                'sold_count' => $soldCount,
                'coins_refunded' => $coinsRefunded,
            ];
        });
    }
}
