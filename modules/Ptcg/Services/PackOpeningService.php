<?php

/**
 * xLocal Pokémon TCG Engine - Pack Opening Service
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Services;

use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Ptcg\Contracts\TrainerWallet;
use Modules\Ptcg\Models\Card;
use Modules\Ptcg\Models\Pack;
use Modules\Ptcg\Models\UserCard;
use Modules\Ptcg\Models\UserPackStat;

class PackOpeningService
{
    public const PACK_COST = 120;

    public const GOD_PACK_CHANCE = 0.0005; // 0.05% = 1 in 2000

    /**
     * Probability tables for each slot (cumulative weights out of 100,000)
     *
     * @var array<string, int>
     */
    protected array $slot4Odds = [
        '◊◊' => 90000,
        '◊◊◊' => 5000,
        '◊◊◊◊' => 1666,
        '☆' => 2572,
        '☆☆' => 500,
        '☆☆☆' => 222,
        'Crown Rare' => 40,
    ];

    /**
     * @var array<string, int>
     */
    protected array $slot5Odds = [
        '◊◊' => 60000,
        '◊◊◊' => 20000,
        '◊◊◊◊' => 6664,
        '☆' => 10288,
        '☆☆' => 2000,
        '☆☆☆' => 888,
        'Crown Rare' => 160,
    ];

    /**
     * @var array<string, int>
     */
    protected array $godPackOdds = [
        '☆' => 60000,
        '☆☆' => 25000,
        '☆☆☆' => 10000,
        'Crown Rare' => 5000,
    ];

    /**
     * Probability tables for Deluxe Pack: ex slots (weights out of 100,000)
     *
     * @var array<string, int>
     */
    protected array $deluxeSlot2Odds = [
        '◊' => 50000,
        '◊◊' => 50000,
    ];

    /**
     * @var array<string, int>
     */
    protected array $deluxeSlot3Odds = [
        '◊' => 34000,
        '◊◊' => 33000,
        '◊◊◊' => 33000,
    ];

    /**
     * Guaranteed 4-Diamond (◊◊◊◊ / ex) or higher slot (~90% 4-diamond, ~10% higher rarity)
     *
     * @var array<string, int>
     */
    protected array $deluxeSlot4Odds = [
        '◊◊◊◊' => 89800,
        '☆' => 6000,
        '☆☆' => 3000,
        '☆☆☆' => 800,
        'Crown Rare' => 400,
    ];

    /**
     * Check whether the specified pack is a Deluxe Pack (A4b).
     */
    public function isDeluxePack(Pack $pack): bool
    {
        $expansionName = $pack->expansion ? $pack->expansion->name : '';

        return $pack->expansion_id === 'a4b'
            || str_starts_with($pack->id, 'a4b-')
            || stripos($pack->name, 'deluxe') !== false
            || stripos($expansionName, 'deluxe') !== false;
    }

    /**
     * Resolve the live booster pack cost from admin settings, falling back to config.
     */
    public function getPackCost(): int
    {
        try {
            $configured = Setting::get('xlocal_reward_ptcg_pack_cost');
            if ($configured !== null && is_numeric($configured) && (int) $configured > 0) {
                return (int) $configured;
            }
        } catch (\Throwable) {
            // Fallback to config if settings table is unavailable
        }

        return (int) config('xlocal-ptcg.pack_cost', self::PACK_COST);
    }

    /**
     * Open a booster pack for the specified trainer.
     *
     * @return array{cards: list<array<string, mixed>>, is_god_pack: bool, remaining_coins: int, new_cards_count: int}
     */
    public function openPack(string $trainerId, Pack $pack, TrainerWallet $wallet): array
    {
        if ($this->getPackCardPool($pack)->isEmpty()) {
            throw new \InvalidArgumentException('PTCG card catalog is empty.');
        }

        $cost = $this->getPackCost();
        $godPackChance = (float) config('xlocal-ptcg.god_pack_chance', self::GOD_PACK_CHANCE);

        return DB::transaction(function () use ($trainerId, $pack, $cost, $godPackChance, $wallet) {
            // Spend via the host-provided wallet (atomic; throws on insufficient funds)
            $wallet->debit(
                $trainerId,
                $cost,
                'pack_purchase',
                (string) Str::uuid(),
                ['pack_id' => $pack->id]
            );

            // Track how many packs this trainer has opened
            UserPackStat::where('user_id', (int) $trainerId)
                ->firstOrCreate(['user_id' => (int) $trainerId], ['packs_opened_count' => 0])
                ->increment('packs_opened_count');

            $cardPool = $this->getPackCardPool($pack);

            // Determine if God Pack
            $isGodPack = (mt_rand(1, 1000000) / 1000000) < $godPackChance;

            $drawnCards = [];
            $isDeluxe = $this->isDeluxePack($pack);

            if ($isDeluxe) {
                // Deluxe Pack: ex contains 4 cards
                if ($isGodPack) {
                    for ($slot = 1; $slot <= 4; $slot++) {
                        $drawnCards[] = $this->drawCardByWeights($cardPool, $this->godPackOdds);
                    }
                } else {
                    // Slot 1: 1-Diamond Common
                    $drawnCards[] = $this->drawCardByRarity($cardPool, '◊');

                    // Slot 2: 1 to 2 Diamond
                    $drawnCards[] = $this->drawCardByWeights($cardPool, $this->deluxeSlot2Odds);

                    // Slot 3: 1 to 3 Diamond
                    $drawnCards[] = $this->drawCardByWeights($cardPool, $this->deluxeSlot3Odds);

                    // Slot 4: Guaranteed 4-Diamond (ex) or higher (Star / Crown)
                    $drawnCards[] = $this->drawCardByWeights($cardPool, $this->deluxeSlot4Odds);
                }
            } else {
                // Standard Expansion Pack contains 5 cards
                if ($isGodPack) {
                    // All 5 cards are rare (1-3 stars or Crown Rare)
                    for ($slot = 1; $slot <= 5; $slot++) {
                        $drawnCards[] = $this->drawCardByWeights($cardPool, $this->godPackOdds);
                    }
                } else {
                    // Slots 1-3: 1-Diamond Common
                    for ($slot = 1; $slot <= 3; $slot++) {
                        $drawnCards[] = $this->drawCardByRarity($cardPool, '◊');
                    }

                    // Slot 4
                    $drawnCards[] = $this->drawCardByWeights($cardPool, $this->slot4Odds);

                    // Slot 5
                    $drawnCards[] = $this->drawCardByWeights($cardPool, $this->slot5Odds);
                }
            }

            // Record card ownership
            $cardsResult = [];
            $newCardsCount = 0;

            foreach ($drawnCards as $card) {
                $userCard = UserCard::where('user_id', (int) $trainerId)
                    ->where('card_id', $card->id)
                    ->first();

                $isNew = false;

                if (! $userCard) {
                    $isNew = true;
                    $newCardsCount++;
                    $userCard = UserCard::create([
                        'user_id' => (int) $trainerId,
                        'card_id' => $card->id,
                        'quantity' => 1,
                        'first_acquired_at' => now(),
                    ]);
                } else {
                    $userCard->increment('quantity');
                }

                $cardArray = $card->toArray();
                $cardArray['is_new'] = $isNew;
                $cardArray['quantity'] = $userCard->quantity;
                $cardArray['is_owned'] = true;
                $cardsResult[] = $cardArray;
            }

            return [
                'cards' => $cardsResult,
                'is_god_pack' => $isGodPack,
                'remaining_coins' => $wallet->balance($trainerId),
                'new_cards_count' => $newCardsCount,
            ];
        });
    }

    /**
     * Get eligible pool of cards for a pack.
     *
     * @return Collection<int, Card>
     */
    public function getPackCardPool(Pack $pack): Collection
    {
        $expansionId = $pack->expansion_id;
        $packName = $pack->name;

        // Fetch cards from this expansion that match pack name or are shared
        $query = Card::where('set_code', $expansionId)
            ->where(function ($q) use ($packName) {
                $q->where('pack', $packName)
                    ->orWhere('pack', 'like', 'Shared%')
                    ->orWhereNull('pack')
                    ->orWhere('pack', '');
            });

        $cards = $query->get();

        // If specific pack pool is empty, fallback to whole expansion
        if ($cards->isEmpty()) {
            $cards = Card::where('set_code', $expansionId)->get();
        }

        // Ultimate fallback
        if ($cards->isEmpty()) {
            $cards = Card::limit(50)->get();
        }

        return $cards;
    }

    /**
     * Draw a card matching a specific rarity from the pool.
     *
     * @param  Collection<int, Card>  $pool
     */
    protected function drawCardByRarity(Collection $pool, string $rarity): Card
    {
        $matching = $pool->where('rarity', $rarity);

        if ($matching->isNotEmpty()) {
            /** @var Card */
            return $matching->random();
        }

        // Fallback to any card in pool if specific rarity is missing
        /** @var Card */
        return $pool->random();
    }

    /**
     * Draw a card according to a weighted probability table.
     *
     * @param  Collection<int, Card>  $pool
     * @param  array<string, int>  $weights
     */
    protected function drawCardByWeights(Collection $pool, array $weights): Card
    {
        // Filter weights to only include rarities that actually exist in the pool
        $availableWeights = [];
        foreach ($weights as $rarity => $weight) {
            if ($pool->where('rarity', $rarity)->isNotEmpty()) {
                $availableWeights[$rarity] = $weight;
            }
        }

        $activeWeights = ! empty($availableWeights) ? $availableWeights : $weights;
        $totalWeight = array_sum($activeWeights);
        $roll = mt_rand(1, $totalWeight);
        $runningSum = 0;
        $chosenRarity = null;

        foreach ($activeWeights as $rarity => $weight) {
            $runningSum += $weight;
            if ($roll <= $runningSum) {
                $chosenRarity = $rarity;
                break;
            }
        }

        if ($chosenRarity) {
            $matching = $pool->where('rarity', $chosenRarity);
            if ($matching->isNotEmpty()) {
                /** @var Card */
                return $matching->random();
            }
        }

        // Fallback: search for closest available rarity or pick random
        /** @var Card */
        return $pool->random();
    }
}
