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

    public function test_user_can_multi_pull_five_boxes_and_auto_sell_duplicates(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 200,
        ]);

        // Seed only 1 common skin (Calico) and force 100% common weight so 4 of 5 pulls are guaranteed duplicates
        config()->set('xpet.gacha_weights.common', [
            'common' => 100,
            'uncommon' => 0,
            'rare' => 0,
            'epic' => 0,
            'legendary' => 0,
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
            'count' => 5,
            'auto_sell_duplicates' => true,
        ]);

        // 5 * 15 = 75 cost; 4 duplicates * 10 refund = 40 refunded -> net 200 - 75 + 40 = 165 coins
        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total_cost', 75)
            ->assertJsonPath('data.coins_refunded_total', 40)
            ->assertJsonPath('data.pet.coins', 165)
            ->assertJsonCount(5, 'data.results');

        $pet = XPet::where('user_id', $user->id)->firstOrFail();
        $this->assertEmpty($pet->gacha_duplicates);
    }

    public function test_gacha_pity_guarantees_tier_rarity_at_threshold_and_resets_counter(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 500,
        ]);

        XPetItem::create([
            'name' => 'RareCatTest',
            'item_key' => 'RareCatTest',
            'type' => 'skin',
            'rarity' => 'rare',
            'price_coins' => 0,
        ]);

        // Set pity counter to 7 (threshold for rare is 8)
        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat'],
            'gacha_pity' => ['rare' => 7, 'epic' => 0, 'legendary' => 0],
        ]);

        // Force normal weights to 100% common, so ONLY pity can award a rare skin
        config()->set('xpet.gacha_weights.rare', [
            'common' => 100,
            'uncommon' => 0,
            'rare' => 0,
            'epic' => 0,
            'legendary' => 0,
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/roll', [
            'rarity' => 'rare',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pity_triggered', true)
            ->assertJsonPath('data.rolled_rarity', 'rare')
            ->assertJsonPath('data.rolled_skin', 'RareCatTest')
            ->assertJsonPath('data.pity.rare', 0);
    }

    public function test_user_can_sell_all_duplicates_atomically(): void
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
            'name' => 'CommonCatA',
            'item_key' => 'CommonCatA',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);
        XPetItem::create([
            'name' => 'RareCatB',
            'item_key' => 'RareCatB',
            'type' => 'skin',
            'rarity' => 'rare',
            'price_coins' => 0,
        ]);

        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat', 'CommonCatA', 'RareCatB'],
            'gacha_duplicates' => ['CommonCatA' => 2, 'RareCatB' => 1],
        ]);

        // 2 * 10 + 1 * 75 = 95 coins refunded -> 50 + 95 = 145
        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/sell-all');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.sold_count', 3)
            ->assertJsonPath('data.coins_refunded', 95)
            ->assertJsonPath('data.pet.coins', 145)
            ->assertJsonPath('data.pet.gacha_duplicates', []);
    }

    public function test_invalid_count_and_insufficient_coins_on_five_pull_fail_validation_or_debit(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 50, // 5x common costs 75 coins
        ]);

        // Invalid count (must be 1 or 5)
        $this->actingAs($user)->postJson('/api/v1/xpet/gacha/roll', [
            'rarity' => 'common',
            'count' => 3,
        ])->assertStatus(422)->assertJsonValidationErrors(['count']);

        // Insufficient coins on 5x pull
        $this->actingAs($user)->postJson('/api/v1/xpet/gacha/roll', [
            'rarity' => 'common',
            'count' => 5,
        ])->assertStatus(422)->assertJsonPath('status', false);

        $this->assertDatabaseHas('xlocal_user_reward_balances', [
            'user_id' => $user->id,
            'coins' => 50,
        ]);
    }

    public function test_sell_all_with_zero_duplicates_returns_zero_without_error(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat'],
            'gacha_duplicates' => [],
        ]);

        $this->actingAs($user)->postJson('/api/v1/xpet/gacha/sell-all')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.sold_count', 0)
            ->assertJsonPath('data.coins_refunded', 0);
    }

    public function test_five_pull_without_auto_sell_stores_duplicates(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 200,
        ]);

        XPetItem::create([
            'name' => 'OnlyCommonCat',
            'item_key' => 'OnlyCommonCat',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);

        XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'unlocked_skins' => ['Cat', 'OnlyCommonCat'],
            'gacha_duplicates' => [],
        ]);

        config()->set('xpet.gacha_weights.common', [
            'common' => 100,
            'uncommon' => 0,
            'rare' => 0,
            'epic' => 0,
            'legendary' => 0,
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/roll', [
            'rarity' => 'common',
            'count' => 5,
            'auto_sell_duplicates' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total_cost', 75)
            ->assertJsonPath('data.coins_refunded_total', 0)
            ->assertJsonPath('data.pet.coins', 125)
            ->assertJsonCount(5, 'data.results');

        $pet = XPet::where('user_id', $user->id)->firstOrFail();
        $totalDupes = array_sum((array) $pet->gacha_duplicates);
        $this->assertGreaterThan(0, $totalDupes);
    }

    public function test_pity_increments_on_miss_and_resets_on_natural_hit(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 500,
        ]);

        XPetItem::create([
            'name' => 'CommonMissCat',
            'item_key' => 'CommonMissCat',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);
        XPetItem::create([
            'name' => 'RareNaturalCat',
            'item_key' => 'RareNaturalCat',
            'type' => 'skin',
            'rarity' => 'rare',
            'price_coins' => 0,
        ]);

        // 1. Miss on rare drawer (100% common) increments pity.rare to 1
        config()->set('xpet.gacha_weights.rare', [
            'common' => 100,
            'uncommon' => 0,
            'rare' => 0,
            'epic' => 0,
            'legendary' => 0,
        ]);

        $miss = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/roll', [
            'rarity' => 'rare',
        ]);
        $miss->assertOk()
            ->assertJsonPath('data.pity_triggered', false)
            ->assertJsonPath('data.pity.rare', 1);

        // 2. Natural hit on rare drawer (100% rare) resets pity.rare to 0
        config()->set('xpet.gacha_weights.rare', [
            'common' => 0,
            'uncommon' => 0,
            'rare' => 100,
            'epic' => 0,
            'legendary' => 0,
        ]);

        $hit = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/roll', [
            'rarity' => 'rare',
        ]);
        $hit->assertOk()
            ->assertJsonPath('data.pity_triggered', false)
            ->assertJsonPath('data.rolled_rarity', 'rare')
            ->assertJsonPath('data.pity.rare', 0);
    }
}
