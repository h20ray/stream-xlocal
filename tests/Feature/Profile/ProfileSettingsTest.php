<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Profile\Models\XLocalUserProfile;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected XLocalUserProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Andoru']);
        $this->profile = XLocalUserProfile::create([
            'user_id' => $this->user->id,
            'username' => 'andoru',
            'visibility' => 'private',
        ]);
    }

    public function test_settings_page_provides_identity_data(): void
    {
        $this->actingAs($this->user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/Profile')
                ->where('profileIdentity.name', 'Andoru')
                ->where('profileIdentity.username', 'andoru'));
    }

    public function test_identity_update_can_update_user_name(): void
    {
        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'name' => 'Andoru Ray',
                'username' => 'andoru-fm',
                'visibility' => 'public',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->user->refresh();
        $this->assertSame('Andoru Ray', $this->user->name);
    }

    public function test_identity_can_be_updated(): void
    {
        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'andoru-fm',
                'bio' => 'Radio lover',
                'location' => 'Jakarta',
                'website' => 'https://example.com',
                'visibility' => 'public',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->profile->refresh();

        $this->assertSame('andoru-fm', $this->profile->username);
        $this->assertSame('Radio lover', $this->profile->bio);
        $this->assertSame('Jakarta', $this->profile->location);
        $this->assertSame('https://example.com', $this->profile->website);
        $this->assertSame('public', $this->profile->visibility);
    }

    public function test_username_is_normalized_to_lowercase(): void
    {
        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'AndoruFM',
                'bio' => null,
                'location' => null,
                'website' => null,
                'visibility' => 'private',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('andorufm', $this->profile->refresh()->username);
    }

    public function test_duplicate_username_is_rejected(): void
    {
        XLocalUserProfile::create([
            'user_id' => User::factory()->create()->id,
            'username' => 'taken',
            'visibility' => 'private',
        ]);

        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'taken',
                'bio' => null,
                'location' => null,
                'website' => null,
                'visibility' => 'private',
            ])
            ->assertSessionHasErrors('username');
    }

    public function test_invalid_username_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'bad name!',
                'bio' => null,
                'location' => null,
                'website' => null,
                'visibility' => 'private',
            ])
            ->assertSessionHasErrors('username');
    }

    public function test_avatar_can_be_uploaded(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'andoru',
                'bio' => null,
                'location' => null,
                'website' => null,
                'visibility' => 'private',
                'avatar' => UploadedFile::fake()->image('me.png', 100, 100),
            ])
            ->assertSessionHasNoErrors();

        $this->profile->refresh();

        $this->assertNotNull($this->profile->avatar_path);
        Storage::disk('public')->assertExists($this->profile->avatar_path);
    }

    public function test_avatar_can_be_removed(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/avatars/old.webp', 'data');
        $this->profile->update(['avatar_path' => 'profiles/avatars/old.webp']);

        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'andoru',
                'bio' => null,
                'location' => null,
                'website' => null,
                'visibility' => 'private',
                'remove_avatar' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->profile->refresh()->avatar_path);
        Storage::disk('public')->assertMissing('profiles/avatars/old.webp');
    }

    public function test_existing_avatar_is_kept_when_not_replaced_or_removed(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/avatars/keep.webp', 'data');
        $this->profile->update(['avatar_path' => 'profiles/avatars/keep.webp']);

        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'andoru',
                'bio' => null,
                'location' => null,
                'website' => null,
                'visibility' => 'private',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('profiles/avatars/keep.webp', $this->profile->refresh()->avatar_path);
        Storage::disk('public')->assertExists('profiles/avatars/keep.webp');
    }

    public function test_replacing_avatar_deletes_the_old_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/avatars/old.webp', 'data');
        $this->profile->update(['avatar_path' => 'profiles/avatars/old.webp']);

        $this->actingAs($this->user)
            ->patch(route('profile.identity.update'), [
                'username' => 'andoru',
                'bio' => null,
                'location' => null,
                'website' => null,
                'visibility' => 'private',
                'avatar' => UploadedFile::fake()->image('me.png', 100, 100),
            ])
            ->assertSessionHasNoErrors();

        $this->profile->refresh();

        $this->assertNotNull($this->profile->avatar_path);
        $this->assertNotSame('profiles/avatars/old.webp', $this->profile->avatar_path);
        Storage::disk('public')->assertExists($this->profile->avatar_path);
        Storage::disk('public')->assertMissing('profiles/avatars/old.webp');
    }

    public function test_settings_page_creates_profile_lazily(): void
    {
        $freshUser = User::factory()->create(['name' => 'Fresh Listener']);

        $this->actingAs($freshUser)
            ->get(route('profile.edit'))
            ->assertOk();

        $profile = XLocalUserProfile::where('user_id', $freshUser->id)->first();

        $this->assertNotNull($profile);
        $this->assertSame('private', $profile->visibility);
    }

    public function test_avatar_url_resolves_to_request_host_not_app_url(): void
    {
        Storage::disk('public')->put('profiles/avatars/host-probe.webp', 'probe');

        $this->profile->forceFill([
            'avatar_path' => 'profiles/avatars/host-probe.webp',
        ])->save();

        // Bind a request with a host that differs from APP_URL (http://localhost)
        // and assert the accessor follows the request host, not the configured URL.
        $this->app->handle(
            Request::create('http://127.0.0.1:8000/probe', 'GET')
        );

        $this->assertSame(
            'http://127.0.0.1:8000/storage/profiles/avatars/host-probe.webp',
            $this->profile->avatar_url
        );
    }

    public function test_missing_avatar_file_resolves_to_null(): void
    {
        $this->profile->forceFill([
            'avatar_path' => 'profiles/avatars/does-not-exist.webp',
        ])->save();

        $this->actingAs($this->user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where(
                'profileIdentity.avatar_url',
                null
            ));
    }
}
