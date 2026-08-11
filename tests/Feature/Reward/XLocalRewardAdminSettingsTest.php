<?php

namespace Tests\Feature\Reward;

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
            'reward_interval_seconds' => 300,
            'heartbeat_interval_seconds' => 15,
            'session_expiration_seconds' => 60,
            'min_streak_qualifying_seconds' => 300,
            'max_daily_eligible_seconds' => 28800,
        ]);

        $postResponse->assertRedirect();
        $postResponse->assertSessionHasNoErrors();
    }
}
