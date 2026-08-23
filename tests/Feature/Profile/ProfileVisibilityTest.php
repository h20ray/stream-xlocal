<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Profile\Models\XLocalUserProfile;
use Tests\TestCase;

class ProfileVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function makeProfile(string $visibility, string $username = 'andoru'): XLocalUserProfile
    {
        $user = User::factory()->create(['name' => 'Andoru']);

        return XLocalUserProfile::create([
            'user_id' => $user->id,
            'username' => $username,
            'visibility' => $visibility,
        ]);
    }

    public function test_public_profile_is_visible_to_guests(): void
    {
        $this->makeProfile('public');

        $this->get('/x/andoru')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/Profile')
                ->has('profile'));
    }

    public function test_private_profile_is_hidden_from_guests(): void
    {
        $this->makeProfile('private');

        $this->get('/x/andoru')->assertNotFound();
    }

    public function test_private_profile_is_hidden_from_other_users(): void
    {
        $this->makeProfile('private');

        $this->actingAs(User::factory()->create())
            ->get('/x/andoru')
            ->assertNotFound();
    }

    public function test_owner_can_view_their_own_private_profile(): void
    {
        $profile = $this->makeProfile('private');

        $this->actingAs($profile->user)
            ->get('/x/andoru')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/Profile')
                ->where('profile.is_owner', true));
    }

    public function test_unknown_username_returns_404(): void
    {
        $this->get('/x/nobody')->assertNotFound();
    }
}
