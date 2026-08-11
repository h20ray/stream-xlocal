<?php

namespace Tests\Feature\Reward;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalListeningRewardService;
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

        // 4. Verify append-only ledger event
        $eventsCount = XLocalRewardEvent::where('user_id', $this->user->id)->count();
        $this->assertGreaterThanOrEqual(2, $eventsCount);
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

        // Second evaluation on exact same session state
        $session->refresh();
        $result2 = $rewardService->evaluateAndAward($session);
        $this->assertEquals(0, $result2['rewarded_chunks']);
        $this->assertEquals(0, $result2['points_awarded']);

        // Ledger count should strictly be 2 (1 Points + 1 XP)
        $this->assertEquals(2, XLocalRewardEvent::where('user_id', $this->user->id)->count());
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
}
