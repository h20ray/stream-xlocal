<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\UrlSafetyGuard;

class ValidateStationJob implements ShouldQueue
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
    public function handle(ProviderManager $providerManager, UrlSafetyGuard $urlSafety): void
    {
        if (! $urlSafety->isAllowed($this->url)) {
            Cache::put("radio:validation:{$this->token}", [
                'status' => 'failed',
                'url' => $this->url,
                'result' => null,
                'error' => 'The provided stream URL is not allowed.',
            ], 600);

            return;
        }

        try {
            $provider = $providerManager->driver($this->provider);
            $isValid = $provider->validate($this->url);

            Cache::put("radio:validation:{$this->token}", [
                'status' => 'success',
                'url' => $this->url,
                'result' => ['is_valid' => $isValid],
                'error' => null,
            ], 600);
        } catch (\Throwable $e) {
            Cache::put("radio:validation:{$this->token}", [
                'status' => 'failed',
                'url' => $this->url,
                'result' => null,
                'error' => $e->getMessage(),
            ], 600);
        }
    }
}
