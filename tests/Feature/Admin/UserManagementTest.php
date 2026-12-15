<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationTeam;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_users_list(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.users.index'));

        $response->assertOk();
    }

    public function test_admin_can_filter_and_search_users(): void
    {
        $admin = User::factory()->create(['name' => 'Admin User', 'role' => UserRole::Admin]);
        User::factory()->create(['name' => 'Alice Radio', 'role' => UserRole::RadioManager]);
        User::factory()->create(['name' => 'Bob Editor', 'role' => UserRole::Editor]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Alice']));

        $response->assertOk();
        $response->assertSee('Alice Radio');
        $response->assertDontSee('Bob Editor');
    }

    public function test_admin_can_create_user_with_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Staff User',
                'email' => 'staff@example.com',
                'role' => UserRole::RadioManager->value,
                'password' => 'secret12345',
                'password_confirmation' => 'secret12345',
                'email_verified' => true,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'staff@example.com',
            'role' => UserRole::RadioManager->value,
        ]);
    }

    public function test_admin_can_update_user_role_and_details(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $targetUser = User::factory()->create(['name' => 'Old Name', 'role' => UserRole::User]);

        $response = $this
            ->actingAs($admin)
            ->put(route('admin.users.update', $targetUser->id), [
                'name' => 'Updated Name',
                'email' => $targetUser->email,
                'role' => UserRole::Editor->value,
                'email_verified' => true,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $targetUser->id,
            'name' => 'Updated Name',
            'role' => UserRole::Editor->value,
        ]);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin->id));

        $response->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_demote_self(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($admin)
            ->put(route('admin.users.update', $admin->id), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => UserRole::User->value,
            ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => UserRole::Admin->value]);
    }

    public function test_non_super_admin_cannot_modify_super_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this
            ->actingAs($admin)
            ->put(route('admin.users.update', $superAdmin->id), [
                'name' => 'Modified Name',
                'email' => $superAdmin->email,
                'role' => UserRole::User->value,
            ]);

        $response->assertForbidden();
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this
            ->actingAs($user)
            ->get(route('admin.users.index'));

        $response->assertForbidden();
    }

    public function test_non_super_admin_cannot_assign_super_admin_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // Attempt creation
        $storeResponse = $this
            ->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Attempt SuperAdmin',
                'email' => 'attempt@example.com',
                'role' => UserRole::SuperAdmin->value,
                'password' => 'secret12345',
                'password_confirmation' => 'secret12345',
            ]);

        $storeResponse->assertSessionHasErrors('role');

        // Attempt update
        $targetUser = User::factory()->create(['role' => UserRole::User]);
        $updateResponse = $this
            ->actingAs($admin)
            ->put(route('admin.users.update', $targetUser->id), [
                'name' => $targetUser->name,
                'email' => $targetUser->email,
                'role' => UserRole::SuperAdmin->value,
            ]);

        $updateResponse->assertSessionHasErrors('role');
    }

    public function test_non_super_admin_cannot_open_super_admin_edit_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $superAdmin->id))
            ->assertForbidden();
    }

    public function test_admin_users_show_route_is_not_registered(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($admin)
            ->get("/admin/users/{$target->id}")
            ->assertNotFound();
    }

    public function test_admin_can_assign_and_sync_managed_stations_for_radio_manager(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $stationA = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Station A',
            'slug' => 'station-a-'.uniqid(),
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/a.mp3',
        ]);
        $stationB = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Station B',
            'slug' => 'station-b-'.uniqid(),
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/b.mp3',
        ]);

        // Create with Station A assigned
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Manager One',
                'email' => 'manager1@example.com',
                'role' => UserRole::RadioManager->value,
                'password' => 'secret12345',
                'password_confirmation' => 'secret12345',
                'email_verified' => true,
                'managed_station_ids' => [$stationA->id],
            ])
            ->assertRedirect(route('admin.users.index'));

        $manager = User::where('email', 'manager1@example.com')->firstOrFail();

        $this->assertDatabaseHas('radio_station_user', [
            'station_id' => $stationA->id,
            'user_id' => $manager->id,
            'role' => StationTeam::MANAGER,
        ]);

        // Update to replace Station A with Station B
        $this->actingAs($admin)
            ->put(route('admin.users.update', $manager->id), [
                'name' => 'Manager One',
                'email' => 'manager1@example.com',
                'role' => UserRole::RadioManager->value,
                'email_verified' => true,
                'managed_station_ids' => [$stationB->id],
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('radio_station_user', [
            'station_id' => $stationA->id,
            'user_id' => $manager->id,
            'role' => StationTeam::MANAGER,
        ]);

        $this->assertDatabaseHas('radio_station_user', [
            'station_id' => $stationB->id,
            'user_id' => $manager->id,
            'role' => StationTeam::MANAGER,
        ]);
    }

    public function test_changing_role_away_from_radio_manager_revokes_station_management(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Station A',
            'slug' => 'station-a-'.uniqid(),
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/a.mp3',
        ]);
        app(StationTeam::class)->grant($station, $manager, StationTeam::MANAGER);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $manager->id), [
                'name' => $manager->name,
                'email' => $manager->email,
                'role' => UserRole::User->value,
                'email_verified' => true,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('radio_station_user', [
            'station_id' => $station->id,
            'user_id' => $manager->id,
        ]);
        $this->assertSame(UserRole::User, $manager->fresh()->role);
    }
}
