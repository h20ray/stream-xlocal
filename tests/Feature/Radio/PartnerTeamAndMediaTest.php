<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class PartnerTeamAndMediaTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->manager = User::factory()->create([
            'role' => UserRole::RadioManager,
        ]);

        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors FM',
            'slug' => 'prambors',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'user_id' => $this->manager->id,
        ]);
    }

    public function test_manager_can_invite_an_existing_user_as_co_manager(): void
    {
        $coManager = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($this->manager)
            ->post(route('partner.team.invite'), [
                'email' => $coManager->email,
            ]);

        $response->assertRedirect();
        $this->assertTrue($this->station->managers()->where('users.id', $coManager->id)->exists());
        $this->assertEquals(UserRole::RadioManager->value, $coManager->fresh()->role->value);
    }

    public function test_inviting_an_unknown_email_creates_and_invites_a_new_manager(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->manager)
            ->post(route('partner.team.invite'), [
                'email' => 'new.manager@example.com',
            ]);

        $response->assertRedirect();

        $created = User::where('email', 'new.manager@example.com')->first();
        $this->assertNotNull($created);
        $this->assertEquals(UserRole::RadioManager->value, $created->role->value);
        $this->assertTrue($this->station->managers()->where('users.id', $created->id)->exists());
        $this->assertNull($created->password_changed_at);
    }

    public function test_manager_cannot_invite_themselves(): void
    {
        $response = $this->actingAs($this->manager)
            ->from(route('partner.team'))
            ->post(route('partner.team.invite'), [
                'email' => $this->manager->email,
            ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_regular_user_cannot_invite_managers(): void
    {
        $regularUser = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($regularUser)
            ->post(route('partner.team.invite'), [
                'email' => 'someone@example.com',
            ]);

        $response->assertForbidden();
    }

    public function test_manager_can_remove_a_co_manager(): void
    {
        $coManager = User::factory()->create(['role' => UserRole::RadioManager]);
        $this->station->managers()->attach($coManager->id, ['role' => 'manager']);

        $response = $this->actingAs($this->manager)
            ->delete(route('partner.team.remove', ['manager' => $coManager->id]));

        $response->assertRedirect();
        $this->assertFalse($this->station->managers()->where('users.id', $coManager->id)->exists());
        $this->assertEquals(UserRole::User->value, $coManager->fresh()->role->value);
    }

    public function test_removing_a_manager_with_other_stations_keeps_their_role(): void
    {
        $coManager = User::factory()->create(['role' => UserRole::RadioManager]);
        $this->station->managers()->attach($coManager->id, ['role' => 'manager']);

        $otherStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Other Station',
            'slug' => 'other-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://other.test/stream',
        ]);
        $otherStation->managers()->attach($coManager->id, ['role' => 'manager']);

        $response = $this->actingAs($this->manager)
            ->delete(route('partner.team.remove', ['manager' => $coManager->id]));

        $response->assertRedirect();
        $this->assertEquals(UserRole::RadioManager->value, $coManager->fresh()->role->value);
    }

    public function test_manager_can_upload_a_gallery_image(): void
    {
        $response = $this->actingAs($this->manager)
            ->post(route('partner.media.upload'), [
                'image' => UploadedFile::fake()->image('gallery.png', 800, 450),
                'caption' => 'Studio session',
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('radio_station_images', [
            'station_id' => $this->station->id,
            'caption' => 'Studio session',
        ]);
    }

    public function test_manager_cannot_delete_another_stations_gallery_image(): void
    {
        $otherManager = User::factory()->create(['role' => UserRole::RadioManager]);
        $otherStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Other Station',
            'slug' => 'other-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://other.test/stream',
            'user_id' => $otherManager->id,
        ]);

        $image = $otherStation->galleryImages()->create([
            'image_url' => 'radio/misc/other.webp',
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->manager)
            ->delete(route('partner.media.delete', ['galleryImage' => $image->id]));

        $response->assertNotFound();
        $this->assertDatabaseHas('radio_station_images', ['id' => $image->id]);
    }

    public function test_manager_can_delete_their_own_gallery_image(): void
    {
        $image = $this->station->galleryImages()->create([
            'image_url' => 'radio/misc/mine.webp',
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->manager)
            ->delete(route('partner.media.delete', ['galleryImage' => $image->id]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('radio_station_images', ['id' => $image->id]);
    }

    public function test_partner_dashboard_flag_follows_station_access(): void
    {
        $coManager = User::factory()->create(['role' => UserRole::RadioManager]);
        $this->station->managers()->attach($coManager->id, ['role' => 'manager']);
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        foreach ([$this->manager, $coManager] as $user) {
            $this->actingAs($user)->get(route('partner.overview'))
                ->assertOk()
                ->assertInertia(fn ($page) => $page->where('auth.can.partner', true));
        }

        // A global admin without a station must not get the station menu,
        // because every partner page would answer 403.
        $this->actingAs($admin)->get(route('partner.overview'))->assertForbidden();
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('auth.can.partner', false));
    }
}
