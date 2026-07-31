<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Services\ProviderManager;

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
    public function handle(ProviderManager $providerManager): void
    {
        $fallbackOrder = ['azuracast', 'icecast', 'shoutcast', 'revma'];

        // If a specific non-generic provider was requested, try it first, otherwise run smart discovery order
        $providersToTry = ($this->provider && ! in_array($this->provider, ['manual', 'revma'], true))
            ? array_unique(array_merge([$this->provider], $fallbackOrder))
            : $fallbackOrder;

        $lastError = null;

        foreach ($providersToTry as $providerName) {
            if ($providerName === 'manual') {
                continue;
            }

            try {
                $provider = $providerManager->driver($providerName);
                $result = $provider->discover($this->url);

                Cache::put("radio:discovery:{$this->token}", [
                    'status' => 'success',
                    'url' => $this->url,
                    'result' => array_merge($result->toArray(), ['provider' => $providerName]),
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
            'error' => $lastError?->getMessage() ?? 'All providers failed to discover this stream.',
        ], 600);
    }
}
