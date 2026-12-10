<?php

namespace Tests\Feature\Reward;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalListeningRewardService;
use Modules\Reward\Services\XLocalListeningValidationService;
use Tests\TestCase;

class ListeningRewardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => UserRole::User]);
        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Reward Test Station',
            'slug' => 'reward-test-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.example.com/radio.mp3',
        ]);
    }

    public function test_happy_path_session_heartbeat_and_reward_accumulation(): void
    {
        $this->actingAs($this->user);

        // 1. Start session
        $response = $this->postJson('/api/v1/listening/sessions', [
            'station_id' => $this->station->id,
        ]);

        $response->assertStatus(200);
        $sessionId = $response->json('session.id');
        $this->assertNotNull($sessionId);

        $session = XLocalListeningSession::find($sessionId);
        $this->assertEquals(XLocalListeningSession::STATUS_ACTIVE, $session->status);
        $this->assertEquals(0, $session->eligible_seconds);

        // 2. Simulate heartbeats over time up to 600 eligible seconds (10 minutes)
        for ($i = 1; $i <= 20; $i++) {
            $session->refresh();
            $session->update(['last_heartbeat_at' => now()->subSeconds(30)]);

            $hbResponse = $this->postJson("/api/v1/listening/sessions/{$sessionId}/heartbeat", [
                'sequence' => $i,
            ]);

            $hbResponse->assertStatus(200);
        }

        $session->refresh();
        $this->assertGreaterThanOrEqual(600, $session->eligible_seconds);

        // 3. Verify reward payout
        $balance = XLocalUserRewardBalance::find($this->user->id);
        $this->assertNotNull($balance);
        $this->assertGreaterThanOrEqual(10, $balance->points);
        $this->assertGreaterThanOrEqual(10, $balance->xp);
        $this->assertGreaterThanOrEqual(1, $balance->coins);

        // 4. Verify append-only ledger events (Points, XP, Coins)
        $eventsCount = XLocalRewardEvent::where('user_id', $this->user->id)->count();
        $this->assertGreaterThanOrEqual(3, $eventsCount);

        $coinEvent = XLocalRewardEvent::where('user_id', $this->user->id)
            ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
            ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
            ->first();
        $this->assertNotNull($coinEvent);
        $this->assertGreaterThanOrEqual(1, $coinEvent->amount);
    }

    public function test_idempotency_prevents_duplicate_payouts(): void
    {
        $session = XLocalListeningSession::create([
            'user_id' => $this->user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'started_at' => now()->subMinutes(15),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 600,
            'rewarded_seconds' => 0,
        ]);

        $rewardService = app(XLocalListeningRewardService::class);

        // First evaluation
        $result1 = $rewardService->evaluateAndAward($session);
        $this->assertEquals(1, $result1['rewarded_chunks']);
        $this->assertEquals(10, $result1['points_awarded']);
        $this->assertGreaterThanOrEqual(1, $result1['coins_awarded']);

        // Second evaluation on exact same session state
        $session->refresh();
        $result2 = $rewardService->evaluateAndAward($session);
        $this->assertEquals(0, $result2['rewarded_chunks']);
        $this->assertEquals(0, $result2['points_awarded']);
        $this->assertEquals(0, $result2['coins_awarded']);

        // Listening reward ledger count should strictly be 3 (1 Points + 1 XP + 1 Coins),
        // plus 1 idempotent xPet daily streak bonus (4 total, not duplicated on 2nd evaluation).
        $this->assertEquals(
            3,
            XLocalRewardEvent::where('user_id', $this->user->id)
                ->where('type', XLocalRewardEvent::TYPE_LISTENING_REWARD)
                ->count()
        );
        $this->assertEquals(4, XLocalRewardEvent::where('user_id', $this->user->id)->count());
    }

    public function test_daily_coin_cap_halts_coin_award_while_points_and_xp_continue(): void
    {
        // Seed user with already reached daily coin limit (20 coins)
        for ($i = 0; $i < 20; $i++) {
            XLocalRewardEvent::create([
                'user_id' => $this->user->id,
                'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                'amount' => 1,
                'currency' => XLocalRewardEvent::CURRENCY_COINS,
                'source' => 'listening_session',
                'reference_id' => "seed_coin:{$i}",
                'created_at' => now(),
            ]);
        }

        $session = XLocalListeningSession::create([
            'user_id' => $this->user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'started_at' => now()->subMinutes(15),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 600,
            'rewarded_seconds' => 0,
        ]);

        $rewardService = app(XLocalListeningRewardService::class);
        $result = $rewardService->evaluateAndAward($session);

        $this->assertEquals(1, $result['rewarded_chunks']);
        $this->assertEquals(10, $result['points_awarded']);
        $this->assertEquals(10, $result['xp_awarded']);
        $this->assertEquals(0, $result['coins_awarded']); // Capped!
    }

    public function test_happy_hour_multiplier_applies_correctly(): void
    {
        Setting::set('xpet_enabled', 'false');
        Setting::set('xlocal_reward_happy_hour_enabled', '1');
        Setting::set('xlocal_reward_happy_hour_start', '00:00');
        Setting::set('xlocal_reward_happy_hour_end', '23:59');
        Setting::set('xlocal_reward_happy_hour_multiplier', '2');
        Setting::set('xlocal_reward_coins_per_chunk', '1');

        $session = XLocalListeningSession::create([
            'user_id' => $this->user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'started_at' => now()->subMinutes(15),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 600,
            'rewarded_seconds' => 0,
        ]);

        $rewardService = app(XLocalListeningRewardService::class);
        $this->assertTrue($rewardService->isHappyHour());

        $result = $rewardService->evaluateAndAward($session);

        $this->assertEquals(1, $result['rewarded_chunks']);
        $this->assertEquals(2, $result['coins_awarded']); // 1 base * 2 multiplier = 2 coins

        $balance = XLocalUserRewardBalance::find($this->user->id);
        $this->assertEquals(2, $balance->coins);
    }

    public function test_multi_session_anti_abuse_auto_completes_previous_active_session(): void
    {
        $this->actingAs($this->user);

        // Start Station A
        $res1 = $this->postJson('/api/v1/listening/sessions', ['station_id' => $this->station->id]);
        $sessId1 = $res1->json('session.id');

        // Start Station B for same user
        $stationB = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Station B',
            'slug' => 'station-b',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.example.com/b.mp3',
        ]);

        $res2 = $this->postJson('/api/v1/listening/sessions', ['station_id' => $stationB->id]);
        $sessId2 = $res2->json('session.id');

        // Verify Session 1 is COMPLETED and Session 2 is ACTIVE
        $sess1 = XLocalListeningSession::find($sessId1);
        $sess2 = XLocalListeningSession::find($sessId2);

        $this->assertEquals(XLocalListeningSession::STATUS_COMPLETED, $sess1->status);
        $this->assertEquals(XLocalListeningSession::STATUS_ACTIVE, $sess2->status);

        // Verify only 1 active session exists for this user
        $activeCount = XLocalListeningSession::where('user_id', $this->user->id)
            ->where('status', XLocalListeningSession::STATUS_ACTIVE)
            ->count();
        $this->assertEquals(1, $activeCount);
    }

    public function test_server_ignores_invalid_client_manipulation(): void
    {
        $this->actingAs($this->user);

        $res = $this->postJson('/api/v1/listening/sessions', ['station_id' => $this->station->id]);
        $sessionId = $res->json('session.id');

        // Send heartbeat with fake extra keys
        $hbRes = $this->postJson("/api/v1/listening/sessions/{$sessionId}/heartbeat", [
            'sequence' => 1,
            'eligible_seconds' => 999999,
            'points' => 999999,
            'xp' => 999999,
        ]);

        $hbRes->assertStatus(200);

        $session = XLocalListeningSession::find($sessionId);
        $this->assertLessThan(100, $session->eligible_seconds);
    }

    public function test_max_daily_eligible_seconds_from_db_setting_limits_reward_time(): void
    {
        // Set daily limit to 600s (1 chunk) via DB setting
        Setting::set('xlocal_reward_max_daily_eligible_seconds', '600');
        Setting::set('xlocal_reward_interval_seconds', '600');

        $session = XLocalListeningSession::create([
            'user_id' => $this->user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'started_at' => now()->subMinutes(30),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 1200, // 2 chunks worth
            'rewarded_seconds' => 0,
        ]);

        $rewardService = app(XLocalListeningRewardService::class);
        $result = $rewardService->evaluateAndAward($session);

        // Only 1 chunk should be rewarded because 600s daily limit is reached
        $this->assertEquals(1, $result['rewarded_chunks']);
        $this->assertEquals(10, $result['points_awarded']);
    }

    public function test_max_heartbeat_delta_seconds_from_db_setting_bounds_heartbeat_delta(): void
    {
        Setting::set('xlocal_reward_max_heartbeat_delta_seconds', '15');
        Setting::set('xlocal_reward_session_expiration_seconds', '120');

        $session = XLocalListeningSession::create([
            'user_id' => $this->user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'started_at' => now()->subMinutes(5),
            'last_heartbeat_at' => now()->subSeconds(60),
            'eligible_seconds' => 0,
            'rewarded_seconds' => 0,
            'sequence_number' => 0,
        ]);

        $validationService = app(XLocalListeningValidationService::class);
        $result = $validationService->processHeartbeat($this->user, $session->id, 1);

        $this->assertTrue($result['success']);
        // Bounded by 15s delta setting instead of the 60s elapsed
        $this->assertEquals(15, $result['eligible_seconds']);
    }

    public function test_manual_admin_coin_adjustment_updates_balance_and_ledger(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $response = $this->post('/admin/reward/ledger/adjust', [
            'user_id' => $this->user->id,
            'currency' => 'coins',
            'amount' => 50,
            'reason' => 'Community event reward',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $balance = XLocalUserRewardBalance::where('user_id', $this->user->id)->first();
        $this->assertNotNull($balance);
        $this->assertEquals(50, $balance->coins);

        $this->assertDatabaseHas('xlocal_reward_events', [
            'user_id' => $this->user->id,
            'type' => XLocalRewardEvent::TYPE_ADMIN_ADJUSTMENT,
            'currency' => 'coins',
            'amount' => 50,
        ]);
    }

    public function test_heartbeat_and_stop_are_rejected_when_reward_plugin_is_disabled(): void
    {
        $this->actingAs($this->user);

        $startRes = $this->postJson('/api/v1/listening/sessions', [
            'station_id' => $this->station->id,
        ]);
        $startRes->assertOk();
        $sessionId = $startRes->json('session.id');

        Setting::set('reward_plugin_enabled', 'false');

        $this->postJson("/api/v1/listening/sessions/{$sessionId}/heartbeat", ['sequence' => 1])
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->postJson("/api/v1/listening/sessions/{$sessionId}/stop")
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_daily_cap_is_enforced_when_points_per_minute_is_zero(): void
    {
        Setting::set('xlocal_reward_points_per_minute', '0');
        Setting::set('xlocal_reward_xp_per_minute', '2');
        Setting::set('xlocal_reward_interval_seconds', '600');
        Setting::set('xlocal_reward_max_daily_eligible_seconds', '600');

        $session = XLocalListeningSession::create([
            'user_id' => $this->user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'started_at' => now()->subMinutes(30),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 1200,
            'rewarded_seconds' => 0,
        ]);

        $rewardService = app(XLocalListeningRewardService::class);
        $first = $rewardService->evaluateAndAward($session);
        $this->assertEquals(1, $first['rewarded_chunks']);
        $this->assertEquals(20, $first['xp_awarded']);

        // Second evaluation must be capped at 0 chunks even though points_per_minute is 0
        $session->refresh();
        $second = $rewardService->evaluateAndAward($session);
        $this->assertEquals(0, $second['rewarded_chunks']);
        $this->assertEquals(0, $second['xp_awarded']);
    }

    public function test_total_sessions_is_not_double_counted_on_start_and_stop(): void
    {
        $validationService = app(XLocalListeningValidationService::class);

        $session = $validationService->startSession($this->user, $this->station->id);
        $this->assertDatabaseMissing('xlocal_user_listening_stats', [
            'user_id' => $this->user->id,
            'total_sessions' => 1,
        ]);

        $validationService->stopSession($this->user, $session->id);

        $this->assertDatabaseHas('xlocal_user_listening_stats', [
            'user_id' => $this->user->id,
            'total_sessions' => 1,
        ]);
    }

    public function test_listening_reward_advances_xpet_streak_when_enabled(): void
    {
        Setting::set('xpet_enabled', 'true');
        Setting::set('xlocal_reward_interval_seconds', '600');

        $session = XLocalListeningSession::create([
            'user_id' => $this->user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'started_at' => now()->subMinutes(15),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 600,
            'rewarded_seconds' => 0,
        ]);

        app(XLocalListeningRewardService::class)->evaluateAndAward($session);

        $this->assertDatabaseHas('xpets', [
            'user_id' => $this->user->id,
            'current_streak' => 1,
        ]);
    }
}
