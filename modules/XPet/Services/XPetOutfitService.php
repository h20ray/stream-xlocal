<?php

namespace Modules\XPet\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;

class XPetOutfitService
{
    public function __construct(
        private readonly XLocalRewardCurrencyService $currencyService,
        private readonly XPetItemService $itemService
    ) {}

    /**
     * Purchase a cosmetic accessory or emote using shared Coins.
     *
     * Returns purchase outcome without hydrated pet payload so the caller
     * (`XPetService`) can load `getPetData()` outside the transaction.
     *
     * @return array<string, mixed>
     */
    public function purchaseItem(XPet $ensuredPet, int $userId, string $itemType, string $itemKey): array
    {
        if ($itemType === 'skin') {
            throw new \RuntimeException('Skins are unlocked through evolution or adopted via Gacha. They cannot be purchased directly.');
        }

        if (! $this->itemService->itemExists($itemType, $itemKey)) {
            throw new \RuntimeException('Unknown cosmetic item.');
        }

        return DB::transaction(function () use ($userId, $itemType, $itemKey): array {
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
                'message' => 'Item purchased and equipped successfully!',
                'price_paid' => $price,
                'item_key' => $itemKey,
                'already_owned' => false,
            ];
        });
    }

    public function rename(XPet $pet, string $name): void
    {
        $pet->pet_name = trim(mb_substr($name, 0, 50));
        $pet->save();
    }

    public function updateCustomBubble(XPet $pet, ?string $bubble): void
    {
        $sanitized = $bubble !== null ? trim(mb_substr($bubble, 0, 35)) : null;
        $pet->custom_bubble = $sanitized ?: null;
        $pet->save();
    }

    /**
     * @param  array<string, mixed>  $outfit
     */
    public function updateOutfit(XPet $pet, array $outfit): void
    {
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
    }
}
