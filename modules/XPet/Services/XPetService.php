<?php

namespace Modules\XPet\Services;

use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Models\XLocalUserRewardBalance;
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
        private readonly XPetQuestService $questService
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

    public function getOrCreatePet(int $userId): XPet
    {
        $user = User::find($userId);
        $defaultName = 'xPet';
        if ($user) {
            $defaultName = ! empty($user->name) ? explode(' ', trim($user->name))[0] : 'xPet';
            if (empty($defaultName)) {
                $defaultName = 'xPet';
            }
        }

        return XPet::firstOrCreate(
            ['user_id' => $userId],
            [
                'pet_name' => $defaultName,
                'stage' => XPet::STAGE_CAT,
                'level' => 1,
                'total_exp' => 0,
                'current_streak' => 0,
                'longest_streak' => 0,
                'outfits' => ['skin' => 'Cat', 'hat' => null, 'emote' => 'SymbolSparkleEmoji'],
                'unlocked_skins' => ['Cat'],
            ]
        );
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
        } else {
            $range = $nextLevelExp - $curLevelExp;
            $progress = min(100.0, max(0.0, round((($pet->total_exp - $curLevelExp) / $range) * 100, 1)));
        }

        $canInteractToday = true;
        if ($pet->last_interaction_at && Carbon::parse($pet->last_interaction_at)->isToday()) {
            $canInteractToday = false;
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
            'total_exp' => $pet->total_exp,
            'coins' => $coins,
            'level' => $pet->level,
            'stage' => $pet->stage,
            'flame_tier' => $pet->flame_tier,
            'exp_current_level' => $curLevelExp,
            'exp_next_level' => $nextLevelExp,
            'level_progress_percentage' => $progress,
            'can_interact_today' => $canInteractToday,
            'outfits' => $pet->outfits,
            'unlocked_skins' => $pet->unlocked_skins ?? ['Cat'],
            'unlocked_accessories' => $pet->unlocked_accessories ?? [],
            'unlocked_emotes' => $pet->unlocked_emotes ?? [],
            'gacha_duplicates' => (array) ($pet->gacha_duplicates ?? []),
            'item_stocks' => XPetItem::query()->pluck('stock', 'name')->all(),
            'item_prices' => XPetItem::query()->where('price_coins', '>', 0)->pluck('price_coins', 'name')->all(),
            'item_min_streaks' => XPetItem::query()->where('min_streak_required', '>', 0)->pluck('min_streak_required', 'name')->all(),
            'gacha_config' => $this->gachaService->getGachaConfig(),
            'daily_quest' => $this->questService->getDailyQuestStatus($userId),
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

        if ($date !== null && Carbon::parse($date)->toDateString() !== now()->toDateString()) {
            throw new \RuntimeException('Listening day must be recorded for today only.');
        }

        $dateCarbon = $date ? Carbon::parse($date) : now();
        $todayDate = $dateCarbon->toDateString();

        // Ensure pet row exists before locking inside the transaction.
        $this->getOrCreatePet($userId);

        $previousLevel = 1;
        $expGained = 0;
        $coinsGained = 0;
        $evolutionResult = null;
        $currentStreak = 0;
        $newLevel = 1;

        DB::transaction(function () use (
            $userId,
            $dateCarbon,
            $todayDate,
            &$previousLevel,
            &$expGained,
            &$coinsGained,
            &$evolutionResult,
            &$currentStreak,
            &$newLevel
        ): void {
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $sameDay = $pet->last_listening_date && Carbon::parse($pet->last_listening_date)->toDateString() === $todayDate;
            $previousLevel = $pet->level;

            if (! $sameDay) {
                if (! $pet->last_listening_date) {
                    $pet->current_streak = 1;
                } else {
                    $lastDate = Carbon::parse($pet->last_listening_date);
                    $diffDays = (int) round($lastDate->diffInDays($dateCarbon));

                    if ($diffDays <= 2) {
                        $pet->current_streak += 1;
                    } else {
                        $pet->current_streak = 1;
                    }
                }

                $pet->longest_streak = max($pet->longest_streak, $pet->current_streak);
                $pet->last_listening_date = $todayDate;

                // Daily listening base rewards
                $expGained = (int) config('xpet.daily_listening_reward_exp', 50);
                $baseCoins = (int) config('xpet.daily_listening_reward_coins', 25);
                $levelCoinBonus = max(0, $pet->level - 1);
                $coinsGained = $baseCoins + $levelCoinBonus;

                // Weekly streak milestone bonus (+100 coins)
                if ($pet->current_streak > 0 && $pet->current_streak % 7 === 0) {
                    $coinsGained += 100;
                }

                // 5-day streak milestone bonus (+100 EXP)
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

                // Check organic evolution on non-duplicate day
                $evolutionResult = $this->growthService->checkDailyEvolution($pet);
            }

            $currentStreak = $pet->current_streak;
            $newLevel = $pet->level;
        });

        $evolved = $evolutionResult !== null && $evolutionResult['evolved'];

        return [
            'pet' => $this->getPetData($userId),
            'exp_gained' => $expGained,
            'coins_gained' => $coinsGained,
            'leveled_up' => $newLevel > $previousLevel,
            'evolved' => $evolved,
            'evolution' => $evolutionResult,
            'current_streak' => $currentStreak,
        ];
    }

    /**
     * Daily pat/interaction with companion.
     *
     * @return array{pet: array<string, mixed>, exp_gained: int, quote: string}
     */
    public function interact(int $userId): array
    {
        $this->assertEnabled();
        $this->getOrCreatePet($userId);

        $expGained = 0;
        $quote = 'Vibing to the rhythm with you! 🎧';

        DB::transaction(function () use ($userId, &$expGained, &$quote): void {
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            if (! $pet->last_interaction_at || ! Carbon::parse($pet->last_interaction_at)->isToday()) {
                $expGained = (int) config('xpet.daily_interaction_exp', 10);
                $pet->total_exp += $expGained;
                $pet->level = XPet::calculateLevel($pet->total_exp);
            }

            $pet->last_interaction_at = now();
            $pet->save();

            $quote = $pet->custom_bubble ?: 'Vibing to the rhythm with you! 🎧';
        });

        return [
            'pet' => $this->getPetData($userId),
            'exp_gained' => $expGained,
            'quote' => $quote,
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

        if ($itemType === 'skin') {
            throw new \RuntimeException('Skins are unlocked through evolution or adopted via Gacha. They cannot be purchased directly.');
        }

        if (! $this->itemService->itemExists($itemType, $itemKey)) {
            throw new \RuntimeException('Unknown cosmetic item.');
        }

        $this->getOrCreatePet($userId);

        return DB::transaction(function () use ($userId, $itemType, $itemKey) {
            /** @var XPet $pet */
            $pet = XPet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $item = XPetItem::where('type', $itemType)
                ->where(function ($q) use ($itemKey) {
                    $q->where('name', $itemKey)
                        ->orWhere('item_key', $itemKey);
                })
                ->lockForUpdate()
                ->first();

            if ($item) {
                if ($item->stock === 0) {
                    throw new \RuntimeException('This item is currently out of stock.');
                }
                $price = $item->price_coins > 0 ? $item->price_coins : match ($itemType) {
                    'accessory' => $this->itemService->getAccessoryPrice($itemKey),
                    'emote' => 20,
                    default => 10,
                };
                $minStreak = $item->min_streak_required;
            } else {
                $price = match ($itemType) {
                    'accessory' => $this->itemService->getAccessoryPrice($itemKey),
                    'emote' => 20,
                    default => 10,
                };
                $minStreak = 0;
            }

            if ($minStreak > 0 && $pet->current_streak < $minStreak) {
                throw new \RuntimeException("Minimum listening streak of {$minStreak} days required to unlock this item.");
            }

            $unlockedKey = match ($itemType) {
                'accessory' => 'unlocked_accessories',
                'emote' => 'unlocked_emotes',
                default => 'unlocked_accessories',
            };

            $currentList = (array) ($pet->{$unlockedKey} ?? []);
            if (in_array($itemKey, $currentList, true)) {
                return [
                    'pet' => $this->getPetData($userId),
                    'message' => 'Item already unlocked.',
                    'already_owned' => true,
                ];
            }

            // Verify balance and lock row before debit to prevent overdraw across concurrent xPet purchases
            if ($price > 0) {
                $balance = XLocalUserRewardBalance::where('user_id', $userId)->lockForUpdate()->first();
                if ($balance === null || $balance->coins < $price) {
                    throw new \RuntimeException('Insufficient coins for this purchase.');
                }

                $refId = 'xpet:item:buy:'.Str::uuid();
                $this->currencyService->debit(
                    userId: $userId,
                    amount: $price,
                    type: 'xpet_purchase',
                    source: 'xpet_cosmetic_shop',
                    referenceId: $refId,
                    metadata: ['item_type' => $itemType, 'item_key' => $itemKey, 'price' => $price]
                );
            }

            $currentList[] = $itemKey;
            $pet->{$unlockedKey} = array_values(array_unique($currentList));

            // Auto-equip newly purchased item
            $outfits = (array) ($pet->outfits ?? ['skin' => 'Cat', 'hat' => null, 'emote' => null]);
            if ($itemType === 'accessory') {
                $outfits['hat'] = $itemKey;
            } elseif ($itemType === 'emote') {
                $outfits['emote'] = $itemKey;
                $currentEmotes = is_array($outfits['emotes'] ?? null) ? $outfits['emotes'] : [];
                if (! in_array($itemKey, $currentEmotes, true)) {
                    $currentEmotes[] = $itemKey;
                    $outfits['emotes'] = array_slice(array_values(array_unique($currentEmotes)), 0, 5);
                }
            }
            $pet->outfits = $outfits;
            $pet->save();

            if ($item && $item->stock > 0) {
                $item->decrement('stock');
            }

            return [
                'pet' => $this->getPetData($userId),
                'message' => 'Item purchased and equipped successfully!',
                'price_paid' => $price,
                'item_key' => $itemKey,
                'already_owned' => false,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function rename(int $userId, string $name): array
    {
        $this->assertEnabled();
        $pet = $this->getOrCreatePet($userId);
        $pet->pet_name = trim(mb_substr($name, 0, 50));
        $pet->save();

        return $this->getPetData($userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function updateCustomBubble(int $userId, ?string $bubble): array
    {
        $this->assertEnabled();
        $pet = $this->getOrCreatePet($userId);
        $sanitized = $bubble !== null ? trim(mb_substr($bubble, 0, 35)) : null;
        $pet->custom_bubble = $sanitized ?: null;
        $pet->save();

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

        // Strict ownership enforcement
        $skin = ! empty($outfit['skin'])
            ? (string) $outfit['skin']
            : 'Cat';
        $unlockedSkins = (array) ($pet->unlocked_skins ?? ['Cat']);
        if (! in_array($skin, $unlockedSkins, true)) {
            $skin = 'Cat';
        }

        $unlockedEmotes = (array) ($pet->unlocked_emotes ?? []);
        $emotes = [];
        if (isset($outfit['emotes']) && is_array($outfit['emotes'])) {
            $emotes = array_values(array_filter($outfit['emotes'], fn ($e) => in_array($e, $unlockedEmotes, true)));
            $emotes = array_slice(array_values(array_unique($emotes)), 0, 5);
        } elseif (isset($outfit['emote']) && $outfit['emote'] !== '' && in_array($outfit['emote'], $unlockedEmotes, true)) {
            $emotes = [(string) $outfit['emote']];
        }

        $hat = null;
        if (isset($outfit['hat']) && $outfit['hat'] !== '') {
            $hatName = (string) $outfit['hat'];
            $unlockedHats = (array) ($pet->unlocked_accessories ?? []);
            if (in_array($hatName, $unlockedHats, true)) {
                $hat = $hatName;
            }
        }

        $pet->outfits = [
            'skin' => $skin,
            'hat' => $hat,
            'emote' => $emotes[0] ?? null,
            'emotes' => $emotes,
        ];
        $pet->save();

        return $this->getPetData($userId);
    }

    /**
     * Get active listener companions for the Community Garden.
     *
     * Only the top 50 companions by garden ranking are returned so every public
     * pet is not loaded into memory. The current user is always ranked first;
     * the rest are ordered by evolution stage, current streak, then total EXP.
     *
     * @return list<array<string, mixed>>
     */
    public function getGardenPets(?int $currentUserId = null): array
    {
        $currentUserId ??= auth()->id();
        $currentUserId = $currentUserId !== null ? (int) $currentUserId : 0;

        $pets = XPet::with(['user:id,name,email'])
            ->where('is_hidden_from_garden', false)
            ->orderByRaw(
                "CASE WHEN user_id = ? THEN 0 ELSE 1 END,
                 CASE stage
                     WHEN 'legendary' THEN 1
                     WHEN 'epic' THEN 2
                     WHEN 'rare' THEN 3
                     WHEN 'uncommon' THEN 4
                     WHEN 'common' THEN 5
                     WHEN 'cat' THEN 6
                     ELSE 7
                 END,
                 current_streak DESC,
                 level DESC",
                [$currentUserId]
            )
            ->limit(50)
            ->get();

        $parsedHonorTitles = XPet::resolveHonorTitlesConfig();

        $result = [];
        foreach ($pets as $pet) {
            $user = $pet->user;
            $listenerName = $user ? explode(' ', trim($user->name))[0] : 'Listener';

            $result[] = [
                'id' => $pet->id,
                'user_id' => $pet->user_id,
                'is_current_user' => $currentUserId && (int) $pet->user_id === (int) $currentUserId,
                'listener_name' => $listenerName,
                'listener_full_name' => $user ? $user->name : 'Listener',
                'pet_name' => $pet->pet_name,
                'custom_bubble' => $pet->custom_bubble,
                'stage' => $pet->stage,
                'level' => $pet->level,
                'honor_title' => $pet->resolveHonorTitle($parsedHonorTitles),
                'flame_tier' => $pet->flame_tier,
                'current_streak' => $pet->current_streak,
                'outfits' => $pet->outfits,
            ];
        }

        return $result;
    }
}
