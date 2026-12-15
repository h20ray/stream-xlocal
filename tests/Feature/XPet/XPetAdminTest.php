<?php

namespace Tests\Feature\XPet;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\XPet\Models\XPet;
use Modules\XPet\Services\XPetService;
use Tests\TestCase;

class XPetAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_listener_cannot_access_admin_endpoints(): void
    {
        $listener = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($listener)->get('/admin/xpet');
        $response->assertForbidden();

        $responseApi = $this->actingAs($listener)->getJson('/admin/xpet/overview');
        $responseApi->assertForbidden();
    }

    public function test_admin_can_view_overview_stats(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $listener = User::factory()->create(['role' => UserRole::User]);
        XPet::create([
            'user_id' => $listener->id,
            'stage' => 'cat',
            'current_streak' => 5,
            'total_exp' => 150,
            'level' => 2,
        ]);

        $response = $this->actingAs($admin)->getJson('/admin/xpet/overview');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total_pets', 1)
            ->assertJsonPath('data.active_streaks', 1);
    }

    public function test_admin_can_update_listener_companion_stats(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $listener = User::factory()->create(['role' => UserRole::User]);
        $pet = XPet::create([
            'user_id' => $listener->id,
            'stage' => 'cat',
            'current_streak' => 3,
            'total_exp' => 50,
            'level' => 1,
        ]);

        $response = $this->actingAs($admin)->postJson("/admin/xpet/listeners/{$pet->id}", [
            'current_streak' => 10,
            'stage' => 'common',
            'special_title' => 'Vip Rhythm Master',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true);

        $pet->refresh();
        $this->assertEquals(10, $pet->current_streak);
        $this->assertEquals('common', $pet->stage);
        $this->assertEquals('Vip Rhythm Master', $pet->special_title);
    }

    public function test_admin_can_award_all_festive_coins_and_exp(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $listener = User::factory()->create(['role' => UserRole::User]);
        $pet = XPet::create([
            'user_id' => $listener->id,
            'stage' => 'cat',
            'current_streak' => 1,
            'total_exp' => 0,
            'level' => 1,
        ]);

        $response = $this->actingAs($admin)->postJson('/admin/xpet/award-all', [
            'bonus_exp' => 100,
            'bonus_coins' => 50,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true);

        $pet->refresh();
        $this->assertEquals(100, $pet->total_exp);
        $this->assertEquals(2, $pet->level);
    }

    public function test_admin_can_toggle_xpet_from_plugins_endpoint(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $this->post(route('admin.radio.plugins.toggle'), [
            'plugin' => 'xpet',
            'enabled' => false,
        ])->assertRedirect();

        $this->assertSame('false', Setting::get('xpet_enabled'));
        $this->assertFalse(app(XPetService::class)->isEnabled());

        $this->post(route('admin.radio.plugins.toggle'), [
            'plugin' => 'xpet',
            'enabled' => true,
        ])->assertRedirect();

        $this->assertSame('true', Setting::get('xpet_enabled'));
        $this->assertTrue(app(XPetService::class)->isEnabled());
    }
}
