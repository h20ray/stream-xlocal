<?php

namespace Tests\Feature\XPet;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Services\XLocalListeningRewardService;
use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;
use Modules\XPet\Services\XPetGrowthService;
use Modules\XPet\Services\XPetService;
use Tests\TestCase;

class XPetEvolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_listening_day_advances_streak_and_awards_exp_and_coins(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $petService = app(XPetService::class);

        $result = $petService->recordListeningDay($user->id, now()->toDateString());

        $this->assertEquals(1, $result['current_streak']);
        $this->assertEquals(50, $result['exp_gained']);
        $this->assertEquals(25, $result['coins_gained']);

        $pet = XPet::where('user_id', $user->id)->first();
        $this->assertEquals(1, $pet->current_streak);
        $this->assertEquals(50, $pet->total_exp);
    }

    public function test_organic_evolution_triggers_when_reaching_pity_milestone(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XPetItem::create([
            'name' => 'Calico',
            'item_key' => 'Calico',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);

        $pet = XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'current_streak' => 9, // Milestone max_day for cat -> common is 10
            'last_listening_date' => now()->subDay()->toDateString(),
            'unlocked_skins' => ['Cat'],
        ]);

        $petService = app(XPetService::class);
        $result = $petService->recordListeningDay($user->id, now()->toDateString());

        $this->assertEquals(10, $result['current_streak']);
        $this->assertTrue($result['evolved']);
        $this->assertEquals('common', $result['evolution']['new_stage']);
        $this->assertContains($result['evolution']['new_skin'], ['Calico']);

        $pet->refresh();
        $this->assertEquals('common', $pet->stage);
        $this->assertContains('Calico', $pet->unlocked_skins);
        $this->assertIsArray($pet->pending_evolution);
        $this->assertSame('cat', $pet->pending_evolution['from_stage']);
        $this->assertSame('common', $pet->pending_evolution['to_stage']);
        $this->assertSame('Calico', $pet->pending_evolution['unlocked_skin']);

        // Acknowledge clears pending_evolution
        $ackResponse = $this->actingAs($user)->postJson('/api/v1/xpet/evolution/ack');
        $ackResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pet.pending_evolution', null);

        $pet->refresh();
        $this->assertNull($pet->pending_evolution);
    }

    public function test_listening_reward_evaluation_returns_xpet_celebration_payload(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $session = XLocalListeningSession::create([
            'user_id' => $user->id,
            'station_id' => 1,
            'started_at' => now()->subMinutes(15),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 600,
            'rewarded_seconds' => 0,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
        ]);

        /** @var XLocalListeningRewardService $rewardService */
        $rewardService = app(XLocalListeningRewardService::class);
        $result = $rewardService->evaluateAndAward($session);

        $this->assertSame(1, $result['rewarded_chunks']);
        $this->assertIsArray($result['xpet']);
        $this->assertSame(1, $result['xpet']['current_streak']);
        $this->assertSame(50, $result['xpet']['exp_gained']);
        $this->assertSame(25, $result['xpet']['coins_gained']);
    }

    public function test_record_listening_day_respects_custom_quest_setting_rewards(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        Setting::set('xpet_daily_listening_reward_coins', '40');
        Setting::set('xpet_daily_listening_reward_exp', '80');

        /** @var XPetService $petService */
        $petService = app(XPetService::class);
        $result = $petService->recordListeningDay($user->id, now()->toDateString());

        $this->assertSame(80, $result['exp_gained']);
        $this->assertSame(40, $result['coins_gained']);
    }

    public function test_evolution_progress_reports_max_stage_for_legendary_pet(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $pet = XPet::create([
            'user_id' => $user->id,
            'stage' => XPet::STAGE_LEGENDARY,
            'current_streak' => 150,
        ]);

        /** @var XPetGrowthService $growthService */
        $growthService = app(XPetGrowthService::class);
        $progress = $growthService->getEvolutionProgress($pet);

        $this->assertSame(XPet::STAGE_LEGENDARY, $progress['current_stage']);
        $this->assertNull($progress['next_stage']);
        $this->assertTrue($progress['is_max_stage']);
        $this->assertSame(0.0, $progress['current_chance']);
        $this->assertSame(0, $progress['days_until_window']);
        $this->assertSame(0, $progress['days_until_guaranteed']);
    }

    public function test_http_heartbeat_integration_returns_aligned_xpet_payload_and_short_circuits_same_day(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        XPetItem::create([
            'name' => 'Calico',
            'item_key' => 'Calico',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);

        XPet::create([
            'user_id' => $user->id,
            'stage' => XPet::STAGE_CAT,
            'current_streak' => 9, // Max day for cat -> common is 10
            'last_listening_date' => now()->subDay()->toDateString(),
            'unlocked_skins' => ['Cat'],
        ]);

        $session = XLocalListeningSession::create([
            'user_id' => $user->id,
            'station_id' => 1,
            'started_at' => now()->subMinutes(10),
            'last_heartbeat_at' => now()->subSeconds(20),
            'eligible_seconds' => 580,
            'rewarded_seconds' => 0,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
        ]);

        // First heartbeat pushes eligible_seconds to 600 -> awards 1 chunk & evolves pet
        $response1 = $this->actingAs($user)->postJson("/api/v1/listening/sessions/{$session->id}/heartbeat", [
            'sequence' => 1,
        ]);

        $response1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reward.rewarded_chunks', 1)
            ->assertJsonPath('reward.xpet.evolved', true)
            ->assertJsonPath('reward.xpet.from_stage', 'cat')
            ->assertJsonPath('reward.xpet.to_stage', 'common')
            ->assertJsonPath('reward.xpet.unlocked_skin', 'Calico')
            ->assertJsonPath('reward.xpet.pending_evolution.to_stage', 'common')
            ->assertJsonPath('reward.xpet.pending_evolution.unlocked_skin', 'Calico');

        // Advance session to trigger a second chunk on the same day -> short-circuits recordListeningDay
        $session->refresh();
        $session->update([
            'eligible_seconds' => 1180,
            'last_heartbeat_at' => now()->subSeconds(20),
        ]);

        $response2 = $this->actingAs($user)->postJson("/api/v1/listening/sessions/{$session->id}/heartbeat", [
            'sequence' => 2,
        ]);

        $response2->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reward.rewarded_chunks', 1)
            ->assertJsonPath('reward.xpet.already_recorded', true)
            ->assertJsonPath('reward.xpet.pet', null)
            ->assertJsonPath('reward.xpet.evolved', false);
    }
}
