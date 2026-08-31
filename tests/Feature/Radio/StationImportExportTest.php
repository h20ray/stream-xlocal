<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class StationImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_export_endpoint_returns_json_file(): void
    {
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Export Station',
            'slug' => 'export-station',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.radio.stations.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonFragment([
            'name' => 'Export Station',
            'slug' => 'export-station',
        ]);
    }

    public function test_import_endpoint_resolves_conflict_policies(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Conflict Station',
            'slug' => 'conflict-station',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $importPayload = [
            [
                'name' => 'Conflict Station',
                'slug' => 'conflict-station',
                'provider' => 'manual',
                'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
                'category_name' => 'Imported Category',
            ],
            [
                'name' => 'Brand New Station',
                'slug' => 'brand-new-station',
                'provider' => 'manual',
                'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            ],
        ];

        $json = json_encode($importPayload);
        $tempFile = tempnam(sys_get_temp_dir(), 'import').'.json';
        file_put_contents($tempFile, $json);

        $uploadedFile = new UploadedFile(
            $tempFile,
            'import.json',
            'application/json',
            null,
            true
        );

        $response = $this->actingAs($this->admin)->post(route('admin.radio.stations.import'), [
            'file' => $uploadedFile,
            'policy' => 'skip',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('radio_stations', ['slug' => 'brand-new-station']);

        $response2 = $this->actingAs($this->admin)->post(route('admin.radio.stations.import'), [
            'file' => $uploadedFile,
            'policy' => 'rename',
        ]);

        $response2->assertRedirect();
        $this->assertDatabaseHas('radio_stations', ['slug' => 'conflict-station-1']);

        @unlink($tempFile);
    }

    public function test_import_with_overwrite_and_extra_unfillable_keys(): void
    {
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Original Station',
            'slug' => 'semarang-station',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $importPayload = [
            [
                'name' => 'Updated Semarang Station',
                'brand_name' => 'Some Brand Not In Fillable',
                'frequency' => '102.4 FM',
                'slug' => 'semarang-station',
                'provider' => 'manual',
                'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
                'category_name' => 'Pop & Hits',
                'tags_list' => ['Pop', 'Hits'],
                'tags' => ['stale-column-value'],
                'random_extra_property' => 'should be ignored safely',
            ],
        ];

        $tempFile = tempnam(sys_get_temp_dir(), 'import_overwrite').'.json';
        file_put_contents($tempFile, json_encode($importPayload));

        $uploadedFile = new UploadedFile(
            $tempFile,
            'semarang.json',
            'application/json',
            null,
            true
        );

        $response = $this->actingAs($this->admin)->post(route('admin.radio.stations.import'), [
            'file' => $uploadedFile,
            'policy' => 'overwrite',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('radio_stations', [
            'slug' => 'semarang-station',
            'name' => 'Updated Semarang Station',
            'frequency' => '102.4 FM',
        ]);

        // The taxonomy-derived tags_list is the source of truth and must win
        // over the stale raw `tags` column.
        $station = RadioStation::where('slug', 'semarang-station')->firstOrFail();
        $this->assertSame(['Pop', 'Hits'], $station->tags);
        $this->assertDatabaseHas('radio_taxonomies', ['type' => 'tag', 'name' => 'Pop']);

        @unlink($tempFile);
    }
}
