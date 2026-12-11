<?php

namespace Tests\Feature\News\Partner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\News\Models\NewsMedia;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsMediaTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_member_uploads_an_image_under_the_station_prefix(): void
    {
        $station = $this->newsroomStation();
        $contributor = $this->actor('contributor', $station);

        $response = $this->actingAs($contributor)
            ->post(route('partner.news.media.store', $station), [
                'file' => UploadedFile::fake()->image('foto-lapangan.jpg', 2400, 1600),
                'alt' => 'Warga membersihkan selokan',
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.alt', 'Warga membersihkan selokan')
            ->assertJsonPath('data.name', 'foto-lapangan.jpg');

        $media = NewsMedia::query()->sole();
        $this->assertStringStartsWith("news/{$station->id}/", $media->path);
        $this->assertSame($contributor->id, $media->uploaded_by);
        Storage::disk('public')->assertExists($media->path);
        $this->assertSame($media->url, $response->json('data.url'));

        if (function_exists('imagewebp')) {
            $this->assertLessThanOrEqual(1920, $media->width);
        }
    }

    public function test_upload_validates_type_and_size(): void
    {
        $station = $this->newsroomStation();
        $this->actingAs($this->actor('author', $station));

        $this->postJson(route('partner.news.media.store', $station), [
            'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->postJson(route('partner.news.media.store', $station), [
            'file' => UploadedFile::fake()->image('besar.jpg')->size(20_000),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->postJson(route('partner.news.media.store', $station), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame(0, NewsMedia::query()->count());
    }

    public function test_non_members_cannot_upload_or_list(): void
    {
        $station = $this->newsroomStation();
        $outsider = $this->actor('none', $station);

        $this->actingAs($outsider)
            ->postJson(route('partner.news.media.store', $station), ['file' => UploadedFile::fake()->image('x.jpg')])
            ->assertForbidden();
        $this->actingAs($outsider)->getJson(route('partner.news.media.index', $station))->assertForbidden();
    }

    public function test_library_lists_only_this_stations_images(): void
    {
        $station = $this->newsroomStation();
        NewsMedia::factory()->count(2)->create(['station_id' => $station->id]);
        NewsMedia::factory()->create();

        $this->actingAs($this->actor('contributor', $station))
            ->getJson(route('partner.news.media.index', $station))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_alt_text_update_and_delete_rules(): void
    {
        $station = $this->newsroomStation();
        $author = $this->actor('author', $station);
        $own = NewsMedia::factory()->create(['station_id' => $station->id, 'uploaded_by' => $author->id]);
        $others = NewsMedia::factory()->create(['station_id' => $station->id]);
        $foreign = NewsMedia::factory()->create();
        Storage::disk('public')->put($own->path, 'x');

        $this->actingAs($author);
        $this->patchJson(route('partner.news.media.update', [$station, $own]), ['alt' => 'Baru'])
            ->assertOk()
            ->assertJsonPath('data.alt', 'Baru');
        $this->patchJson(route('partner.news.media.update', [$station, $foreign]), ['alt' => 'x'])->assertNotFound();

        $this->deleteJson(route('partner.news.media.destroy', [$station, $others]))->assertForbidden();
        $this->deleteJson(route('partner.news.media.destroy', [$station, $own]))->assertOk();
        Storage::disk('public')->assertMissing($own->path);
        $this->assertNull($own->fresh());

        $this->actingAs($this->actor('editor', $station))
            ->deleteJson(route('partner.news.media.destroy', [$station, $others]))
            ->assertOk();
    }
}
