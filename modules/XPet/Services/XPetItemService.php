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
     * Batch-resolve skin rarities in a single query, falling back to skins.json.
     *
     * @param  list<string>  $skinNames
     * @return array<string, string>
     */
    public function getSkinRarities(array $skinNames): array
    {
        $uniqueNames = array_values(array_unique(array_filter(array_map('strval', $skinNames))));
        if ($uniqueNames === []) {
            return [];
        }

        $dbRarities = XPetItem::skins()
            ->whereIn('name', $uniqueNames)
            ->pluck('rarity', 'name')
            ->all();

        $this->ensureSkinsLoaded();

        $resolved = [];
        foreach ($uniqueNames as $name) {
            if (isset($dbRarities[$name]) && $dbRarities[$name] !== '') {
                $resolved[$name] = strtolower((string) $dbRarities[$name]);
            } else {
                $resolved[$name] = self::$skinsData[$name] ?? 'common';
            }
        }

        return $resolved;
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

    /**
     * Compute collection / Dex progress statistics across skins, accessories, and emotes.
     *
     * @param  array<array-key, string>  $ownedSkins
     * @param  array<array-key, string>  $ownedAccessories
     * @param  array<array-key, string>  $ownedEmotes
     * @return array{
     *     skins: array{owned: int, total: int, by_rarity: array<string, array{owned: int, total: int}>},
     *     accessories: array{owned: int, total: int},
     *     emotes: array{owned: int, total: int},
     *     overall_percentage: float
     * }
     */
    public function getCollectionStats(array $ownedSkins, array $ownedAccessories, array $ownedEmotes): array
    {
        $this->ensureSkinsLoaded();
        $this->ensureAccessoriesLoaded();
        $this->ensureEmotesLoaded();

        $skinsCatalog = self::$skinsData ?? [];
        $accessoriesCatalog = self::$accessoriesData ?? [];
        $emotesCatalog = self::$emotesData ?? [];

        // Merge active DB items so custom/admin-added items are reflected in totals.
        $dbItems = XPetItem::query()
            ->where('is_active', true)
            ->get(['name', 'type', 'rarity']);

        foreach ($dbItems as $item) {
            $name = (string) $item->name;
            $rarity = strtolower((string) ($item->rarity ?: 'common'));
            if ($item->type === 'skin') {
                $skinsCatalog[$name] = $rarity;
            } elseif ($item->type === 'accessory') {
                $accessoriesCatalog[$name] = $rarity;
            } elseif ($item->type === 'emote') {
                $emotesCatalog[$name] = $rarity;
            }
        }

        $rarities = ['common', 'uncommon', 'rare', 'epic', 'legendary'];
        $byRarity = [];
        foreach ($rarities as $r) {
            $byRarity[$r] = ['owned' => 0, 'total' => 0];
        }

        foreach ($skinsCatalog as $rarity) {
            if (! isset($byRarity[$rarity])) {
                $byRarity[$rarity] = ['owned' => 0, 'total' => 0];
            }
            $byRarity[$rarity]['total'] += 1;
        }

        $uniqueOwnedSkins = array_values(array_unique(array_map('strval', $ownedSkins)));
        $ownedSkinsCount = 0;
        foreach ($uniqueOwnedSkins as $skinName) {
            if (isset($skinsCatalog[$skinName])) {
                $ownedSkinsCount += 1;
                $rarity = $skinsCatalog[$skinName];
                if (! isset($byRarity[$rarity])) {
                    $byRarity[$rarity] = ['owned' => 0, 'total' => 0];
                }
                $byRarity[$rarity]['owned'] += 1;
            }
        }

        $uniqueOwnedAccessories = array_values(array_unique(array_map('strval', $ownedAccessories)));
        $ownedAccessoriesCount = 0;
        foreach ($uniqueOwnedAccessories as $accName) {
            if (isset($accessoriesCatalog[$accName])) {
                $ownedAccessoriesCount += 1;
            }
        }

        $uniqueOwnedEmotes = array_values(array_unique(array_map('strval', $ownedEmotes)));
        $ownedEmotesCount = 0;
        foreach ($uniqueOwnedEmotes as $emoteName) {
            if (isset($emotesCatalog[$emoteName])) {
                $ownedEmotesCount += 1;
            }
        }

        $totalSkins = count($skinsCatalog);
        $totalAccessories = count($accessoriesCatalog);
        $totalEmotes = count($emotesCatalog);

        $totalOwned = $ownedSkinsCount + $ownedAccessoriesCount + $ownedEmotesCount;
        $totalAll = $totalSkins + $totalAccessories + $totalEmotes;
        $overallPercentage = $totalAll > 0 ? round(($totalOwned / $totalAll) * 100, 1) : 0.0;

        return [
            'skins' => [
                'owned' => $ownedSkinsCount,
                'total' => $totalSkins,
                'by_rarity' => $byRarity,
            ],
            'accessories' => [
                'owned' => $ownedAccessoriesCount,
                'total' => $totalAccessories,
            ],
            'emotes' => [
                'owned' => $ownedEmotesCount,
                'total' => $totalEmotes,
            ],
            'overall_percentage' => $overallPercentage,
        ];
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
