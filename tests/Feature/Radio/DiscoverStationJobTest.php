<?php

namespace Tests\Feature\Radio;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Radio\DTO\StreamDetection;
use Modules\Radio\Jobs\DiscoverStationJob;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\Stream\StreamTypeDetector;
use Modules\Radio\Services\UrlSafetyGuard;
use Tests\TestCase;

class DiscoverStationJobTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function test_builds_honest_result_from_fingerprint_when_no_provider_claims_the_url(): void
    {
        Http::fake(); // every provider discover() will fail against fake responses

        $this->app->instance(StreamTypeDetector::class, $this->fakeDetector(
            (new StreamDetection(url: 'https://radio.example.com:8000/live'))
                ->markReachable('icecast', 'icecast', codec: 'aac', bitrate: 128, name: 'Radio Example'),
        ));

        $job = new DiscoverStationJob('https://radio.example.com:8000/live', 'token-1');
        $job->handle(app(ProviderManager::class), app(UrlSafetyGuard::class), app(StreamTypeDetector::class));

        $cached = Cache::get('radio:discovery:token-1');

        $this->assertSame('success', $cached['status']);
        $this->assertSame('Radio Example', $cached['result']['name']);
        $this->assertSame('icecast', $cached['result']['provider']);
        $this->assertSame('aac', $cached['result']['codec']);
        $this->assertSame(128, $cached['result']['bitrate']);
        $this->assertSame('icy', $cached['result']['stream_type']);
    }

    public function test_fails_with_clear_error_for_hls_urls(): void
    {
        Http::fake();

        $this->app->instance(StreamTypeDetector::class, $this->fakeDetector(
            (new StreamDetection(url: 'https://cdn.example.com/live.m3u8'))
                ->markReachable('unknown', null, isHls: true),
        ));

        $job = new DiscoverStationJob('https://cdn.example.com/live.m3u8', 'token-2');
        $job->handle(app(ProviderManager::class), app(UrlSafetyGuard::class), app(StreamTypeDetector::class));

        $cached = Cache::get('radio:discovery:token-2');

        $this->assertSame('failed', $cached['status']);
        $this->assertStringContainsString('HLS', $cached['error']);
    }

    public function test_fails_for_unreachable_streams(): void
    {
        Http::fake();

        $this->app->instance(StreamTypeDetector::class, $this->fakeDetector(
            new StreamDetection(url: 'https://dead.example.com/stream'),
        ));

        $job = new DiscoverStationJob('https://dead.example.com/stream', 'token-3');
        $job->handle(app(ProviderManager::class), app(UrlSafetyGuard::class), app(StreamTypeDetector::class));

        $cached = Cache::get('radio:discovery:token-3');

        $this->assertSame('failed', $cached['status']);
    }

    /**
     * A detector double that returns a canned detection without probing.
     */
    private function fakeDetector(StreamDetection $detection): StreamTypeDetector
    {
        return new class($detection) extends StreamTypeDetector
        {
            public function __construct(
                private readonly StreamDetection $detection
            ) {}

            public function detect(string $url): StreamDetection
            {
                return $this->detection;
            }
        };
    }
}
