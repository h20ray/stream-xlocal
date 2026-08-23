<?php

namespace Tests\Feature\Ptcg;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PtcgRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_binder(): void
    {
        $this->get('/ptcg/binder')->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_to_login_on_pack_shop(): void
    {
        $this->get('/ptcg/packs')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_open_pack(): void
    {
        $this->postJson('/ptcg/packs/open', ['pack_id' => 'a1-charizard'])
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_view_binder(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->actingAs($user);

        $this->get('/ptcg/binder')->assertOk();
    }

    public function test_authenticated_user_can_view_pack_shop(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->actingAs($user);

        $this->get('/ptcg/packs')->assertOk();
    }
}
