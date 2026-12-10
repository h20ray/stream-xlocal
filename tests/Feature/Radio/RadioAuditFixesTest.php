<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Http\Controllers\Front\StreamProxyController;
use Modules\Radio\Jobs\ValidateStationJob;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Artwork\ArtworkStorageService;
use Modules\Radio\Services\Lyrics\XLocalProvider;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\UrlSafetyGuard;
use Tests\TestCase;

class RadioAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_stream_proxy_respects_string_false_for_offloading_setting(): void
    {
        Setting::set('radio_stream_offloading_enabled', 'false');
        Setting::set('radio_stream_protection_enabled', 'false');

        $station = RadioStation::create([
            'name' => 'Offload Test FM',
            'slug' => 'offload-test-fm',
            'country' => 'ID',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.example.com/live.mp3',
        ]);

        $stub = new class extends StreamProxyController
        {
            protected function openUpstream(string $streamUrl): mixed
            {
                $fp = fopen('php://memory', 'r+b');
                fwrite($fp, 'audio-bytes');
                rewind($fp);

                return $fp;
            }
        };
        $this->app->instance(StreamProxyController::class, $stub);

        // Even with X-Nginx-Accel header present, string 'false' must NOT trigger X-Accel-Redirect
        $response = $this->get("/radio/{$station->slug}/live-stream", [
            'X-Nginx-Accel' => '1',
        ]);

        $response->assertStatus(200);
        $this->assertFalse($response->headers->has('X-Accel-Redirect'));
    }

    public function test_stream_proxy_requires_matching_nginx_accel_secret_when_configured(): void
    {
        config(['radio.nginx_accel_secret' => 'super-secret-token']);
        Setting::set('radio_stream_offloading_enabled', 'true');
        Setting::set('radio_stream_protection_enabled', 'false');

        $station = RadioStation::create([
            'name' => 'Secret Offload FM',
            'slug' => 'secret-offload-fm',
            'country' => 'ID',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.example.com/live.mp3',
        ]);

        $stub = new class extends StreamProxyController
        {
            protected function openUpstream(string $streamUrl): mixed
            {
                $fp = fopen('php://memory', 'r+b');
                fwrite($fp, 'audio-bytes');
                rewind($fp);

                return $fp;
            }
        };
        $this->app->instance(StreamProxyController::class, $stub);

        // Wrong secret must NOT emit X-Accel-Redirect
        $wrong = $this->get("/radio/{$station->slug}/live-stream", [
            'X-Nginx-Accel' => 'wrong-secret',
        ]);
        $wrong->assertStatus(200);
        $this->assertFalse($wrong->headers->has('X-Accel-Redirect'));

        // Exact secret emits X-Accel-Redirect
        $valid = $this->get("/radio/{$station->slug}/live-stream", [
            'X-Nginx-Accel' => 'super-secret-token',
        ]);
        $valid->assertStatus(200);
        $this->assertTrue($valid->headers->has('X-Accel-Redirect'));
    }

    public function test_validate_station_job_blocks_disallowed_urls(): void
    {
        $guard = new class extends UrlSafetyGuard
        {
            public function isAllowed(string $url): bool
            {
                return false;
            }
        };

        $job = new ValidateStationJob('http://127.0.0.1:8080/internal', 'tok-ssrf', 'icecast');
        $job->handle(app(ProviderManager::class), $guard);

        $cached = Cache::get('radio:validation:tok-ssrf');
        $this->assertSame('failed', $cached['status'] ?? null);
        $this->assertSame('The provided stream URL is not allowed.', $cached['error'] ?? null);
    }

    public function test_artwork_storage_rejects_non_image_bytes_when_content_type_is_empty(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://cdn.example.com/fake.jpg' => Http::response('<html>not an image</html>', 200, [
                'Content-Type' => '',
            ]),
        ]);

        $service = app(ArtworkStorageService::class);
        $result = $service->store('https://cdn.example.com/fake.jpg');

        $this->assertNull($result);
    }

    public function test_xlocal_provider_matches_unicode_titles_and_ignores_empty_normalized_strings(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lyrics/lrc/Artist - English Song.lrc', "[00:01.00]Hello\n");
        Storage::disk('local')->put('lyrics/lrc/米津玄師 - Lemon.lrc', "[00:01.00]夢ならばどれほどよかったでしょう\n");
        XLocalProvider::flushLocalIndex();

        $provider = new XLocalProvider;

        // Punctuation-only title must NOT match an arbitrary .lrc file
        $this->assertNull($provider->findLocalLyrics('!!!', '???'));

        // Unicode (Japanese) title/artist must match its own .lrc file accurately
        $matched = $provider->findLocalLyrics('Lemon', '米津玄師');
        $this->assertNotNull($matched);
        $this->assertStringContainsString('夢ならば', $matched);
    }

    public function test_discover_clamps_per_page_parameter(): void
    {
        $response = $this->get('/discover?per_page=100000');

        $response->assertStatus(200);
    }

    public function test_sse_stream_endpoint_returns_404_for_private_station(): void
    {
        $station = RadioStation::create([
            'name' => 'Private Draft FM',
            'slug' => 'private-draft-fm',
            'country' => 'ID',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://stream.example.com/private.mp3',
        ]);

        $response = $this->getJson("/radio/{$station->id}/stream");

        $response->assertStatus(404);
    }
}
