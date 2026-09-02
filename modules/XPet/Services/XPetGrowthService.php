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
     * Evaluates daily evolution trigger during daily listening session qualification.
     *
     * @return array{evolved: bool, previous_stage: string, new_stage: string, new_skin: string, rarity: string}|null
     */
    public function checkDailyEvolution(XPet $pet): ?array
    {
        $streak = $pet->current_streak;
        $currentStage = $pet->stage ?? XPet::STAGE_CAT;

        if (! isset(self::MILESTONES[$currentStage])) {
            return null;
        }

        $config = self::MILESTONES[$currentStage];
        if ($streak < $config['min_day']) {
            return null;
        }

        // Dynamic rising probability calculation
        $daysInWindow = $streak - $config['min_day'];
        $probability = min(1.0, $config['base_chance'] + ($daysInWindow * $config['daily_increment']));

        // Guaranteed pity roll on max_day or RNG hit
        $shouldEvolve = ($streak >= $config['max_day']) || ((mt_rand(1, 100) / 100) <= $probability);

        if ($shouldEvolve) {
            $excludeSkin = $config['exclude_skin'] ?? null;
            $newSkin = $this->pickRandomSkinByRarity($config['pool'], $excludeSkin);

            $unlocked = (array) ($pet->unlocked_skins ?? ['Cat']);
            if (! in_array($newSkin, $unlocked, true)) {
                $unlocked[] = $newSkin;
            }

            $currentOutfit = (array) ($pet->outfits ?? ['skin' => 'Cat', 'hat' => null, 'emote' => null]);
            $currentOutfit['skin'] = $newSkin;

            $pet->stage = $config['target_stage'];
            $pet->outfits = $currentOutfit;
            $pet->unlocked_skins = array_values(array_unique($unlocked));
            $pet->save();

            return [
                'evolved' => true,
                'previous_stage' => $currentStage,
                'new_stage' => $config['target_stage'],
                'new_skin' => $newSkin,
                'rarity' => $config['pool'],
            ];
        }

        return null;
    }

    /**
     * Pick a random skin by rarity tier from database, falling back to skins.json.
     */
    public function pickRandomSkinByRarity(string $rarity, ?string $excludeSkin = null): string
    {
        $query = XPetItem::skins()->active()->rarity($rarity);
        if ($excludeSkin) {
            $query->where('name', '!=', $excludeSkin);
        }
        $dbSkin = $query->inRandomOrder()->value('name');
        if ($dbSkin) {
            return (string) $dbSkin;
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

        $randomIndex = mt_rand(0, count($matchingSkins) - 1);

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
