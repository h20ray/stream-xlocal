<?php

namespace Modules\XPet\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\XPet\Models\XPetItem;

class XPetItemSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Accessories (Hats)
        $accPath = resource_path('js/components/xpet/data/accessories.json');
        if (file_exists($accPath)) {
            $accessories = json_decode((string) file_get_contents($accPath), true) ?: [];
            foreach ($accessories as $acc) {
                if (isset($acc['name'])) {
                    $rarity = strtolower((string) ($acc['rarity'] ?? 'common'));
                    $price = match ($rarity) {
                        'legendary' => 300,
                        'epic' => 150,
                        'rare' => 75,
                        'uncommon' => 30,
                        default => 10,
                    };
                    $minStreak = match ($rarity) {
                        'legendary' => 50,
                        'epic' => 30,
                        'rare' => 15,
                        'uncommon' => 5,
                        default => 0,
                    };

                    XPetItem::updateOrCreate(
                        ['name' => $acc['name']],
                        [
                            'item_key' => $acc['name'],
                            'type' => 'accessory',
                            'rarity' => $rarity,
                            'price_coins' => $price,
                            'min_streak_required' => $minStreak,
                            'stock' => -1,
                            'is_custom' => false,
                            'is_active' => true,
                            'drop_weight' => 100,
                        ]
                    );
                }
            }
        }

        // 2. Seed Emotes
        $emotesPath = resource_path('js/components/xpet/data/emotes.json');
        if (file_exists($emotesPath)) {
            $emotes = json_decode((string) file_get_contents($emotesPath), true) ?: [];
            foreach ($emotes as $emote) {
                if (isset($emote['name'])) {
                    XPetItem::updateOrCreate(
                        ['name' => $emote['name']],
                        [
                            'item_key' => $emote['name'],
                            'type' => 'emote',
                            'rarity' => 'common',
                            'price_coins' => 20,
                            'min_streak_required' => 0,
                            'stock' => -1,
                            'is_custom' => false,
                            'is_active' => true,
                            'drop_weight' => 100,
                        ]
                    );
                }
            }
        }

        // 3. Seed Skins
        $skinsPath = resource_path('js/components/xpet/data/skins.json');
        if (file_exists($skinsPath)) {
            $skins = json_decode((string) file_get_contents($skinsPath), true) ?: [];
            foreach ($skins as $skin) {
                if (isset($skin['name'])) {
                    $rarity = strtolower((string) ($skin['rarity'] ?? 'common'));
                    XPetItem::updateOrCreate(
                        ['name' => $skin['name']],
                        [
                            'item_key' => $skin['name'],
                            'type' => 'skin',
                            'rarity' => $rarity,
                            'price_coins' => 0, // Skins are not directly bought
                            'min_streak_required' => 0,
                            'stock' => -1,
                            'is_custom' => false,
                            'is_active' => true,
                            'drop_weight' => 100,
                        ]
                    );
                }
            }
        }
    }
}
