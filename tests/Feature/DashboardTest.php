<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_staff_users_can_visit_the_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_regular_users_are_redirected_from_dashboard_to_profile(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User->value,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertRedirect(route('profile.me'));
    }

    public function test_profile_me_redirects_to_personal_profile_page(): void
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'role' => UserRole::User->value,
        ]);

        $response = $this->actingAs($user)->get(route('profile.me'));
        $response->assertRedirect();
        $this->assertStringContainsString('/x/', $response->headers->get('Location') ?? '');
    }
}
