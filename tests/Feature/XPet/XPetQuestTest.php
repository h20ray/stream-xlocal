<?php

namespace Tests\Feature\XPet;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Tests\TestCase;

class XPetQuestTest extends TestCase
{
    use RefreshDatabase;

    public function test_tiered_daily_quests_track_midnight_spanning_sessions_and_claim_independently(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        // Session started yesterday before midnight, with heartbeat today.
        // Yesterday's 2 chunks (1200s) must NOT count toward today; only today's 1 chunk (600s)
        // counts -> unlocks warmup (180s) & groove (600s), not superfan (1200s).
        $session = XLocalListeningSession::create([
            'user_id' => $user->id,
            'station_id' => 1,
            'started_at' => now()->subDay()->setTime(23, 50, 0),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 1800,
            'rewarded_seconds' => 1800,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
        ]);

        foreach ([0, 1] as $yesterdayChunk) {
            DB::table('xlocal_reward_events')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                'amount' => 10,
                'currency' => XLocalRewardEvent::CURRENCY_POINTS,
                'source' => 'listening_session',
                'reference_id' => "{$session->id}:chunk:{$yesterdayChunk}",
                'metadata' => json_encode(['session_id' => $session->id]),
                'created_at' => now()->subDay()->setTime(23, 55, $yesterdayChunk),
            ]);
        }

        DB::table('xlocal_reward_events')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
            'amount' => 10,
            'currency' => XLocalRewardEvent::CURRENCY_POINTS,
            'source' => 'listening_session',
            'reference_id' => "{$session->id}:chunk:2",
            'metadata' => json_encode(['session_id' => $session->id]),
            'created_at' => now(),
        ]);

        $me = $this->actingAs($user)->getJson('/api/v1/xpet/me');
        $me->assertOk()
            ->assertJsonPath('data.daily_quest.progress_seconds', 600)
            ->assertJsonPath('data.daily_quest.claimable_count', 2)
            ->assertJsonPath('data.daily_quest.can_claim', true)
            ->assertJsonPath('data.daily_quest.is_completed', false)
            ->assertJsonPath('data.daily_quest.milestones.0.tier', 'warmup')
            ->assertJsonPath('data.daily_quest.milestones.0.can_claim', true)
            ->assertJsonPath('data.daily_quest.milestones.1.tier', 'groove')
            ->assertJsonPath('data.daily_quest.milestones.1.can_claim', true)
            ->assertJsonPath('data.daily_quest.milestones.2.tier', 'superfan')
            ->assertJsonPath('data.daily_quest.milestones.2.can_claim', false);

        // Claim with omitted tier -> claims first claimable ('warmup': +10 coins, +20 EXP)
        $claim1 = $this->actingAs($user)->postJson('/api/v1/xpet/quest/claim');
        $claim1->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.tier', 'warmup')
            ->assertJsonPath('data.coins_gained', 10)
            ->assertJsonPath('data.exp_gained', 20)
            ->assertJsonPath('data.pet.coins', 10)
            ->assertJsonPath('data.pet.total_exp', 20)
            ->assertJsonPath('data.pet.daily_quest.claimable_count', 1);

        // Claiming warmup again fails (idempotent)
        $duplicateWarmup = $this->actingAs($user)->postJson('/api/v1/xpet/quest/claim', [
            'tier' => 'warmup',
        ]);
        $duplicateWarmup->assertStatus(422)
            ->assertJsonPath('status', false);

        // Claim explicit 'groove' tier (+15 coins, +30 EXP)
        $claim2 = $this->actingAs($user)->postJson('/api/v1/xpet/quest/claim', [
            'tier' => 'groove',
        ]);
        $claim2->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.tier', 'groove')
            ->assertJsonPath('data.coins_gained', 15)
            ->assertJsonPath('data.exp_gained', 30)
            ->assertJsonPath('data.pet.coins', 25)
            ->assertJsonPath('data.pet.total_exp', 50)
            ->assertJsonPath('data.pet.daily_quest.claimable_count', 0);

        // Superfan is not yet reached (700 < 1200)
        $earlySuperfan = $this->actingAs($user)->postJson('/api/v1/xpet/quest/claim', [
            'tier' => 'superfan',
        ]);
        $earlySuperfan->assertStatus(422)
            ->assertJsonPath('status', false);
    }

    public function test_superfan_respects_legacy_daily_quest_reference_id(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $today = now()->toDateString();

        $session = XLocalListeningSession::create([
            'user_id' => $user->id,
            'station_id' => 1,
            'started_at' => now()->subMinutes(25),
            'last_heartbeat_at' => now(),
            'eligible_seconds' => 1500,
            'rewarded_seconds' => 1500,
            'status' => XLocalListeningSession::STATUS_ACTIVE,
        ]);

        foreach ([0, 1] as $chunkIndex) {
            DB::table('xlocal_reward_events')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
                'amount' => 10,
                'currency' => XLocalRewardEvent::CURRENCY_POINTS,
                'source' => 'listening_session',
                'reference_id' => "{$session->id}:chunk:{$chunkIndex}",
                'metadata' => json_encode(['session_id' => $session->id]),
                'created_at' => now(),
            ]);
        }

        // Seed legacy reference_id row
        DB::table('xlocal_reward_events')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'type' => 'xpet_quest_reward',
            'amount' => 25,
            'currency' => XLocalRewardEvent::CURRENCY_COINS,
            'source' => 'xpet_daily_listening_quest',
            'reference_id' => "xpet:quest:daily:{$user->id}:{$today}",
            'metadata' => json_encode([]),
            'created_at' => now(),
        ]);

        $me = $this->actingAs($user)->getJson('/api/v1/xpet/me');
        $me->assertOk()
            ->assertJsonPath('data.daily_quest.is_claimed', true)
            ->assertJsonPath('data.daily_quest.milestones.2.tier', 'superfan')
            ->assertJsonPath('data.daily_quest.milestones.2.is_claimed', true)
            ->assertJsonPath('data.daily_quest.milestones.2.can_claim', false);

        $claimSuperfan = $this->actingAs($user)->postJson('/api/v1/xpet/quest/claim', [
            'tier' => 'superfan',
        ]);
        $claimSuperfan->assertStatus(422);
    }

    public function test_claim_quest_rejects_invalid_tier_and_zero_progress(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $invalidTier = $this->actingAs($user)->postJson('/api/v1/xpet/quest/claim', [
            'tier' => 'invalid_tier',
        ]);
        $invalidTier->assertStatus(422);

        $zeroProgress = $this->actingAs($user)->postJson('/api/v1/xpet/quest/claim');
        $zeroProgress->assertStatus(422)
            ->assertJsonPath('status', false);
    }
}
