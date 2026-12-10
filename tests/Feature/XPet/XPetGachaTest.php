<?php

namespace Tests\Feature\XPet;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;
use Tests\TestCase;

class XPetGachaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_roll_adopt_gacha_and_deducts_coins(): void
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
            'name' => 'Calico',
            'item_key' => 'Calico',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/roll', [
            'rarity' => 'common',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.coins_spent', 15)
            ->assertJsonPath('data.pet.coins', 85);

        $this->assertDatabaseHas('xlocal_user_reward_balances', [
            'user_id' => $user->id,
            'coins' => 85,
        ]);
    }

    public function test_duplicate_gacha_roll_allows_selling_for_coin_refund(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 50,
        ]);

        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat', 'Calico'],
            'gacha_duplicates' => ['Calico' => 1],
        ]);

        // Sell duplicate Calico skin (actual rarity in skins.json is 'rare' -> 75 coins refund)
        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/sell', [
            'rarity' => 'rare',
            'skin' => 'Calico',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.refund_coins', 75)
            ->assertJsonPath('data.pet.coins', 125);

        $this->assertDatabaseHas('xlocal_user_reward_balances', [
            'user_id' => $user->id,
            'coins' => 125,
        ]);
    }

    public function test_user_cannot_claim_unowned_skin(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat'],
            'outfits' => ['skin' => 'Cat', 'hat' => null, 'emote' => null],
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/claim', [
            'skin' => 'AttackMechaS.L.A.S.H',
            'equip_now' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'You do not own this companion skin.');

        $pet = XPet::where('user_id', $user->id)->firstOrFail();
        $this->assertNotContains('AttackMechaS.L.A.S.H', (array) $pet->unlocked_skins);
        $this->assertSame('Cat', $pet->outfits['skin']);
    }

    public function test_user_can_claim_and_equip_owned_skin(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat', 'Calico'],
            'outfits' => ['skin' => 'Cat', 'hat' => null, 'emote' => null],
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/claim', [
            'skin' => 'Calico',
            'equip_now' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true);

        $pet = XPet::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Calico', $pet->outfits['skin']);
    }

    public function test_selling_duplicate_derives_refund_from_actual_skin_rarity_ignoring_client_rarity(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 50,
        ]);

        XPetItem::create([
            'name' => 'Calico',
            'item_key' => 'Calico',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);

        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat', 'Calico'],
            'gacha_duplicates' => ['Calico' => 1],
        ]);

        // Attacker supplies rarity=legendary for a common skin; server must only refund common (10 coins)
        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/sell', [
            'rarity' => 'legendary',
            'skin' => 'Calico',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.refund_coins', 10)
            ->assertJsonPath('data.pet.coins', 60);

        // Second sell of the same copy must fail (duplicate count is now 0)
        $secondResponse = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/sell', [
            'rarity' => 'common',
            'skin' => 'Calico',
        ]);

        $secondResponse->assertStatus(422)
            ->assertJsonPath('status', false);
    }
}
