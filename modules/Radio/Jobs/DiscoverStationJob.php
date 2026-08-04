<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\UrlSafetyGuard;

class DiscoverStationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
     * Tries the selected provider first, then falls back to others.
     */
    public function handle(ProviderManager $providerManager, UrlSafetyGuard $urlSafety): void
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

        $detectedProvider = null;
        $urlLower = strtolower($this->url);
        if (str_contains($urlLower, 'radiojar.com')) {
            $detectedProvider = 'radiojar';
        } elseif (str_contains($urlLower, 'revma')) {
            $detectedProvider = 'revma';
        }

        $targetProvider = $this->provider ?: $detectedProvider;
        $fallbackOrder = ['azuracast', 'radiojar', 'revma', 'icecast', 'shoutcast'];

        $providersToTry = $targetProvider
            ? array_unique(array_merge([$targetProvider], $fallbackOrder))
            : $fallbackOrder;

        $lastError = null;

        foreach ($providersToTry as $providerName) {
            if ($providerName === 'manual') {
                continue;
            }

            try {
                $provider = $providerManager->driver($providerName);
                $result = $provider->discover($this->url);

                $discoveryData = array_merge($result->toArray(), ['provider' => $providerName]);

                if ($providerName === 'radiojar' || str_contains(strtolower($this->url), 'radiojar.com')) {
                    $existingSettings = $discoveryData['settings_json'] ?? [];
                    $discoveryData['settings_json'] = array_merge($existingSettings, ['stream_proxy_enabled' => false]);
                }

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

        Cache::put("radio:discovery:{$this->token}", [
            'status' => 'failed',
            'url' => $this->url,
            'result' => null,
            'error' => 'All providers failed to discover this stream.',
        ], 600);

        if ($lastError !== null) {
            Log::info('Station discovery failed', [
                'url' => $this->url,
                'error' => $lastError->getMessage(),
            ]);
        }
    }
}
