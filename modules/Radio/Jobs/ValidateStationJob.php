<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Contracts\ProviderContract;

class ValidateStationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected string $url,
        protected string $token
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ProviderContract $provider): void
    {
        try {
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
