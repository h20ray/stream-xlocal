<?php

namespace Modules\XPet\Services;

use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;

class XPetGrowthService
{
    /**
     * Stage progression milestones and RNG probabilities.
     * Starts with Cat companion and evolves organically through listening streaks.
     */
    public const MILESTONES = [
        'cat' => [
            'target_stage' => XPet::STAGE_COMMON,
            'min_day' => 3,
            'max_day' => 10,
            'base_chance' => 0.20,
            'daily_increment' => 0.15,
            'pool' => 'common',
            'exclude_skin' => 'Cat',
        ],
        'common' => [
            'target_stage' => XPet::STAGE_UNCOMMON,
            'min_day' => 12,
            'max_day' => 28,
            'base_chance' => 0.10,
            'daily_increment' => 0.10,
            'pool' => 'uncommon',
        ],
        'uncommon' => [
            'target_stage' => XPet::STAGE_RARE,
            'min_day' => 35,
            'max_day' => 65,
            'base_chance' => 0.05,
            'daily_increment' => 0.05,
            'pool' => 'rare',
        ],
        'rare' => [
            'target_stage' => XPet::STAGE_EPIC,
            'min_day' => 75,
            'max_day' => 90,
            'base_chance' => 0.05,
            'daily_increment' => 0.05,
            'pool' => 'epic',
        ],
        'epic' => [
            'target_stage' => XPet::STAGE_LEGENDARY,
            'min_day' => 100,
            'max_day' => 120,
            'base_chance' => 0.05,
            'daily_increment' => 0.05,
            'pool' => 'legendary',
        ],
    ];

    public function __construct(private readonly XPetItemService $itemService) {}

    /**
     * Resolve evolution milestones from config with static fallback.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getMilestones(): array
    {
        $configured = config('xpet.evolution_milestones');

        return is_array($configured) && ! empty($configured) ? $configured : self::MILESTONES;
    }

    /**
     * Compute evolution progress metadata for the frontend Evolution Aura HUD.
     *
     * @return array{
     *     current_stage: string,
     *     next_stage: ?string,
     *     min_day: ?int,
     *     max_day: ?int,
     *     current_chance: float,
     *     days_until_window: int,
     *     days_until_guaranteed: int,
     *     is_max_stage: bool
     * }
     */
    public function getEvolutionProgress(XPet $pet): array
    {
        $currentStage = (string) ($pet->stage ?? XPet::STAGE_CAT);
        $milestones = $this->getMilestones();

        if (! isset($milestones[$currentStage])) {
            return [
                'current_stage' => $currentStage,
                'next_stage' => null,
                'min_day' => null,
                'max_day' => null,
                'current_chance' => 0.0,
                'days_until_window' => 0,
                'days_until_guaranteed' => 0,
                'is_max_stage' => true,
            ];
        }

        $config = $milestones[$currentStage];
        $streak = (int) $pet->current_streak;
        $minDay = (int) $config['min_day'];
        $maxDay = (int) $config['max_day'];

        if ($streak < $minDay) {
            $currentChance = 0.0;
        } elseif ($streak >= $maxDay) {
            $currentChance = 1.0;
        } else {
            $daysInWindow = $streak - $minDay;
            $currentChance = round(
                min(1.0, (float) $config['base_chance'] + ($daysInWindow * (float) $config['daily_increment'])),
                4
            );
        }

        return [
            'current_stage' => $currentStage,
            'next_stage' => (string) $config['target_stage'],
            'min_day' => $minDay,
            'max_day' => $maxDay,
            'current_chance' => $currentChance,
            'days_until_window' => max(0, $minDay - $streak),
            'days_until_guaranteed' => max(0, $maxDay - $streak),
            'is_max_stage' => false,
        ];
    }

    /**
     * Evaluates daily evolution trigger during daily listening session qualification.
     *
     * @return array{evolved: bool, previous_stage: string, new_stage: string, new_skin: string, rarity: string}|null
     */
    public function checkDailyEvolution(XPet $pet, int $bonusExp = 0, int $bonusCoins = 0): ?array
    {
        $streak = $pet->current_streak;
        $currentStage = $pet->stage ?? XPet::STAGE_CAT;
        $milestones = $this->getMilestones();

        if (! isset($milestones[$currentStage])) {
            return null;
        }

        $config = $milestones[$currentStage];
        if ($streak < $config['min_day']) {
            return null;
        }

        // Dynamic rising probability calculation
        $daysInWindow = $streak - $config['min_day'];
        $probability = min(1.0, (float) $config['base_chance'] + ($daysInWindow * (float) $config['daily_increment']));

        // Guaranteed pity roll on max_day or RNG hit
        $shouldEvolve = ($streak >= $config['max_day']) || ((random_int(1, 100) / 100) <= $probability);

        if ($shouldEvolve) {
            $excludeSkin = $config['exclude_skin'] ?? null;
            $newSkin = $this->pickRandomSkinByRarity((string) $config['pool'], $excludeSkin);

            $unlocked = (array) ($pet->unlocked_skins ?? ['Cat']);
            if (! in_array($newSkin, $unlocked, true)) {
                $unlocked[] = $newSkin;
            }

            $currentOutfit = (array) ($pet->outfits ?? ['skin' => 'Cat', 'hat' => null, 'emote' => null]);
            $currentOutfit['skin'] = $newSkin;

            $pet->stage = (string) $config['target_stage'];
            $pet->outfits = $currentOutfit;
            $pet->unlocked_skins = array_values(array_unique($unlocked));
            $pet->pending_evolution = [
                'from_stage' => $currentStage,
                'to_stage' => (string) $config['target_stage'],
                'unlocked_skin' => $newSkin,
                'bonus_exp' => $bonusExp,
                'bonus_coins' => $bonusCoins,
                'evolved_at' => now()->toIso8601String(),
            ];
            $pet->save();

            return [
                'evolved' => true,
                'previous_stage' => $currentStage,
                'new_stage' => (string) $config['target_stage'],
                'new_skin' => $newSkin,
                'rarity' => (string) $config['pool'],
            ];
        }

        return null;
    }

    /**
     * Pick a random skin by rarity tier from database (respecting drop_weight), falling back to skins.json.
     */
    public function pickRandomSkinByRarity(string $rarity, ?string $excludeSkin = null): string
    {
        $query = XPetItem::skins()->active()->rarity($rarity);
        if ($excludeSkin) {
            $query->where('name', '!=', $excludeSkin);
        }

        $dbSkins = $query->get(['name', 'drop_weight']);
        if ($dbSkins->isNotEmpty()) {
            $totalWeight = 0;
            foreach ($dbSkins as $skin) {
                $totalWeight += max(1, (int) ($skin->drop_weight ?? 100));
            }

            $roll = random_int(1, max(1, $totalWeight));
            $cumulative = 0;
            foreach ($dbSkins as $skin) {
                $cumulative += max(1, (int) ($skin->drop_weight ?? 100));
                if ($roll <= $cumulative) {
                    return (string) $skin->name;
                }
            }

            return (string) $dbSkins->last()->name;
        }

        $skinsPath = resource_path('js/components/xpet/data/skins.json');
        if (! file_exists($skinsPath)) {
            return 'Cat';
        }

        $skins = json_decode((string) file_get_contents($skinsPath), true) ?: [];
        $matchingSkins = array_values(array_filter($skins, function ($s) use ($rarity, $excludeSkin) {
            $isRarity = ($s['rarity'] ?? 'common') === $rarity;
            if (! $isRarity) {
                return false;
            }
            if ($excludeSkin && ($s['name'] ?? '') === $excludeSkin) {
                return false;
            }

            return true;
        }));

        if (empty($matchingSkins)) {
            return 'Cat';
        }

        $randomIndex = random_int(0, count($matchingSkins) - 1);

        return (string) ($matchingSkins[$randomIndex]['name'] ?? 'Cat');
    }

    /**
     * Ensure RNG skins are generated for all unlocked progression tiers up to targetStage.
     */
    public function ensureSkinsForStage(XPet $pet, string $targetStage): void
    {
        $tierOrder = ['cat' => 1, 'common' => 2, 'uncommon' => 3, 'rare' => 4, 'epic' => 5, 'legendary' => 6];
        $targetRank = $tierOrder[strtolower($targetStage)] ?? 0;

        if ($targetRank <= 0) {
            return;
        }

        $unlocked = (array) ($pet->unlocked_skins ?? ['Cat']);
        if (! in_array('Cat', $unlocked, true)) {
            $unlocked[] = 'Cat';
        }

        $latestSkin = $pet->outfits['skin'] ?? 'Cat';

        foreach ($tierOrder as $tier => $rank) {
            if ($rank > $targetRank) {
                break;
            }

            if ($tier === 'cat') {
                continue;
            }

            // Check if user already owns at least one skin of this tier (excluding Cat for common)
            $hasTierSkin = false;
            foreach ($unlocked as $skinName) {
                if ($tier === 'common' && $skinName === 'Cat') {
                    continue;
                }
                if ($this->itemService->getSkinRarity((string) $skinName) === $tier) {
                    $hasTierSkin = true;
                    break;
                }
            }

            if (! $hasTierSkin) {
                $excludeSkin = $tier === 'common' ? 'Cat' : null;
                $newSkin = $this->pickRandomSkinByRarity($tier, $excludeSkin);
                if (! in_array($newSkin, $unlocked, true)) {
                    $unlocked[] = $newSkin;
                }
                $latestSkin = $newSkin;
            }
        }

        $pet->unlocked_skins = array_values(array_unique($unlocked));

        $outfits = (array) ($pet->outfits ?? ['skin' => 'Cat', 'hat' => null, 'emote' => null]);
        $outfits['skin'] = $latestSkin;
        $pet->outfits = $outfits;
    }
}
