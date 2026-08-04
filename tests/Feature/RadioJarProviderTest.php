<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Radio\Providers\RadioJar\RadioJarProvider;
use Modules\Radio\Services\ProviderManager;
use Tests\TestCase;

class RadioJarProviderTest extends TestCase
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

    public function test_radiojar_provider_can_be_resolved_from_manager(): void
    {
        /** @var ProviderManager $manager */
        $manager = app(ProviderManager::class);
        $provider = $manager->driver('radiojar');

        $this->assertInstanceOf(RadioJarProvider::class, $provider);
    }

    public function test_radiojar_extracts_station_id_from_url(): void
    {
        $provider = new RadioJarProvider;

        $this->assertEquals('4ywdgup3bnzuv', $provider->extractStationId('https://stream.radiojar.com/4ywdgup3bnzuv'));
        $this->assertEquals('u6ppe6hswk8uv', $provider->extractStationId('http://stream.radiojar.com/u6ppe6hswk8uv?isw_live=12345'));
        $this->assertEquals('hnf2cbv80k8uv', $provider->extractStationId('/hnf2cbv80k8uv'));
    }

    public function test_radiojar_fetches_metadata_correctly(): void
    {
        Http::fake([
            'https://www.radiojar.com/api/stations/4ywdgup3bnzuv/now_playing/*' => Http::response([
                'artist' => 'Soegi Bornean',
                'track' => 'Asmalibrasi',
                'listeners' => 42,
            ], 200),
        ]);

        $provider = new RadioJarProvider;
        $meta = $provider->fetchMetadata('https://www.radiojar.com', '4ywdgup3bnzuv');

        $this->assertEquals('Asmalibrasi', $meta->title);
        $this->assertEquals('Soegi Bornean', $meta->artist);
        $this->assertEquals(42, $meta->listeners);
    }

    public function test_radiojar_discovers_stream_url(): void
    {
        $provider = new RadioJarProvider;
        $result = $provider->discover('https://stream.radiojar.com/4ywdgup3bnzuv');

        $this->assertEquals('4ywdgup3bnzuv', $result->stationIdentifier);
        $this->assertEquals('https://stream.radiojar.com/4ywdgup3bnzuv', $result->streamUrl);
        $this->assertTrue($result->supportsMetadata);
        $this->assertFalse($result->supportsRequests);
    }

    public function test_station_discovery_job_resolves_radiojar_stream(): void
    {
        Http::fake([
            'https://www.radiojar.com/api/stations/4ywdgup3bnzuv/now_playing/*' => Http::response([
                'artist' => 'Test Artist',
                'title' => 'Test Song',
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.radio.discover'), [
            'url' => 'https://stream.radiojar.com/4ywdgup3bnzuv',
            'provider' => 'radiojar',
        ]);

        $response->assertOk();
        $token = $response->json('token');
        $this->assertNotNull($token);

        $statusResponse = $this->actingAs($this->admin)->get(route('admin.radio.discover.status', ['token' => $token]));
        $statusResponse->assertOk();
        $statusResponse->assertJson([
            'status' => 'success',
            'url' => 'https://stream.radiojar.com/4ywdgup3bnzuv',
            'result' => [
                'provider' => 'radiojar',
                'station_identifier' => '4ywdgup3bnzuv',
            ],
        ]);
    }
}
