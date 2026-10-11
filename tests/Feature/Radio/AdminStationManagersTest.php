<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class AdminStationManagersTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors FM',
            'slug' => 'prambors',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://live.pramborsfm.com/stream',
        ]);
    }

    public function test_admin_can_attach_a_manager_by_email(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.radio.stations.managers.attach', ['id' => $this->station->id]), [
                'email' => $user->email,
            ]);

        $response->assertRedirect();
        $this->assertTrue($this->station->managers()->where('users.id', $user->id)->exists());
        $this->assertEquals(UserRole::RadioManager->value, $user->fresh()->role->value);
    }

    public function test_attach_requires_a_known_email(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.radio.stations.edit', ['id' => $this->station->id]))
            ->post(route('admin.radio.stations.managers.attach', ['id' => $this->station->id]), [
                'email' => 'missing@example.com',
            ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_admin_can_detach_a_manager(): void
    {
        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        $this->station->managers()->attach($manager->id, ['role' => 'manager']);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.radio.stations.managers.detach', [
                'id' => $this->station->id,
                'userId' => $manager->id,
            ]));

        $response->assertRedirect();
        $this->assertFalse($this->station->managers()->where('users.id', $manager->id)->exists());
        $this->assertEquals(UserRole::User->value, $manager->fresh()->role->value);
    }

    public function test_non_admin_cannot_attach_managers(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)
            ->post(route('admin.radio.stations.managers.attach', ['id' => $this->station->id]), [
                'email' => 'someone@example.com',
            ]);

        $response->assertForbidden();
    }

    public function test_edit_page_loads_managers(): void
    {
        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        $this->station->managers()->attach($manager->id, ['role' => 'manager']);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.radio.stations.edit', ['id' => $this->station->id]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('radio/Edit')
            ->has('managers', 1)
            ->where('managers.0.email', $manager->email));
    }
}
