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
            ->component('front/StationDetail')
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

    public function test_admin_can_update_station_promotions_and_verification(): void
    {
        $this->assertFalse($this->station->isPremium());
        $this->assertFalse($this->station->isVerified());

        $startsAt = now()->subDay()->format('Y-m-d');
        $premiumEndsAt = now()->addDays(7)->format('Y-m-d');
        $verifiedEndsAt = now()->addDays(10)->format('Y-m-d');

        // 1. Set verified and premium to true
        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $this->station->id), [
            'provider' => 'manual',
            'name' => 'Prambors Updated',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'status' => 'published',
            'visibility' => 'public',
            'is_premium' => true,
            'premium_starts_at' => $startsAt,
            'premium_ends_at' => $premiumEndsAt,
            'is_verified' => true,
            'verified_starts_at' => $startsAt,
            'verified_ends_at' => $verifiedEndsAt,
        ]);
        $response->assertRedirect();

        $this->station->refresh();
        $this->assertTrue($this->station->isPremium());
        $this->assertTrue($this->station->isVerified());

        $premiumPromo = $this->station->promotions()->where('type', 'premium')->first();
        $this->assertNotNull($premiumPromo);
        $this->assertEquals("{$startsAt} 00:00:00", $premiumPromo->starts_at->toDateTimeString());
        $this->assertEquals("{$premiumEndsAt} 23:59:59", $premiumPromo->ends_at->toDateTimeString());

        $verifiedPromo = $this->station->promotions()->where('type', 'verified')->first();
        $this->assertNotNull($verifiedPromo);
        $this->assertEquals("{$startsAt} 00:00:00", $verifiedPromo->starts_at->toDateTimeString());
        $this->assertEquals("{$verifiedEndsAt} 23:59:59", $verifiedPromo->ends_at->toDateTimeString());

        // 2. Toggling verified and premium to false
        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $this->station->id), [
            'provider' => 'manual',
            'name' => 'Prambors Updated Again',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'status' => 'published',
            'visibility' => 'public',
            'is_premium' => false,
            'is_verified' => false,
        ]);
        $response->assertRedirect();

        $this->station->refresh();
        $this->assertFalse($this->station->isPremium());
        $this->assertFalse($this->station->isVerified());
    }

    public function test_non_premium_station_cannot_set_custom_slug(): void
    {
        $response = $this->actingAs($this->manager)->post(route('partner.seo.update'), [
            'seo_title' => 'My SEO Title',
            'seo_description' => 'My SEO Desc',
            'custom_slug' => 'prambors-cool',
        ]);

        $response->assertSessionHasErrors('custom_slug');
        $this->assertDatabaseMissing('route_aliases', [
            'alias' => 'prambors-cool',
        ]);
    }

    public function test_premium_station_can_set_custom_slug(): void
    {
        // Make station premium
        RadioStationPromotion::create([
            'station_id' => $this->station->id,
            'type' => 'premium',
            'starts_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->manager)->post(route('partner.seo.update'), [
            'seo_title' => 'My SEO Title',
            'seo_description' => 'My SEO Desc',
            'custom_slug' => 'prambors-cool',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('route_aliases', [
            'alias' => 'prambors-cool',
            'model_type' => RadioStation::class,
            'model_id' => $this->station->id,
        ]);
    }

    public function test_premium_station_slug_resolves_at_root_path(): void
    {
        // Make station premium
        RadioStationPromotion::create([
            'station_id' => $this->station->id,
            'type' => 'premium',
            'starts_at' => now()->subDay(),
        ]);

        $response = $this->get('/prambors');
        $response->assertStatus(200);
    }

    public function test_non_premium_station_slug_does_not_resolve_at_root_path(): void
    {
        // Prambors is non-premium by default
        $response = $this->get('/prambors');
        $response->assertStatus(404);
    }

    public function test_lapsed_premium_station_hides_title_effect_from_public_profile(): void
    {
        RouteAlias::create([
            'alias' => 'prambors-live-lapsed',
            'model_type' => RadioStation::class,
            'model_id' => $this->station->id,
        ]);

        $this->station->settings_json = [
            'title_effect' => 'aurora',
            'title_effect_trigger' => 'always',
        ];
        $this->station->save();

        // Premium lapsed yesterday — the effect must not leak into the profile.
        RadioStationPromotion::create([
            'station_id' => $this->station->id,
            'type' => 'premium',
            'starts_at' => now()->subDays(10)->startOfDay(),
            'ends_at' => now()->subDay()->endOfDay(),
        ]);

        $this->assertFalse($this->station->fresh()->isPremium());

        $response = $this->get('/prambors-live-lapsed');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('front/StationDetail')
            ->missing('station.settings_json.title_effect')
            ->missing('station.settings_json.title_effect_trigger')
        );
    }

    public function test_active_premium_station_keeps_title_effect_in_public_profile(): void
    {
        RouteAlias::create([
            'alias' => 'prambors-live-active',
            'model_type' => RadioStation::class,
            'model_id' => $this->station->id,
        ]);

        $this->station->settings_json = [
            'title_effect' => 'aurora',
            'title_effect_trigger' => 'always',
        ];
        $this->station->save();

        RadioStationPromotion::create([
            'station_id' => $this->station->id,
            'type' => 'premium',
            'starts_at' => now()->subDay(),
        ]);

        $this->assertTrue($this->station->fresh()->isPremium());

        $response = $this->get('/prambors-live-active');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('front/StationDetail')
            ->where('station.settings_json.title_effect', 'aurora')
        );
    }

    public function test_admin_can_update_social_links_for_verified_station(): void
    {
        $socialLinks = [
            [
                'id' => 'link-1',
                'icon' => 'facebook',
                'color' => '#1877f2',
                'label' => 'Facebook',
                'url' => 'https://facebook.com/prambors',
            ],
            [
                'id' => 'link-2',
                'icon' => 'twitter',
                'color' => '#000000',
                'label' => 'X',
                'url' => 'https://x.com/prambors',
            ],
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $this->station->id), [
            'provider' => 'manual',
            'name' => 'Prambors Updated',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'status' => 'published',
            'visibility' => 'public',
            'is_verified' => true,
            'social_links' => $socialLinks,
        ]);

        $response->assertRedirect();
        $this->station->refresh();

        $this->assertTrue($this->station->isVerified());
        $this->assertEquals($socialLinks, $this->station->social_links);

        // Assert it is returned in the StationResource
        $resourceResponse = $this->actingAs($this->admin)->get(route('admin.radio.stations.edit', $this->station->id));
        $resourceResponse->assertInertia(fn ($page) => $page
            ->has('station.data.social_links')
            ->where('station.data.social_links', $socialLinks)
        );
    }

    public function test_admin_can_update_social_links_with_extended_platforms_and_schemes(): void
    {
        $socialLinks = [
            [
                'id' => 'wa-1',
                'icon' => 'whatsapp',
                'color' => '#25D366',
                'label' => 'WhatsApp',
                'url' => 'https://wa.me/628112921016',
            ],
            [
                'id' => 'tt-1',
                'icon' => 'tiktok',
                'color' => '#010101',
                'label' => 'TikTok',
                'url' => 'https://www.tiktok.com/@usmjayafmsemarang',
            ],
            [
                'id' => 'gp-1',
                'icon' => 'google-play',
                'color' => '#01875F',
                'label' => 'Aplikasi Streaming',
                'url' => 'https://play.google.com/store/apps/details?id=com.usm.jaya',
            ],
            [
                'id' => 'ph-1',
                'icon' => 'phone',
                'color' => '#16A34A',
                'label' => 'Studio Phone',
                'url' => 'tel:+628112921016',
            ],
            [
                'id' => 'em-1',
                'icon' => 'mail',
                'color' => '#EA4335',
                'label' => 'Email',
                'url' => 'mailto:studio@usmjayafm.com',
            ],
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $this->station->id), [
            'provider' => 'manual',
            'name' => 'USM Jaya FM',
            'stream_url' => 'https://stream.tujuhcahaya.com/listen/radio_usm_jaya_semarang/radio.mp3',
            'status' => 'published',
            'visibility' => 'public',
            'is_verified' => true,
            'social_links' => $socialLinks,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->station->refresh();

        $this->assertEquals($socialLinks, $this->station->social_links);
    }

    public function test_admin_cannot_save_unsafe_or_invalid_social_link_urls(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $this->station->id), [
            'provider' => 'manual',
            'name' => 'Prambors Updated',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'status' => 'published',
            'visibility' => 'public',
            'is_verified' => true,
            'social_links' => [
                [
                    'id' => 'bad-1',
                    'icon' => 'link',
                    'color' => '#6B7280',
                    'label' => 'XSS',
                    'url' => 'javascript:alert(1)',
                ],
            ],
        ]);

        $response->assertSessionHasErrors('social_links.0.url');
    }

    public function test_admin_can_clear_social_links_with_empty_array(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $this->station->id), [
            'provider' => 'manual',
            'name' => 'Prambors Updated',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'status' => 'published',
            'visibility' => 'public',
            'is_verified' => true,
            'social_links' => [],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }
}
