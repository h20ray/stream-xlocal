<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForcePasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_null_password_changed_at_is_redirected(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Admin,
            'password_changed_at' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('dashboard'));

        $response->assertRedirect(route('force-password-change.edit'));
    }

    public function test_user_with_password_changed_at_can_proceed(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Admin,
            'password_changed_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_force_password_change_page_is_accessible(): void
    {
        $user = User::factory()->create([
            'password_changed_at' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('force-password-change.edit'));

        $response->assertOk();
    }

    public function test_user_can_change_password_and_proceed(): void
    {
        $user = User::factory()->create([
            'password_changed_at' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('force-password-change.update'), [
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->password_changed_at);
    }

    public function test_guest_cannot_access_force_password_change(): void
    {
        $response = $this->get(route('force-password-change.edit'));

        $response->assertRedirect(route('login'));
    }
}
