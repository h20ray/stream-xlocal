<?php

namespace Tests\Feature\Radio;

use App\Models\RouteAlias;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;
use Tests\TestCase;

class RadioPhase3Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $regularUser;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);

        $this->manager = User::factory()->create([
            'role' => UserRole::RadioManager,
        ]);

        $this->regularUser = User::factory()->create([
            'role' => UserRole::User,
        ]);

        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors FM',
            'slug' => 'prambors',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'user_id' => $this->manager->id,
            'country' => 'Indonesia',
            'genre' => 'Pop',
        ]);
    }

    public function test_can_retrieve_stations_by_promotion_scope(): void
    {
        // 1. Create a promotion for the station
        RadioStationPromotion::create([
            'station_id' => $this->station->id,
            'type' => 'featured',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'priority' => 10,
        ]);

        // 2. Query stations using the scope
        $featuredStations = RadioStation::promoted('featured')->get();

        $this->assertCount(1, $featuredStations);
        $this->assertEquals($this->station->id, $featuredStations->first()->id);
    }

    public function test_route_alias_resolves_premium_station_custom_slug(): void
    {
        // 1. Create custom slug / route alias
        RouteAlias::create([
            'alias' => 'prambors-live',
            'model_type' => RadioStation::class,
            'model_id' => $this->station->id,
        ]);

        // 2. Visit the alias URL
        $response = $this->get('/prambors-live');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('front/StationProfile')
            ->has('station')
        );
    }

    public function test_route_alias_returns_404_for_draft_or_private_stations(): void
    {
        // 1. Create a private station
        $privateStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Secret Station',
            'slug' => 'secret',
            'status' => 'published',
            'visibility' => 'private',
            'stream_url' => 'https://live.secret.com/stream',
        ]);

        RouteAlias::create([
            'alias' => 'secret-live',
            'model_type' => RadioStation::class,
            'model_id' => $privateStation->id,
        ]);

        // 2. Visit the alias URL
        $response = $this->get('/secret-live');

        $response->assertStatus(404);
    }

    public function test_radio_manager_can_access_and_edit_own_station_in_partner_dashboard(): void
    {
        // 1. Access Overview
        $response = $this->actingAs($this->manager)->get(route('partner.overview'));
        $response->assertStatus(200);

        // 2. Access Branding edit page
        $response = $this->actingAs($this->manager)->get(route('partner.branding'));
        $response->assertStatus(200);

        // 3. Update Branding
        $response = $this->actingAs($this->manager)->post(route('partner.branding.update'), [
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'accent_color' => '#0000ff',
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('radio_stations', [
            'id' => $this->station->id,
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'accent_color' => '#0000ff',
        ]);
    }

    public function test_regular_user_cannot_access_partner_dashboard(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('partner.overview'));
        $response->assertStatus(403);
    }

    public function test_registered_user_can_follow_and_unfollow_stations(): void
    {
        // 1. Follow station
        $response = $this->actingAs($this->regularUser)->post(route('radio.follow.toggle', ['id' => $this->station->id]));
        $response->assertRedirect();

        $this->assertTrue($this->station->followers()->where('users.id', $this->regularUser->id)->exists());

        // 2. Unfollow station
        $response = $this->actingAs($this->regularUser)->post(route('radio.follow.toggle', ['id' => $this->station->id]));
        $response->assertRedirect();

        $this->assertFalse($this->station->followers()->where('users.id', $this->regularUser->id)->exists());
    }
}
