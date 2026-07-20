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
     */
    public function handle(ProviderManager $providerManager): void
    {
        try {
            $provider = $providerManager->driver($this->provider);
            $result = $provider->discover($this->url);

            Cache::put("radio:discovery:{$this->token}", [
                'status' => 'success',
                'url' => $this->url,
                'result' => $result->toArray(),
                'error' => null,
            ], 600);
        } catch (\Throwable $e) {
            Cache::put("radio:discovery:{$this->token}", [
                'status' => 'failed',
                'url' => $this->url,
                'result' => null,
                'error' => $e->getMessage(),
            ], 600);
        }
    }
}
