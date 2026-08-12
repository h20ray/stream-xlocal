<?php

namespace Tests\Unit\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Profile\Models\XLocalUserProfile;
use Modules\Profile\Services\XLocalUsernameService;
use Tests\TestCase;

class XLocalUsernameServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_username_from_display_name(): void
    {
        $user = User::factory()->create(['name' => 'Andoru Listener']);

        $username = app(XLocalUsernameService::class)->generateUnique($user);

        $this->assertMatchesRegularExpression('/^[a-z0-9][a-z0-9._-]{2,29}$/', $username);
        $this->assertSame('andorulistener', $username);
    }

    public function test_falls_back_to_user_id_when_name_is_short(): void
    {
        $user = User::factory()->create(['name' => 'A']);

        $username = app(XLocalUsernameService::class)->generateUnique($user);

        $this->assertSame('user'.$user->id, $username);
    }

    public function test_ensure_for_creates_profile_once(): void
    {
        $user = User::factory()->create(['name' => 'Andoru']);
        $service = app(XLocalUsernameService::class);

        $profile = $service->ensureFor($user);
        $again = $service->ensureFor($user);

        $this->assertSame('andoru', $profile->username);
        $this->assertSame('private', $profile->visibility);
        $this->assertSame($profile->user_id, $again->user_id);
        $this->assertSame(1, XLocalUserProfile::count());
    }

    public function test_normalize_lowercases_and_trims(): void
    {
        $this->assertSame('andoru', XLocalUsernameService::normalize('  Andoru  '));
    }
}
