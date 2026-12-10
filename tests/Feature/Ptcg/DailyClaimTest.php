<?php

namespace Tests\Feature\Ptcg;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Tests\TestCase;

class DailyClaimTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => UserRole::User]);
    }

    public function test_claim_daily_credits_bonus_coins(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson('/ptcg/currency/claim-daily');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('coins_awarded', 500)
            ->assertJsonPath('total_coins', 500)
            ->assertJsonPath('can_claim_daily', false);

        $balance = XLocalUserRewardBalance::find($this->user->id);
        $this->assertEquals(500, $balance->coins);
        $this->assertNotNull($balance->last_daily_claim_at);

        $event = XLocalRewardEvent::where('user_id', $this->user->id)
            ->where('type', XLocalRewardEvent::TYPE_DAILY_CLAIM)
            ->first();
        $this->assertNotNull($event);
        $this->assertEquals(500, $event->amount);
    }

    public function test_reclaiming_same_day_returns_422_and_does_not_double_credit(): void
    {
        app(XLocalRewardCurrencyService::class)->claimDaily(
            $this->user->id,
            500,
            'daily_ptcg',
            'daily:'.now()->toDateString(),
        );

        $this->actingAs($this->user);

        $response = $this->postJson('/ptcg/currency/claim-daily');

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $balance = XLocalUserRewardBalance::find($this->user->id);
        $this->assertEquals(500, $balance->coins);

        $this->assertEquals(1, XLocalRewardEvent::where('user_id', $this->user->id)
            ->where('type', XLocalRewardEvent::TYPE_DAILY_CLAIM)
            ->count());
    }

    public function test_custom_daily_claim_bonus_setting_is_awarded_and_reflected_in_message(): void
    {
        Setting::set('xlocal_reward_ptcg_daily_claim_bonus', '750');
        $this->actingAs($this->user);

        $response = $this->postJson('/ptcg/currency/claim-daily');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('coins_awarded', 750)
            ->assertJsonPath('total_coins', 750)
            ->assertJsonPath('message', 'Claimed +750 PokéCoins successfully!');
    }

    public function test_zero_daily_claim_bonus_setting_disables_claiming(): void
    {
        Setting::set('xlocal_reward_ptcg_daily_claim_bonus', '0');
        $this->actingAs($this->user);

        $response = $this->postJson('/ptcg/currency/claim-daily');

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertEquals(0, XLocalRewardEvent::where('user_id', $this->user->id)
            ->where('type', XLocalRewardEvent::TYPE_DAILY_CLAIM)
            ->count());
    }
}
