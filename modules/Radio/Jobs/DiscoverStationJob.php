<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Radio\DTO\StreamDetection;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\Stream\StreamTypeDetector;
use Modules\Radio\Services\UrlSafetyGuard;

class DiscoverStationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const FALLBACK_ORDER = ['azuracast', 'radiojar', 'revma', 'icecast', 'shoutcast'];

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected string $url,
        protected string $token,
        protected ?string $provider = null
    ) {}

    /**
     * Execute the job.
     *
     * The URL is fingerprinted first (server software, codec, bitrate,
     * playlist resolution) so the best-matching provider is tried before the
     * fallback chain, and so an honest result can be assembled from the
     * fingerprint when no dedicated provider claims the URL.
     */
    public function handle(ProviderManager $providerManager, UrlSafetyGuard $urlSafety, StreamTypeDetector $detector): void
    {
        if (! $urlSafety->isAllowed($this->url)) {
            Cache::put("radio:discovery:{$this->token}", [
                'status' => 'failed',
                'url' => $this->url,
                'result' => null,
                'error' => 'The provided stream URL is not allowed.',
            ], 600);

            return;
        }

        $fingerprint = null;

        try {
            $fingerprint = $detector->detect($this->url);
        } catch (\Throwable $e) {
            Log::info('Stream fingerprinting failed during discovery', [
                'url' => $this->url,
                'error' => $e->getMessage(),
            ]);
        }

        $detectedProvider = $this->detectProviderFromHost() ?: $fingerprint?->providerHint;
        $targetProvider = $this->provider ?: $detectedProvider;

        $providersToTry = $targetProvider !== null
            ? array_unique(array_merge([$targetProvider], self::FALLBACK_ORDER))
            : self::FALLBACK_ORDER;

        $lastError = null;

        foreach ($providersToTry as $providerName) {
            if ($providerName === 'manual') {
                continue;
            }

            try {
                $provider = $providerManager->driver($providerName);
                $result = $provider->discover($this->url);

                $discoveryData = $this->enrichResult(
                    array_merge($result->toArray(), ['provider' => $providerName]),
                    $fingerprint,
                );

                Cache::put("radio:discovery:{$this->token}", [
                    'status' => 'success',
                    'url' => $this->url,
                    'result' => $discoveryData,
                    'error' => null,
                ], 600);

                return;
            } catch (\Throwable $e) {
                $lastError = $e;
            }
        }

        // No dedicated provider claimed the URL — fall back to an honest
        // fingerprint-based result instead of fabricated defaults.
        if ($fingerprint !== null && $fingerprint->isReachable && ! $fingerprint->isHls) {
            $discoveryData = $this->enrichResult($this->resultFromFingerprint($fingerprint), $fingerprint);

            Cache::put("radio:discovery:{$this->token}", [
                'status' => 'success',
                'url' => $this->url,
                'result' => $discoveryData,
                'error' => null,
            ], 600);

            return;
        }

        $error = $fingerprint !== null && $fingerprint->isHls
            ? 'HLS (m3u8) streams are not supported yet. Provide the direct ICY stream URL instead.'
            : 'All providers failed to discover this stream.';

        Cache::put("radio:discovery:{$this->token}", [
            'status' => 'failed',
            'url' => $this->url,
            'result' => null,
            'error' => $error,
        ], 600);

        if ($lastError !== null) {
            Log::info('Station discovery failed', [
                'url' => $this->url,
                'error' => $lastError->getMessage(),
            ]);
        }
    }

    /**
     * Hostname-based provider hints for the two commercial CDNs we integrate
     * with — these cannot be told apart from ICY headers alone.
     */
    protected function detectProviderFromHost(): ?string
    {
        $urlLower = strtolower($this->url);

        if (str_contains($urlLower, 'radiojar.com')) {
            return 'radiojar';
        }

        if (str_contains($urlLower, 'revma')) {
            return 'revma';
        }

        return null;
    }

    /**
     * Fill provider gaps from the fingerprint (never overwrite real data) and
     * switch the stream URL to the resolved mount when the original URL was a
     * playlist.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function enrichResult(array $data, ?StreamDetection $fingerprint): array
    {
        if ($fingerprint === null) {
            return $data;
        }

        if ($fingerprint->resolvedUrl !== null
            && $fingerprint->resolvedUrl !== $this->url
            && (($data['stream_url'] ?? null) === $this->url || ($data['stream_url'] ?? null) === null)) {
            $data['stream_url'] = $fingerprint->resolvedUrl;
        }

        $data['stream_type'] = $fingerprint->isHls
            ? 'hls'
            : ($fingerprint->isPlaylist ? 'playlist' : 'icy');

        foreach (['codec' => 'codec', 'bitrate' => 'bitrate', 'genre' => 'genre', 'description' => 'description', 'website' => 'website'] as $from => $to) {
            if (($data[$to] ?? null) === null && $fingerprint->{$from} !== null) {
                $data[$to] = $fingerprint->{$from};
            }
        }

        if ((($data['name'] ?? null) === null || str_ends_with((string) $data['name'], ' Stream')) && $fingerprint->name !== null) {
            $data['name'] = $fingerprint->name;
        }

        return $data;
    }

    /**
     * Build a generic discovery result from the fingerprint alone.
     *
     * @return array<string, mixed>
     */
    protected function resultFromFingerprint(StreamDetection $fingerprint): array
    {
        $streamUrl = $fingerprint->resolvedUrl ?? $this->url;
        $host = (string) parse_url($streamUrl, PHP_URL_HOST);
        $hostName = $host !== '' ? (preg_replace('/^www\./', '', $host) ?? $host) : '';
        $name = $fingerprint->name ?? ($hostName !== '' ? ucfirst($hostName) : 'Radio Stream');

        return [
            'name' => $name,
            'stream_url' => $streamUrl,
            'codec' => $fingerprint->codec,
            'bitrate' => $fingerprint->bitrate,
            'mount_name' => $fingerprint->mountName,
            'api_base_url' => null,
            'station_identifier' => null,
            'supports_metadata' => true,
            'supports_history' => false,
            'supports_listeners' => true,
            'supports_artwork' => false,
            'supports_requests' => false,
            'available_stations' => [],
            'genre' => $fingerprint->genre,
            'description' => $fingerprint->description,
            'website' => $fingerprint->website,
            'provider' => $fingerprint->providerHint ?? 'manual',
        ];
    }
}
