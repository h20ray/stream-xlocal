<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_route_renders_inertia_404_error_page(): void
    {
        $response = $this->get('/this-page-does-not-exist');

        $response->assertStatus(404);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 404));
    }

    public function test_forbidden_access_renders_inertia_403_error_page(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
        ]);

        $response = $this->actingAs($user)->get('/admin/settings');

        $response->assertStatus(403);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 403));
    }
}
