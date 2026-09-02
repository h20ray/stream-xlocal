<?php

namespace Tests\Feature\XPet;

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

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/interact');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.exp_gained', 10)
            ->assertJsonPath('data.pet.total_exp', 10);

        // Interacting a second time on the same day gives 0 additional EXP
        $response2 = $this->actingAs($user)->postJson('/api/v1/xpet/interact');
        $response2->assertOk()
            ->assertJsonPath('data.exp_gained', 0)
            ->assertJsonPath('data.pet.total_exp', 10);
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
}
