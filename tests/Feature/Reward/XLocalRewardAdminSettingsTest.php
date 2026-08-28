<?php

namespace Tests\Feature\Reward;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class XLocalRewardAdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_reward_admin_settings(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->actingAs($user);

        $response = $this->get('/admin/reward/settings');
        $response->assertStatus(403);
    }

    public function test_admin_can_access_and_update_reward_admin_settings(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $getResponse = $this->get('/admin/reward/settings');
        $getResponse->assertStatus(200);

        $postResponse = $this->post('/admin/reward/settings', [
            'points_per_minute' => 2,
            'xp_per_minute' => 2,
            'coins_per_chunk' => 1,
            'max_daily_listening_coins' => 30,
            'happy_hour_enabled' => true,
            'happy_hour_start' => '18:00',
            'happy_hour_end' => '21:00',
            'happy_hour_multiplier' => 2,
            'reward_interval_seconds' => 300,
            'heartbeat_interval_seconds' => 15,
            'max_heartbeat_delta_seconds' => 30,
            'session_expiration_seconds' => 60,
            'min_streak_qualifying_seconds' => 300,
            'max_daily_eligible_seconds' => 28800,
            'ptcg_daily_claim_bonus' => 600,
            'ptcg_pack_cost' => 150,
        ]);

        $postResponse->assertRedirect();
        $postResponse->assertSessionHasNoErrors();

        $this->assertEquals('1', Setting::get('xlocal_reward_coins_per_chunk'));
        $this->assertEquals('30', Setting::get('xlocal_reward_max_daily_listening_coins'));
        $this->assertEquals('1', Setting::get('xlocal_reward_happy_hour_enabled'));
        $this->assertEquals('18:00', Setting::get('xlocal_reward_happy_hour_start'));
        $this->assertEquals('21:00', Setting::get('xlocal_reward_happy_hour_end'));
        $this->assertEquals('2', Setting::get('xlocal_reward_happy_hour_multiplier'));
        $this->assertEquals('30', Setting::get('xlocal_reward_max_heartbeat_delta_seconds'));
        $this->assertEquals('600', Setting::get('xlocal_reward_ptcg_daily_claim_bonus'));
        $this->assertEquals('150', Setting::get('xlocal_reward_ptcg_pack_cost'));
    }
}
