<?php

namespace Modules\XPet\Services;

use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;

class XPetService
{
    public function __construct(
        private readonly XLocalRewardCurrencyService $currencyService,
        private readonly XPetGachaService $gachaService,
        private readonly XPetGrowthService $growthService,
        private readonly XPetItemService $itemService,
        private readonly XPetQuestService $questService,
        private readonly XPetOutfitService $outfitService,
        private readonly XPetGardenService $gardenService,
        private readonly XPetActivityService $activityService
    ) {}

    public function isEnabled(): bool
    {
        $setting = Setting::get('xpet_enabled');
        if ($setting !== null) {
            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('xpet.enabled', true);
    }

    private function assertEnabled(): void
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('The xPet companion system is currently disabled.');
        }
    }

    public const MAX_REWARDED_PATS = 3;

    public const WELCOME_HATCH_COINS = 15;

    public function getOrCreatePet(int $userId): XPet
    {
        $existing = XPet::where('user_id', $userId)->first();
        if ($existing) {
            return $existing;
        }

        $user = User::find($userId);
        $defaultName = 'xPet';
        if ($user) {
            $defaultName = ! empty($user->name) ? explode(' ', trim($user->name))[0] : 'xPet';
            if (empty($defaultName)) {
                $defaultName = 'xPet';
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

    /**
     * Compute mood with gentle decay if last interaction was more than 1 day ago (floor 30).
     */
    public function getEffectiveMood(XPet $pet): int
    {
        return $this->activityService->getEffectiveMood($pet);
    }

    /**
     * @return array<string, mixed>
     */
    public function getPetData(int $userId): array
    {
        $pet = $this->getOrCreatePet($userId);
        $coins = $this->currencyService->balance($userId);

        $curLevelExp = XPet::getExpForCurrentLevel($pet->level);
        $nextLevelExp = XPet::getExpForNextLevel($pet->level);
        if ($nextLevelExp <= $curLevelExp) {
            $progress = 100.0;
            $expIntoLevel = 0;
            $expForLevel = 0;
        } else {
            $range = $nextLevelExp - $curLevelExp;
            $expIntoLevel = max(0, $pet->total_exp - $curLevelExp);
            $expForLevel = $range;
            $progress = min(100.0, max(0.0, round(($expIntoLevel / $range) * 100, 1)));
        }

        $isInteractedToday = $pet->last_interaction_at !== null && Carbon::parse($pet->last_interaction_at)->isToday();
        $interactionCountToday = $isInteractedToday ? (int) $pet->interaction_count_today : 0;
        $canInteractToday = $interactionCountToday < self::MAX_REWARDED_PATS;
        $effectiveMood = $this->getEffectiveMood($pet);

        $unlockedSkins = $pet->unlocked_skins ?? ['Cat'];
        $unlockedAccessories = $pet->unlocked_accessories ?? [];
        $unlockedEmotes = $pet->unlocked_emotes ?? [];

        $catalogItems = XPetItem::query()->get(['name', 'stock', 'price_coins', 'min_streak_required']);
        $itemStocks = [];
        $itemPrices = [];
        $itemMinStreaks = [];
        foreach ($catalogItems as $item) {
            $name = (string) $item->name;
            $itemStocks[$name] = $item->stock;
            if ($item->price_coins > 0) {
                $itemPrices[$name] = $item->price_coins;
            }
            if ($item->min_streak_required > 0) {
                $itemMinStreaks[$name] = $item->min_streak_required;
            }
        }

        return [
            'id' => $pet->id,
            'is_enabled' => $this->isEnabled(),
            'pet_name' => $pet->pet_name,
            'custom_bubble' => $pet->custom_bubble,
            'special_title' => $pet->special_title,
            'honor_title' => $pet->honor_title,
            'current_streak' => $pet->current_streak,
            'longest_streak' => $pet->longest_streak,
            'mood' => $effectiveMood,
            'interaction_count_today' => $interactionCountToday,
            'max_rewarded_pats' => self::MAX_REWARDED_PATS,
            'has_hatched' => (bool) $pet->has_hatched,
            'pending_evolution' => $pet->pending_evolution,
            'evolution_progress' => $this->growthService->getEvolutionProgress($pet),
            'total_exp' => $pet->total_exp,
            'coins' => $coins,
            'level' => $pet->level,
            'stage' => $pet->stage,
            'flame_tier' => $pet->flame_tier,
            'exp_current_level' => $expIntoLevel,
            'exp_next_level' => $expForLevel,
            'level_progress_percentage' => $progress,
            'can_interact_today' => $canInteractToday,
            'outfits' => $pet->outfits,
            'unlocked_skins' => $unlockedSkins,
            'unlocked_accessories' => $unlockedAccessories,
            'unlocked_emotes' => $unlockedEmotes,
            'gacha_duplicates' => (array) ($pet->gacha_duplicates ?? []),
            'item_stocks' => $itemStocks,
            'item_prices' => $itemPrices,
            'item_min_streaks' => $itemMinStreaks,
            'gacha_config' => $this->gachaService->getGachaConfig($pet),
            'daily_quest' => $this->questService->getDailyQuestStatus($userId),
            'collection_stats' => $this->itemService->getCollectionStats(
                $unlockedSkins,
                $unlockedAccessories,
                $unlockedEmotes
            ),
        ];
    }

    /**
     * Egg Hatch / Adoption Ceremony for new listeners.
     *
     * @return array{pet: array<string, mixed>, welcome_coins: int, already_hatched: bool}
     */
    public function hatch(int $userId, ?string $petName = null): array
    {
        $this->assertEnabled();
        $this->getOrCreatePet($userId);

        $alreadyHatched = false;
        $welcomeCoins = 0;

        DB::transaction(function () use ($userId, $petName, &$alreadyHatched, &$welcomeCoins): void {
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $alreadyHatched = (bool) $pet->has_hatched;

            if (! $alreadyHatched) {
                if ($petName !== null && trim($petName) !== '') {
                    $pet->pet_name = trim(mb_substr($petName, 0, 50));
                }

                $pet->has_hatched = true;
                $pet->save();

                $refId = "xpet:welcome:{$userId}";
                $alreadyCredited = DB::table('xlocal_reward_events')
                    ->where('user_id', $userId)
                    ->where('reference_id', $refId)
                    ->exists();

                if (! $alreadyCredited) {
                    $this->currencyService->credit(
                        userId: $userId,
                        amount: self::WELCOME_HATCH_COINS,
                        type: 'xpet_welcome_gift',
                        source: 'xpet_egg_hatch',
                        referenceId: $refId,
                        metadata: ['welcome_coins' => self::WELCOME_HATCH_COINS]
                    );
                    $welcomeCoins = self::WELCOME_HATCH_COINS;
                }
            }
        });

        return [
            'pet' => $this->getPetData($userId),
            'welcome_coins' => $welcomeCoins,
            'already_hatched' => $alreadyHatched,
        ];
    }

    /**
     * Clear pending_evolution after the frontend Evolution Ceremony completes.
     *
     * @return array{pet: array<string, mixed>}
     */
    public function acknowledgeEvolution(int $userId): array
    {
        $this->assertEnabled();
        $pet = $this->getOrCreatePet($userId);
        $pet->pending_evolution = null;
        $pet->save();

        return [
            'pet' => $this->getPetData($userId),
        ];
    }

    /**
     * Advance streak when a user listens to a radio station today.
     * Evaluates organic evolution and streak bonuses.
     *
     * @return array<string, mixed>
     */
    public function recordListeningDay(int $userId, ?string $date = null): array
    {
        $this->assertEnabled();
        $existingPet = $this->getOrCreatePet($userId);

        $outcome = $this->activityService->recordListeningDay($existingPet, $userId, $date);

        return [
            'pet' => $outcome['already_recorded'] ? null : $this->getPetData($userId),
            ...$outcome,
        ];
    }

    /**
     * Interactive pat/petting with companion.
     * Up to 3 rewarded pats per day: Pat 1 = +5 Coins + +10 EXP; Pat 2 = +5 EXP; Pat 3 = +5 EXP; Pat 4+ = cosmetic.
     *
     * @return array<string, mixed>
     */
    public function interact(int $userId): array
    {
        $this->assertEnabled();
        $this->getOrCreatePet($userId);

        $outcome = $this->activityService->interact($userId, self::MAX_REWARDED_PATS);

        return [
            'pet' => $this->getPetData($userId),
            ...$outcome,
        ];
    }

    /**
     * Purchase a cosmetic accessory or emote using shared Coins.
     *
     * @return array<string, mixed>
     */
    public function purchaseItem(int $userId, string $itemType, string $itemKey): array
    {
        $this->assertEnabled();
        $ensuredPet = $this->getOrCreatePet($userId);

        $outcome = $this->outfitService->purchaseItem($ensuredPet, $userId, $itemType, $itemKey);

        return [
            ...$outcome,
            'pet' => $this->getPetData($userId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rename(int $userId, string $name): array
    {
        $this->assertEnabled();
        $pet = $this->getOrCreatePet($userId);
        $this->outfitService->rename($pet, $name);

        return $this->getPetData($userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function updateCustomBubble(int $userId, ?string $bubble): array
    {
        $this->assertEnabled();
        $pet = $this->getOrCreatePet($userId);
        $this->outfitService->updateCustomBubble($pet, $bubble);

        return $this->getPetData($userId);
    }

    /**
     * @param  array<string, mixed>  $outfit
     * @return array<string, mixed>
     */
    public function updateOutfit(int $userId, array $outfit): array
    {
        $this->assertEnabled();
        $pet = $this->getOrCreatePet($userId);
        $this->outfitService->updateOutfit($pet, $outfit);

        return $this->getPetData($userId);
    }

    /**
     * Get active listener companions for the Community Garden.
     *
     * @return list<array<string, mixed>>
     */
    public function getGardenPets(?int $currentUserId = null): array
    {
        return $this->gardenService->getGardenPets($currentUserId);
    }
}
