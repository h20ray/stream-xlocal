<?php

namespace Tests\Feature\XPet;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\XPet\Models\XPet;
use Tests\TestCase;

class XPetInteractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_fetch_their_xpet_data_and_starts_as_cat(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->getJson('/api/v1/xpet/me');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.stage', 'cat')
            ->assertJsonPath('data.level', 1)
            ->assertJsonPath('data.total_exp', 0)
            ->assertJsonPath('data.current_streak', 0)
            ->assertJsonPath('data.outfits.skin', 'Cat')
            ->assertJsonPath('data.unlocked_skins', ['Cat']);

        $this->assertDatabaseHas('xpets', [
            'user_id' => $user->id,
            'stage' => 'cat',
        ]);
    }

    public function test_user_can_interact_and_pat_pet(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        // Pat 1: +10 EXP, +5 Coins, mood 80 -> 90
        $response1 = $this->actingAs($user)->postJson('/api/v1/xpet/interact');
        $response1->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.exp_gained', 10)
            ->assertJsonPath('data.coins_gained', 5)
            ->assertJsonPath('data.leveled_up', false)
            ->assertJsonPath('data.mood', 90)
            ->assertJsonPath('data.interaction_count_today', 1)
            ->assertJsonPath('data.max_rewarded_pats', 3)
            ->assertJsonPath('data.can_interact_today', true)
            ->assertJsonPath('data.pet.total_exp', 10)
            ->assertJsonPath('data.pet.coins', 5);

        // Pat 2: +5 EXP, 0 Coins, mood 90 -> 100 (capped)
        $response2 = $this->actingAs($user)->postJson('/api/v1/xpet/interact');
        $response2->assertOk()
            ->assertJsonPath('data.exp_gained', 5)
            ->assertJsonPath('data.coins_gained', 0)
            ->assertJsonPath('data.mood', 100)
            ->assertJsonPath('data.interaction_count_today', 2)
            ->assertJsonPath('data.can_interact_today', true)
            ->assertJsonPath('data.pet.total_exp', 15)
            ->assertJsonPath('data.pet.coins', 5);

        // Pat 3: +5 EXP, 0 Coins, mood 100, can_interact_today becomes false
        $response3 = $this->actingAs($user)->postJson('/api/v1/xpet/interact');
        $response3->assertOk()
            ->assertJsonPath('data.exp_gained', 5)
            ->assertJsonPath('data.coins_gained', 0)
            ->assertJsonPath('data.mood', 100)
            ->assertJsonPath('data.interaction_count_today', 3)
            ->assertJsonPath('data.can_interact_today', false)
            ->assertJsonPath('data.pet.total_exp', 20);

        // Pat 4: cosmetic only (0 EXP, 0 Coins)
        $response4 = $this->actingAs($user)->postJson('/api/v1/xpet/interact');
        $response4->assertOk()
            ->assertJsonPath('data.exp_gained', 0)
            ->assertJsonPath('data.coins_gained', 0)
            ->assertJsonPath('data.mood', 100)
            ->assertJsonPath('data.interaction_count_today', 4)
            ->assertJsonPath('data.can_interact_today', false)
            ->assertJsonPath('data.pet.total_exp', 20);
    }

    public function test_mood_decays_after_inactivity_with_floor_of_30_and_resets_daily_count(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'mood' => 70,
            'interaction_count_today' => 3,
            'last_interaction_at' => now()->subDays(10),
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/xpet/me');
        $response->assertOk()
            ->assertJsonPath('data.mood', 30)
            ->assertJsonPath('data.interaction_count_today', 0)
            ->assertJsonPath('data.can_interact_today', true);
    }

    public function test_user_can_hatch_egg_and_receive_idempotent_welcome_coins(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $meBefore = $this->actingAs($user)->getJson('/api/v1/xpet/me');
        $meBefore->assertOk()
            ->assertJsonPath('data.has_hatched', false)
            ->assertJsonPath('data.coins', 0);

        $hatch1 = $this->actingAs($user)->postJson('/api/v1/xpet/hatch', [
            'pet_name' => 'Neko',
        ]);
        $hatch1->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.welcome_coins', 15)
            ->assertJsonPath('data.already_hatched', false)
            ->assertJsonPath('data.pet.has_hatched', true)
            ->assertJsonPath('data.pet.pet_name', 'Neko')
            ->assertJsonPath('data.pet.coins', 15);

        // Second hatch call is idempotent and awards 0 additional coins
        $hatch2 = $this->actingAs($user)->postJson('/api/v1/xpet/hatch');
        $hatch2->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.welcome_coins', 0)
            ->assertJsonPath('data.already_hatched', true)
            ->assertJsonPath('data.pet.coins', 15);
    }

    public function test_me_endpoint_exposes_evolution_progress_collection_stats_and_gacha_pity(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->getJson('/api/v1/xpet/me');
        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    'mood',
                    'interaction_count_today',
                    'max_rewarded_pats',
                    'has_hatched',
                    'pending_evolution',
                    'evolution_progress' => [
                        'current_stage',
                        'next_stage',
                        'min_day',
                        'max_day',
                        'current_chance',
                        'days_until_window',
                        'days_until_guaranteed',
                        'is_max_stage',
                    ],
                    'collection_stats' => [
                        'skins' => ['owned', 'total', 'by_rarity'],
                        'accessories' => ['owned', 'total'],
                        'emotes' => ['owned', 'total'],
                        'overall_percentage',
                    ],
                    'gacha_config' => [
                        'prices',
                        'refunds',
                        'weights',
                        'pity_thresholds',
                        'pity',
                    ],
                ],
            ])
            ->assertJsonPath('data.evolution_progress.current_stage', 'cat')
            ->assertJsonPath('data.evolution_progress.next_stage', 'common')
            ->assertJsonPath('data.evolution_progress.is_max_stage', false);
    }

    public function test_user_can_rename_companion(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/rename', [
            'name' => 'Mochi',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pet_name', 'Mochi');

        $this->assertDatabaseHas('xpets', [
            'user_id' => $user->id,
            'pet_name' => 'Mochi',
        ]);
    }

    public function test_user_can_set_custom_speech_bubble(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/custom-bubble', [
            'bubble' => 'Vibing in Tokyo 🎧',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.custom_bubble', 'Vibing in Tokyo 🎧');

        $this->assertDatabaseHas('xpets', [
            'user_id' => $user->id,
            'custom_bubble' => 'Vibing in Tokyo 🎧',
        ]);
    }

    public function test_user_cannot_equip_unlocked_skin_or_cosmetic(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat'],
            'unlocked_accessories' => ['PartyHat'],
            'unlocked_emotes' => ['FaceHeartSmileEmoji'],
        ]);

        // Attempting to equip unowned skin falls back to Cat
        $response = $this->actingAs($user)->postJson('/api/v1/xpet/outfit', [
            'outfit' => [
                'skin' => 'Dragon', // not unlocked
                'hat' => 'PartyHat', // owned
                'emote' => 'FaceHeartSmileEmoji', // owned
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.outfits.skin', 'Cat')
            ->assertJsonPath('data.outfits.hat', 'PartyHat')
            ->assertJsonPath('data.outfits.emote', 'FaceHeartSmileEmoji');
    }

    public function test_guest_cannot_access_xpet_endpoints(): void
    {
        $this->getJson('/api/v1/xpet/me')->assertStatus(401);
        $this->postJson('/api/v1/xpet/hatch', ['pet_name' => 'Mochi'])->assertStatus(401);
        $this->postJson('/api/v1/xpet/interact')->assertStatus(401);
        $this->postJson('/api/v1/xpet/quest/claim')->assertStatus(401);
        $this->postJson('/api/v1/xpet/gacha/roll', ['rarity' => 'common'])->assertStatus(401);
    }

    public function test_mutating_xpet_endpoints_return_403_when_plugin_is_disabled(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        Setting::set('xpet_enabled', 'false');

        $endpoints = [
            ['/api/v1/xpet/hatch', ['pet_name' => 'Neko']],
            ['/api/v1/xpet/evolution/ack', []],
            ['/api/v1/xpet/interact', []],
            ['/api/v1/xpet/rename', ['name' => 'Mochi']],
            ['/api/v1/xpet/custom-bubble', ['bubble' => 'Hi']],
            ['/api/v1/xpet/outfit', ['outfit' => ['skin' => 'Cat']]],
            ['/api/v1/xpet/purchase', ['type' => 'accessory', 'item_key' => 'PartyHat']],
            ['/api/v1/xpet/quest/claim', []],
            ['/api/v1/xpet/gacha/roll', ['rarity' => 'common']],
            ['/api/v1/xpet/gacha/claim', ['skin' => 'Cat']],
            ['/api/v1/xpet/gacha/sell', ['rarity' => 'common', 'skin' => 'Cat']],
            ['/api/v1/xpet/gacha/sell-all', []],
        ];

        foreach ($endpoints as [$uri, $payload]) {
            $this->actingAs($user)
                ->postJson($uri, $payload)
                ->assertStatus(403)
                ->assertJsonPath('status', false);
        }
    }

    public function test_hatch_validates_pet_name_max_length_and_does_not_overwrite_when_already_hatched(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        // Over 50 characters fails validation
        $this->actingAs($user)
            ->postJson('/api/v1/xpet/hatch', ['pet_name' => str_repeat('a', 51)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pet_name']);

        // Exactly 50 characters succeeds on first hatch
        $exactName = str_repeat('b', 50);
        $this->actingAs($user)
            ->postJson('/api/v1/xpet/hatch', ['pet_name' => $exactName])
            ->assertOk()
            ->assertJsonPath('data.already_hatched', false)
            ->assertJsonPath('data.pet.pet_name', $exactName);

        // Subsequent hatch call must not mutate pet_name
        $this->actingAs($user)
            ->postJson('/api/v1/xpet/hatch', ['pet_name' => 'NewName'])
            ->assertOk()
            ->assertJsonPath('data.already_hatched', true)
            ->assertJsonPath('data.welcome_coins', 0)
            ->assertJsonPath('data.pet.pet_name', $exactName);
    }
}
