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

        // Sell duplicate Calico skin for common refund (10 coins)
        $response = $this->actingAs($user)->postJson('/api/v1/xpet/gacha/sell', [
            'rarity' => 'common',
            'skin' => 'Calico',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.refund_coins', 10)
            ->assertJsonPath('data.pet.coins', 60);

        $this->assertDatabaseHas('xlocal_user_reward_balances', [
            'user_id' => $user->id,
            'coins' => 60,
        ]);
    }
}
