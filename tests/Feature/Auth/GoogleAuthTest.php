<?php

namespace Tests\Feature\Auth;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirects_to_google_provider(): void
    {
        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', $response->getTargetUrl());
    }

    public function test_existing_user_with_google_id_can_login(): void
    {
        $user = User::factory()->create([
            'google_id' => 'google-123456',
            'email' => 'user@example.com',
        ]);

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-123456');
        $abstractUser->shouldReceive('getEmail')->andReturn('user@example.com');
        $abstractUser->shouldReceive('getName')->andReturn('Test User');
        $abstractUser->shouldReceive('getNickname')->andReturn('testuser');
        $abstractUser->shouldReceive('getAvatar')->andReturn('https://example.com/photo.jpg');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('home', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_existing_user_with_same_email_links_google_id(): void
    {
        $user = User::factory()->create([
            'google_id' => null,
            'email' => 'existing@example.com',
            'avatar' => null,
            'email_verified_at' => null,
        ]);

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-789012');
        $abstractUser->shouldReceive('getEmail')->andReturn('existing@example.com');
        $abstractUser->shouldReceive('getName')->andReturn('Existing User');
        $abstractUser->shouldReceive('getNickname')->andReturn('existing');
        $abstractUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('home', absolute: false));
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertSame('google-789012', $user->google_id);
        $this->assertSame('https://example.com/avatar.jpg', $user->avatar);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_new_user_can_register_via_google(): void
    {
        Event::fake([Registered::class]);

        Setting::set('new_user_default_role', UserRole::User->value);

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-new-999');
        $abstractUser->shouldReceive('getEmail')->andReturn('newuser@example.com');
        $abstractUser->shouldReceive('getName')->andReturn('New Google User');
        $abstractUser->shouldReceive('getNickname')->andReturn('newuser');
        $abstractUser->shouldReceive('getAvatar')->andReturn('https://example.com/new.jpg');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('home', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'name' => 'New Google User',
            'google_id' => 'google-new-999',
            'avatar' => 'https://example.com/new.jpg',
            'role' => UserRole::User->value,
        ]);

        $createdUser = User::where('email', 'newuser@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($createdUser);
        $this->assertNotNull($createdUser->email_verified_at);
        $this->assertNotNull($createdUser->password_changed_at);

        Event::assertDispatched(Registered::class, function ($event) use ($createdUser) {
            return $event->user->id === $createdUser->id;
        });
    }

    public function test_failed_callback_redirects_to_login_with_error(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andThrow(new \Exception('OAuth cancelled'));

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', __('auth.google_auth_failed'));
        $this->assertGuest();
    }

    public function test_callback_with_empty_google_id_redirects_to_login_with_error(): void
    {
        // Existing user with null google_id (e.g. standard email/password user)
        $existingAdmin = User::factory()->create([
            'google_id' => null,
            'email' => 'admin@example.com',
        ]);

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('');
        $abstractUser->shouldReceive('getEmail')->andReturn('admin@example.com');
        $abstractUser->shouldReceive('getName')->andReturn('Admin User');
        $abstractUser->shouldReceive('getNickname')->andReturn('admin');
        $abstractUser->shouldReceive('getAvatar')->andReturn(null);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', __('auth.google_auth_failed'));
        $this->assertGuest();
    }

    public function test_callback_without_email_for_new_user_redirects_to_login_with_error(): void
    {
        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-no-email-123');
        $abstractUser->shouldReceive('getEmail')->andReturn(null);
        $abstractUser->shouldReceive('getName')->andReturn('Anonymous User');
        $abstractUser->shouldReceive('getNickname')->andReturn(null);
        $abstractUser->shouldReceive('getAvatar')->andReturn(null);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', __('auth.google_auth_failed'));
        $this->assertGuest();
    }

    public function test_callback_falls_back_to_stateless_on_invalid_state_exception(): void
    {
        $user = User::factory()->create([
            'google_id' => 'google-fallback-123',
            'email' => 'fallback@example.com',
        ]);

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-fallback-123');
        $abstractUser->shouldReceive('getEmail')->andReturn('fallback@example.com');
        $abstractUser->shouldReceive('getName')->andReturn('Fallback User');
        $abstractUser->shouldReceive('getNickname')->andReturn('fallback');
        $abstractUser->shouldReceive('getAvatar')->andReturn(null);

        $provider = Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('home', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_callback_redirects_staff_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'google_id' => 'google-staff-123',
            'email' => 'staff@example.com',
            'role' => UserRole::Admin->value,
        ]);

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-staff-123');
        $abstractUser->shouldReceive('getEmail')->andReturn('staff@example.com');
        $abstractUser->shouldReceive('getName')->andReturn('Staff Member');
        $abstractUser->shouldReceive('getNickname')->andReturn('staff');
        $abstractUser->shouldReceive('getAvatar')->andReturn(null);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($admin);
    }
}
