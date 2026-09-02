<?php

namespace Tests\Feature\XPet;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\XPet\Models\XPetItem;
use Tests\TestCase;

class XPetEconomyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_purchase_accessory_with_coins(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 100,
        ]);

        XPetItem::create([
            'name' => 'PartyHat',
            'item_key' => 'PartyHat',
            'type' => 'accessory',
            'rarity' => 'common',
            'price_coins' => 25,
            'stock' => 5,
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/purchase', [
            'type' => 'accessory',
            'item_key' => 'PartyHat',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.price_paid', 25)
            ->assertJsonPath('data.pet.coins', 75)
            ->assertJsonPath('data.pet.outfits.hat', 'PartyHat');

        $this->assertDatabaseHas('xlocal_user_reward_balances', [
            'user_id' => $user->id,
            'coins' => 75,
        ]);

        $this->assertDatabaseHas('xpet_items', [
            'name' => 'PartyHat',
            'stock' => 4,
        ]);
    }

    public function test_purchase_fails_when_user_has_insufficient_coins(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 5,
        ]);

        XPetItem::create([
            'name' => 'Crown',
            'item_key' => 'Crown',
            'type' => 'accessory',
            'rarity' => 'legendary',
            'price_coins' => 300,
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/purchase', [
            'type' => 'accessory',
            'item_key' => 'Crown',
        ]);

        $response->assertStatus(422);
    }

    public function test_skins_cannot_be_purchased_directly(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 1000,
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/purchase', [
            'type' => 'skin',
            'item_key' => 'Dragon',
        ]);

        $response->assertStatus(422);
    }
}
