<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Radio\Models\RadioStation;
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
                ->where('station.data.id', $stationB->id)
            );

        // Switching via ?station= query param on overview
        $this->actingAs($manager)
            ->get(route('partner.overview', ['station' => $stationA->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('station.data.id', $stationA->id)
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
                ->where('station.data.id', $stationA->id)
            );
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
}
