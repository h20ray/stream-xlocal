<?php

namespace Tests\Feature\Ptcg;

use App\Models\User;
use App\Services\Ptcg\RewardTrainerWallet;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ptcg\Contracts\TrainerWallet;
use Modules\Ptcg\Exceptions\DailyClaimAlreadyClaimedException;
use Modules\Ptcg\Exceptions\InsufficientFundsException;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Tests\TestCase;

class WalletBridgeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected TrainerWallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => UserRole::User]);
        $this->wallet = app(TrainerWallet::class);
    }

    public function test_container_resolves_bridge_bound_to_contract(): void
    {
        $this->assertInstanceOf(RewardTrainerWallet::class, $this->wallet);
    }

    public function test_debit_maps_insufficient_coins_to_engine_exception(): void
    {
        $this->expectException(InsufficientFundsException::class);

        $this->wallet->debit((string) $this->user->id, 100, 'test', 'ref-1');
    }

    public function test_credit_and_balance_roundtrip(): void
    {
        $this->wallet->credit((string) $this->user->id, 300, 'test', 'ref-c1');

        $this->assertEquals(300, $this->wallet->balance((string) $this->user->id));
    }

    public function test_claim_daily_credits_and_reclaim_throws(): void
    {
        $result = $this->wallet->claimDaily((string) $this->user->id, 500, 'daily:2026-08-21');

        $this->assertEquals(500, $result['balance']);
        $this->assertEquals(500, $result['awarded']);

        $this->expectException(DailyClaimAlreadyClaimedException::class);

        $this->wallet->claimDaily((string) $this->user->id, 500, 'daily:2026-08-21');
    }

    public function test_claim_daily_does_not_surface_success_for_already_credited_reference(): void
    {
        // Direct host claim: the ledger row already exists for this reference,
        // so a repeat resolves to `awarded = 0`. The bridge must still signal
        // "already claimed" to the engine instead of a successful zero-coin claim.
        $wallet = app(XLocalRewardCurrencyService::class);
        $wallet->claimDaily($this->user->id, 500, 'daily_ptcg', 'daily:2026-08-24');

        $this->expectException(DailyClaimAlreadyClaimedException::class);

        $this->wallet->claimDaily((string) $this->user->id, 500, 'daily:2026-08-24');
    }

    public function test_daily_status_accounts_for_last_claim(): void
    {
        $this->assertTrue($this->wallet->dailyStatus((string) $this->user->id)['can_claim']);

        $balance = XLocalUserRewardBalance::create([
            'user_id' => $this->user->id,
            'points' => 0,
            'xp' => 0,
            'level' => 1,
            'coins' => 0,
            'last_daily_claim_at' => now(),
        ]);

        $status = $this->wallet->dailyStatus((string) $this->user->id);
        $this->assertFalse($status['can_claim']);
        $this->assertGreaterThan(0, $status['seconds_until_claim']);

        $balance->delete();
    }
}
