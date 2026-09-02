<?php

namespace Modules\Radio\Jobs;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Modules\Radio\Services\GeoIp\GeoIpService;
use Throwable;

class UpdateGeoIpDatabaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 1;

    /**
     * Timeout for the whole job (download + extract + atomic swap).
     *
     * @var int
     */
    public $timeout = 360;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public ?string $licenseKey = null
    ) {}

    /**
     * Execute the job.
     *
     * Runs the existing CLI command in the queue worker so a slow MaxMind
     * download never blocks a web request.
     */
    public function handle(GeoIpService $geoIpService): void
    {
        try {
            $licenseKey = $this->licenseKey ?: $geoIpService->getLicenseKey();

            if (empty($licenseKey)) {
                Log::error('MaxMind GeoIP update skipped: no license key configured.');

                return;
            }

            $exitCode = Artisan::call('radio:update-geoip', [
                '--force' => true,
                '--license-key' => $licenseKey,
            ]);

            if ($exitCode !== 0) {
                Log::error('MaxMind GeoIP update failed in background job.', [
                    'output' => Artisan::output(),
                ]);
            }
        } finally {
            Setting::set('geoip_downloading', 'false');
            Setting::set('geoip_download_started_at', null);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Throwable $e): void
    {
        Setting::set('geoip_downloading', 'false');
        Setting::set('geoip_download_started_at', null);

        Log::error('MaxMind GeoIP update job failed.', [
            'exception' => $e?->getMessage(),
        ]);
    }
}
