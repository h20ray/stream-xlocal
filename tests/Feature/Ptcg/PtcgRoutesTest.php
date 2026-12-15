<?php

namespace Tests\Feature\Ptcg;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ptcg\Models\Expansion;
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

    public function test_authenticated_user_can_view_pack_shop_with_expansion_and_pack_seeded(): void
    {
        // Seed a real expansion + packs. This is the condition that previously
        // 500'd under Model::shouldBeStrict(): isPromoPack() reads
        // $pack->expansion?->name, which lazy-loads the relation when only
        // `packs` was eager-loaded.
        //
        // At least TWO packs are required: Laravel's Builder::hydrate() only
        // sets the per-instance preventsLazyLoading flag when more than one
        // row is hydrated (see Builder::hydrate()), so a single seeded pack
        // would silently bypass the lazy-loading guard and the test would not
        // catch the regression.
        $expansion = Expansion::create([
            'id' => 'a1',
            'name' => 'Genetic Apex',
            'release_date' => '2024-10-30',
            'total_cards' => 286,
        ]);

        $expansion->packs()->createMany([
            [
                'id' => 'a1-charizard',
                'name' => 'Charizard',
                'image' => '/images/webp/packs/a1-charizard.webp',
            ],
            [
                'id' => 'a1-mewtwo',
                'name' => 'Mewtwo',
                'image' => '/images/webp/packs/a1-mewtwo.webp',
            ],
        ]);

        $user = User::factory()->create(['role' => UserRole::User]);
        $this->actingAs($user);

        $this->get('/ptcg/packs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/ptcg/PackOpener')
                ->has('expansions', 1)
                ->where('expansions.0.id', 'a1')
                ->has('expansions.0.packs', 2)
                ->where('expansions.0.packs.0.id', 'a1-charizard'));
    }

    public function test_ptcg_routes_return_not_found_when_plugin_is_disabled(): void
    {
        Setting::set('ptcg_plugin_enabled', 'false');

        $user = User::factory()->create(['role' => UserRole::User]);
        $this->actingAs($user);

        $this->get('/ptcg/binder')->assertNotFound();
        $this->get('/ptcg/packs')->assertNotFound();
        $this->postJson('/ptcg/packs/open', ['pack_id' => 'a1-charizard'])->assertNotFound();
        $this->postJson('/ptcg/currency/claim-daily')->assertNotFound();
    }

    public function test_admin_can_toggle_ptcg_plugin_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $this->post(route('admin.radio.plugins.toggle'), [
            'plugin' => 'ptcg',
            'enabled' => false,
        ])->assertRedirect();

        $this->assertSame('false', Setting::get('ptcg_plugin_enabled'));

        $this->post(route('admin.radio.plugins.toggle'), [
            'plugin' => 'ptcg',
            'enabled' => true,
        ])->assertRedirect();

        $this->assertSame('true', Setting::get('ptcg_plugin_enabled'));
    }
}
