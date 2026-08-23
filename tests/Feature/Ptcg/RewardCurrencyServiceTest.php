<?php

namespace Tests\Feature\Ptcg;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Reward\Exceptions\InsufficientCoinsException;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Tests\TestCase;

class RewardCurrencyServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected XLocalRewardCurrencyService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => UserRole::User]);
        $this->service = app(XLocalRewardCurrencyService::class);
    }

    public function test_credit_updates_balance_and_writes_ledger(): void
    {
        $balance = $this->service->credit($this->user->id, 250, 'test', 'test', 'ref-1');

        $this->assertEquals(250, $balance);
        $this->assertEquals(250, $this->service->balance($this->user->id));

        $event = XLocalRewardEvent::where('user_id', $this->user->id)->first();
        $this->assertNotNull($event);
        $this->assertEquals(250, $event->amount);
        $this->assertEquals(XLocalRewardEvent::CURRENCY_COINS, $event->currency);
    }

    public function test_credit_is_idempotent_per_reference(): void
    {
        $this->service->credit($this->user->id, 100, 'test', 'test', 'same-ref');
        $this->service->credit($this->user->id, 100, 'test', 'test', 'same-ref');

        $this->assertEquals(100, $this->service->balance($this->user->id));
        $this->assertEquals(1, XLocalRewardEvent::where('user_id', $this->user->id)->count());
    }

    public function test_second_concurrent_daily_claim_does_not_credit_twice(): void
    {
        // First claim succeeds.
        $first = $this->service->claimDaily($this->user->id, 500, 'daily_ptcg', 'daily:2026-08-24');
        $this->assertEquals(500, $first['awarded']);

        // Simulate the losing branch of a concurrent race: the reference is
        // already on the ledger and balance is untouched by a repeat call.
        $second = $this->service->claimDaily($this->user->id, 500, 'daily_ptcg', 'daily:2026-08-24');
        $this->assertEquals(0, $second['awarded']);
        $this->assertEquals(500, $this->service->balance($this->user->id));
        $this->assertEquals(1, XLocalRewardEvent::where('user_id', $this->user->id)
            ->where('type', XLocalRewardEvent::TYPE_DAILY_CLAIM)
            ->count());
    }

    public function test_debit_reduces_balance(): void
    {
        $this->service->credit($this->user->id, 500, 'test', 'test', 'c1');

        $balance = $this->service->debit($this->user->id, 200, 'test', 'test', 'd1');

        $this->assertEquals(300, $balance);
        $this->assertEquals(300, $this->service->balance($this->user->id));
    }

    public function test_debit_overdraw_throws_and_leaves_balance_unchanged(): void
    {
        $this->service->credit($this->user->id, 50, 'test', 'test', 'c1');

        try {
            $this->service->debit($this->user->id, 200, 'test', 'test', 'd1');
            $this->fail('Expected InsufficientCoinsException.');
        } catch (InsufficientCoinsException) {
            $this->assertTrue(true);
        }

        $this->assertEquals(50, $this->service->balance($this->user->id));
        $this->assertEquals(0, XLocalRewardEvent::where('user_id', $this->user->id)
            ->where('amount', '<', 0)
            ->count());
    }

    public function test_daily_status_reflects_claim(): void
    {
        $this->assertTrue($this->service->dailyStatus($this->user->id)['can_claim']);

        $this->service->claimDaily($this->user->id, 500, 'daily_ptcg', 'daily:2026-08-21');

        $status = $this->service->dailyStatus($this->user->id);
        $this->assertFalse($status['can_claim']);
        $this->assertGreaterThan(0, $status['seconds_until_claim']);
    }
}
