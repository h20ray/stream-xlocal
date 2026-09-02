<?php

namespace Modules\XPet\Services;

use Modules\XPet\Models\XPetItem;

class XPetItemService
{
    /** @var array<string, string>|null */
    private static ?array $accessoriesData = null;

    /** @var array<string, string>|null */
    private static ?array $skinsData = null;

    /** @var array<string, string>|null */
    private static ?array $emotesData = null;

    public function getAccessoryPrice(string $itemKey): int
    {
        $this->ensureAccessoriesLoaded();

        $rarity = self::$accessoriesData[$itemKey] ?? 'common';

        return match ($rarity) {
            'legendary' => 300,
            'epic' => 150,
            'rare' => 75,
            'uncommon' => 30,
            'common' => 10,
            default => 10,
        };
    }

    public function getSkinRarity(string $skinName): string
    {
        $dbRarity = XPetItem::skins()->where('name', $skinName)->value('rarity');
        if ($dbRarity) {
            return strtolower((string) $dbRarity);
        }

        $this->ensureSkinsLoaded();

        return self::$skinsData[$skinName] ?? 'common';
    }

    /**
     * Check whether a cosmetic item key is known, either in the database or in
     * the static JSON data files used by the client sprite library.
     */
    public function itemExists(string $type, string $itemKey): bool
    {
        $known = XPetItem::where('type', $type)
            ->where(function ($q) use ($itemKey) {
                $q->where('name', $itemKey)->orWhere('item_key', $itemKey);
            })
            ->exists();

        if ($known) {
            return true;
        }

        if ($type === 'accessory') {
            $this->ensureAccessoriesLoaded();

            return isset(self::$accessoriesData[$itemKey]);
        }

        if ($type === 'emote') {
            $this->ensureEmotesLoaded();

            return isset(self::$emotesData[$itemKey]);
        }

        if ($type === 'skin') {
            $this->ensureSkinsLoaded();

            return isset(self::$skinsData[$itemKey]);
        }

        return false;
    }

    private function ensureEmotesLoaded(): void
    {
        if (self::$emotesData !== null) {
            return;
        }

        $path = resource_path('js/components/xpet/data/emotes.json');
        if (file_exists($path)) {
            $json = json_decode((string) file_get_contents($path), true);
            if (is_array($json)) {
                $map = [];
                foreach ($json as $emote) {
                    if (isset($emote['name'])) {
                        $map[$emote['name']] = strtolower((string) ($emote['rarity'] ?? 'common'));
                    }
                }
                self::$emotesData = $map;
            }
        }
        self::$emotesData ??= [];
    }

    private function ensureAccessoriesLoaded(): void
    {
        if (self::$accessoriesData !== null) {
            return;
        }

        $path = resource_path('js/components/xpet/data/accessories.json');
        if (file_exists($path)) {
            $json = json_decode((string) file_get_contents($path), true);
            if (is_array($json)) {
                $map = [];
                foreach ($json as $acc) {
                    if (isset($acc['name'], $acc['rarity'])) {
                        $map[$acc['name']] = strtolower((string) $acc['rarity']);
                    }
                }
                self::$accessoriesData = $map;
            }
        }
        self::$accessoriesData ??= [];
    }

    private function ensureSkinsLoaded(): void
    {
        if (self::$skinsData !== null) {
            return;
        }

        $path = resource_path('js/components/xpet/data/skins.json');
        if (file_exists($path)) {
            $json = json_decode((string) file_get_contents($path), true);
            if (is_array($json)) {
                $map = [];
                foreach ($json as $skin) {
                    if (isset($skin['name'], $skin['rarity'])) {
                        $map[$skin['name']] = strtolower((string) $skin['rarity']);
                    }
                }
                self::$skinsData = $map;
            }
        }
        self::$skinsData ??= [];
    }
}
