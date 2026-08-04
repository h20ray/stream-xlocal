<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class StationPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_view_stations(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $response = $this->actingAs($editor)->get(route('admin.radio.stations.index'));

        $response->assertStatus(200);
    }

    public function test_editor_can_create_station(): void
    {
        Event::fake();

        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $category = RadioCategory::create(['name' => 'Rock', 'slug' => 'rock']);

        $response = $this->actingAs($editor)->post(route('admin.radio.stations.store'), [
            'provider' => 'azuracast',
            'name' => 'Editor Station',
            'category_id' => $category->id,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'supports_metadata' => true,
            'supports_history' => true,
            'supports_listeners' => true,
            'supports_artwork' => true,
            'supports_requests' => false,
        ]);

        $response->assertRedirect(route('admin.radio.stations.index'));
        $this->assertDatabaseHas('radio_stations', ['name' => 'Editor Station']);
    }

    public function test_editor_can_update_station(): void
    {
        Event::fake();

        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Editor Test Station',
            'slug' => 'editor-test-station',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($editor)->put(route('admin.radio.stations.update', ['id' => $station->id]), [
            'provider' => 'azuracast',
            'name' => 'Editor Updated Station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('radio_stations', ['id' => $station->id, 'name' => 'Editor Updated Station']);
    }

    public function test_editor_cannot_delete_station(): void
    {
        Event::fake();

        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Editor Delete Test',
            'slug' => 'editor-delete-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($editor)->delete(route('admin.radio.stations.destroy', ['id' => $station->id]));

        $response->assertForbidden();
        $this->assertNotSoftDeleted('radio_stations', ['id' => $station->id]);
    }

    public function test_editor_cannot_delete_category(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $category = RadioCategory::create(['name' => 'Pop', 'slug' => 'pop']);

        $response = $this->actingAs($editor)->delete(route('admin.radio.categories.destroy', ['id' => $category->id]));

        $response->assertForbidden();
        $this->assertDatabaseHas('radio_taxonomies', ['id' => $category->id]);
    }

    public function test_user_role_cannot_view_stations(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->get(route('admin.radio.stations.index'));

        $response->assertForbidden();
    }
}
