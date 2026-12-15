<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\News\Services\Editor\NewsroomNavigation;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Actions\RefreshMetadataAction;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;
use Modules\Radio\Services\StationTeam;
use Tests\TestCase;

class RadioManagerIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function makeStation(string $name = 'Test FM', ?int $userId = null): RadioStation
    {
        $slug = Str::slug($name).'-'.uniqid();

        return RadioStation::create([
            'provider' => 'manual',
            'name' => $name,
            'slug' => $slug,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream.mp3',
            'user_id' => $userId,
            'country' => 'Indonesia',
            'genre' => 'Pop',
        ]);
    }

    public function test_radio_manager_cannot_access_admin_or_radio_cms_routes(): void
    {
        $ownerStation = $this->makeStation('Owner FM');
        $otherStation = $this->makeStation('Other FM');

        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        app(StationTeam::class)->grant($ownerStation, $manager, StationTeam::MANAGER);

        $this->actingAs($manager)->get(route('admin.radio.stations.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.radio.stations.edit', $ownerStation->id))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.radio.stations.edit', $otherStation->id))->assertForbidden();
        $this->actingAs($manager)->put(route('admin.radio.stations.quick-update', $ownerStation->id), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($manager)->delete(route('admin.radio.stations.destroy', $ownerStation->id))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.radio.settings.edit'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.radio.plugins'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.radio.analytics'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.radio.analytics.recategorize'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.banner.banners.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.reward.settings.edit'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_radio_manager_visiting_dashboard_is_redirected_to_partner_or_profile(): void
    {
        $station = $this->makeStation('Partner FM');
        $assignedManager = User::factory()->create(['role' => UserRole::RadioManager]);
        app(StationTeam::class)->grant($station, $assignedManager, StationTeam::MANAGER);

        $this->actingAs($assignedManager)
            ->get(route('dashboard'))
            ->assertRedirect(route('partner.overview'));

        $unassignedManager = User::factory()->create(['role' => UserRole::RadioManager]);

        $this->actingAs($unassignedManager)
            ->get(route('dashboard'))
            ->assertRedirect(route('profile.me'));
    }

    public function test_radio_manager_can_switch_between_assigned_stations_only(): void
    {
        $stationA = $this->makeStation('Alpha FM');
        $stationB = $this->makeStation('Beta FM');
        $stationC = $this->makeStation('Gamma FM');

        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        $team = app(StationTeam::class);
        $team->grant($stationA, $manager, StationTeam::MANAGER);
        $team->grant($stationB, $manager, StationTeam::MANAGER);

        $this->actingAs($manager)
            ->get(route('partner.overview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('auth.can.partner', true)
                ->where('auth.can.radio.manage', false)
                ->has('partnerStations', 2)
            );

        // Switch via POST /partner/switch-station
        $this->actingAs($manager)
            ->post(route('partner.switch-station'), ['station_id' => $stationB->id])
            ->assertRedirect();

        $this->actingAs($manager)
            ->get(route('partner.overview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('station.id', $stationB->id)
                ->where('activePartnerStationId', $stationB->id)
            );

        // Switching via ?station= query param on overview
        $this->actingAs($manager)
            ->get(route('partner.overview', ['station' => $stationA->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('station.id', $stationA->id)
            );

        // Attempting to switch to unassigned station C is forbidden
        $this->actingAs($manager)
            ->post(route('partner.switch-station'), ['station_id' => $stationC->id])
            ->assertForbidden();

        // Attempting ?station=C is ignored and stays on stationA
        $this->actingAs($manager)
            ->get(route('partner.overview', ['station' => $stationC->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('station.id', $stationA->id)
            );
    }

    public function test_partner_writes_target_the_station_named_in_the_request(): void
    {
        $stationA = $this->makeStation('Alpha FM');
        $stationB = $this->makeStation('Beta FM');
        $stationC = $this->makeStation('Gamma FM');

        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        $team = app(StationTeam::class);
        $team->grant($stationA, $manager, StationTeam::MANAGER);
        $team->grant($stationB, $manager, StationTeam::MANAGER);

        // Another tab switched the session to B; a form loaded for A is submitted afterwards.
        $this->actingAs($manager)->post(route('partner.switch-station'), ['station_id' => $stationB->id]);

        $this->actingAs($manager)
            ->post(route('partner.seo.update'), [
                'station_id' => $stationA->id,
                'seo_title' => 'Alpha SEO',
                'seo_description' => null,
                'custom_slug' => null,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Alpha SEO', $stationA->fresh()->seo_title);
        $this->assertNull($stationB->fresh()->seo_title);

        $this->actingAs($manager)
            ->post(route('partner.seo.update'), [
                'station_id' => $stationC->id,
                'seo_title' => 'Hijack',
                'seo_description' => null,
                'custom_slug' => null,
            ])
            ->assertForbidden();

        $this->assertNull($stationC->fresh()->seo_title);
    }

    public function test_staff_roles_retain_dashboard_and_radio_admin_access(): void
    {
        foreach ([UserRole::Editor, UserRole::Admin, UserRole::SuperAdmin] as $role) {
            $staff = User::factory()->create(['role' => $role]);

            $this->actingAs($staff)->get(route('dashboard'))->assertOk();
            $this->actingAs($staff)->get(route('admin.radio.stations.index'))->assertOk();
        }
    }

    public function test_unassigned_newsroom_role_is_preserved_when_syncing_managed_stations(): void
    {
        $stationA = $this->makeStation('News FM A');
        $stationB = $this->makeStation('News FM B');
        $user = User::factory()->create(['role' => UserRole::RadioManager]);

        DB::table('radio_station_user')->insert([
            'station_id' => $stationA->id,
            'user_id' => $user->id,
            'role' => 'viewer',
            'newsroom_role' => 'editor',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(StationTeam::class)->syncManagedStations($user, [$stationB->id]);

        $this->assertDatabaseHas('radio_station_user', [
            'station_id' => $stationA->id,
            'user_id' => $user->id,
            'role' => 'viewer',
            'newsroom_role' => 'editor',
        ]);

        $this->assertDatabaseHas('radio_station_user', [
            'station_id' => $stationB->id,
            'user_id' => $user->id,
            'role' => StationTeam::MANAGER,
        ]);
    }

    public function test_partner_overview_returns_flat_station_payload_with_metadata_and_premium(): void
    {
        $station = $this->makeStation('Flat Payload FM');
        RadioStationPromotion::create([
            'station_id' => $station->id,
            'type' => 'premium',
        ]);
        RadioMetadataCache::create([
            'station_id' => $station->id,
            'title' => 'Current Song',
            'artist' => 'Current Artist',
            'listeners' => 42,
        ]);

        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        app(StationTeam::class)->grant($station, $manager, StationTeam::MANAGER);

        $this->actingAs($manager)
            ->get(route('partner.overview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('station.id', $station->id)
                ->where('station.name', 'Flat Payload FM')
                ->where('station.is_premium', true)
                ->where('station.metadata.listeners', 42)
            );
    }

    public function test_partner_can_view_and_update_station_profile(): void
    {
        $this->withoutVite();
        config(['inertia.testing.ensure_pages_exist' => false]);

        $category = RadioCategory::create([
            'name' => 'Top 40',
            'slug' => 'top-40',
        ]);
        $station = $this->makeStation('Profile FM');
        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        app(StationTeam::class)->grant($station, $manager, StationTeam::MANAGER);

        $this->actingAs($manager)
            ->get(route('partner.profile'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('station.id', $station->id)
                ->has('categories', RadioCategory::count())
            );

        $this->actingAs($manager)
            ->post(route('partner.profile.update'), [
                'name' => 'Updated Profile FM',
                'description' => 'Best hits all day.',
                'frequency' => '102.2 FM',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'language' => 'Indonesian',
                'genre' => 'Pop',
                'category_id' => $category->id,
                'website' => 'https://updated.example.com',
                'broadcast_since' => '2001-05-15',
                'social_links' => [
                    ['id' => 'ig', 'icon' => 'instagram', 'color' => '#E1306C', 'label' => 'Instagram', 'url' => 'https://instagram.com/updatedfm'],
                ],
            ])
            ->assertRedirect();

        $station->refresh();
        $this->assertSame('Updated Profile FM', $station->name);
        $this->assertSame('102.2 FM', $station->frequency);
        $this->assertSame($category->id, $station->category_id);
        $this->assertSame('https://instagram.com/updatedfm', $station->social_links[0]['url']);

        // The partner form shares the admin list shape and URL rules.
        $this->actingAs($manager)
            ->post(route('partner.profile.update'), [
                'name' => 'Updated Profile FM',
                'social_links' => ['instagram' => 'javascript:alert(1)'],
            ])
            ->assertSessionHasErrors(['social_links.instagram.url']);

        $this->actingAs($manager)
            ->post(route('partner.profile.update'), [
                'name' => 'Updated Profile FM',
                'social_links' => [
                    ['id' => 'x', 'icon' => 'link', 'color' => '#6B7280', 'label' => 'Evil', 'url' => 'javascript:alert(1)'],
                ],
            ])
            ->assertSessionHasErrors(['social_links.0.url']);

        $this->assertSame('https://instagram.com/updatedfm', $station->fresh()->social_links[0]['url']);
    }

    public function test_partner_can_view_paginated_song_history_with_search(): void
    {
        $this->withoutVite();
        config(['inertia.testing.ensure_pages_exist' => false]);

        $station = $this->makeStation('History FM');
        $otherStation = $this->makeStation('Other History FM');
        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        app(StationTeam::class)->grant($station, $manager, StationTeam::MANAGER);

        RadioSongHistory::create([
            'station_id' => $station->id,
            'content_type' => 'song',
            'title' => 'Midnight City',
            'artist' => 'M83',
            'played_at' => now()->subMinutes(10),
        ]);
        RadioSongHistory::create([
            'station_id' => $station->id,
            'content_type' => 'song',
            'title' => 'Starlight',
            'artist' => 'Muse',
            'played_at' => now()->subMinutes(5),
        ]);
        RadioSongHistory::create([
            'station_id' => $otherStation->id,
            'content_type' => 'song',
            'title' => 'Midnight Train',
            'artist' => 'Other',
            'played_at' => now()->subMinutes(1),
        ]);

        $this->actingAs($manager)
            ->get(route('partner.history'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('station.id', $station->id)
                ->has('history.data', 2)
            );

        $this->actingAs($manager)
            ->get(route('partner.history', ['search' => 'Midnight']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('history.data', 1)
                ->where('history.data.0.title', 'Midnight City')
                ->where('filters.search', 'Midnight')
            );
    }

    public function test_partner_can_trigger_manual_metadata_refresh(): void
    {
        $station = $this->makeStation('Refresh FM');
        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        app(StationTeam::class)->grant($station, $manager, StationTeam::MANAGER);

        $this->mock(RefreshMetadataAction::class, function ($mock) use ($station): void {
            $mock->shouldReceive('handle')
                ->once()
                ->withArgs(fn (RadioStation $arg) => $arg->id === $station->id)
                ->andReturn(new RadioMetadataCache(['title' => 'Live', 'artist' => 'DJ', 'listeners' => 5]));
        });

        $this->actingAs($manager)
            ->post(route('partner.refresh'))
            ->assertRedirect();
    }

    public function test_newsroom_stations_prop_includes_permission_flags(): void
    {
        $station = $this->makeStation('Newsroom Flag FM');
        NewsroomSettings::save($station, true);
        RadioStationPromotion::create([
            'station_id' => $station->id,
            'type' => 'premium',
        ]);

        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        app(StationTeam::class)->grant($station, $manager, StationTeam::MANAGER);

        $this->actingAs($manager)
            ->get(route('partner.overview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('newsroomStations', 1)
                ->where('newsroomStations.0.id', $station->id)
                ->where('newsroomStations.0.can_manage_categories', true)
                ->where('newsroomStations.0.can_manage_team', true)
            );

        $reporter = User::factory()->create(['role' => UserRole::User]);
        DB::table('radio_station_user')->insert([
            'station_id' => $station->id,
            'user_id' => $reporter->id,
            'role' => 'viewer',
            'newsroom_role' => 'reporter',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reporterStations = app(NewsroomNavigation::class)->stationsFor($reporter);
        $this->assertCount(1, $reporterStations);
        $this->assertFalse($reporterStations[0]['can_manage_categories']);
        $this->assertFalse($reporterStations[0]['can_manage_team']);
    }
}
