<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Radio\Jobs\UpdateGeoIpDatabaseJob;
use Modules\Radio\Services\GeoIp\GeoIpService;
use Throwable;

class GeoIpAdminController extends Controller
{
    /**
     * A queued download job runs at most `UpdateGeoIpDatabaseJob::$timeout`
     * (360s); a lock older than this window is considered stale (crashed worker,
     * queue outage, legacy flag) and is auto-healed on the next attempt.
     */
    protected const DOWNLOAD_STALENESS_MINUTES = 10;

    public function __construct(
        protected GeoIpService $geoIpService
    ) {}

    /**
     * Get the current GeoLite2 database status and metadata.
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'database' => $this->geoIpService->getDatabaseInfo(),
            'last_updated' => Setting::get('geoip_last_updated_at'),
            'downloading' => $this->isDownloadActive(),
        ]);
    }

    /**
     * Trigger downloading or updating the MaxMind GeoLite2 database.
     *
     * The actual download/extract runs as a queued job so a ~32MB MaxMind
     * download never blocks the web request; the frontend polls `status`
     * until the `geoip_downloading` flag clears.
     */
    public function download(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['nullable', 'string', 'max:255'],
        ]);

        $customKey = ! empty($validated['license_key']) ? trim((string) $validated['license_key']) : null;

        if ($customKey !== null) {
            Setting::set('maxmind_license_key', $customKey);
        }

        // Refuse to enqueue a second download while one is genuinely active.
        if ($this->isDownloadActive()) {
            return response()->json([
                'success' => false,
                'message' => __('A MaxMind database download is already in progress.'),
                'downloading' => true,
                'database' => $this->geoIpService->getDatabaseInfo(),
            ], 409);
        }

        // A flag that is set but stale/legacy (no start time, or started too long
        // ago) is cleared before enqueueing so the next download starts clean.
        if ($this->isDownloadFlagStale()) {
            $this->clearStaleDownloadFlag();
        }

        // The flag and the started-at timestamp must be written atomically so a
        // concurrent request can never observe `downloading=true` without a start time.
        Setting::set('geoip_downloading', 'true');
        Setting::set('geoip_download_started_at', now()->toIso8601String());

        UpdateGeoIpDatabaseJob::dispatch($customKey);

        return response()->json([
            'success' => true,
            'message' => __('MaxMind GeoLite2 database download started.'),
            'downloading' => true,
            'database' => $this->geoIpService->getDatabaseInfo(),
        ]);
    }

    /**
     * Test geolocation resolution for a given IP address.
     */
    public function test(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ip' => ['nullable', 'string', 'max:45'],
        ]);

        $targetIp = ! empty($validated['ip']) ? trim((string) $validated['ip']) : (string) $request->ip();

        $result = $this->geoIpService->testLookup($targetIp);

        return response()->json($result);
    }

    /**
     * Check whether a download is currently active. A stale lock (older than
     * the staleness window, or flagged without a start timestamp) is considered
     * inactive so the UI is never stuck on "downloading" forever after a crash
     * or a queue outage.
     *
     * Read-only: never mutates settings, so it is safe to call from `status()`.
     */
    protected function isDownloadActive(): bool
    {
        return filter_var(Setting::get('geoip_downloading', 'false'), FILTER_VALIDATE_BOOLEAN)
            && $this->isDownloadWithinStalenessWindow();
    }

    /**
     * True when the `geoip_downloading` flag is set but the lock is no longer
     * fresh (missing/invalid/too-old start timestamp). Used by `download()` to
     * decide whether the stale lock should be cleared before enqueueing.
     */
    protected function isDownloadFlagStale(): bool
    {
        if (! filter_var(Setting::get('geoip_downloading', 'false'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        return ! $this->isDownloadWithinStalenessWindow();
    }

    /**
     * True while the `geoip_downloading` flag is set AND the start timestamp is
     * fresh. Read-only: never mutates settings.
     */
    protected function isDownloadWithinStalenessWindow(): bool
    {
        $startedAt = Setting::get('geoip_download_started_at');

        if (empty($startedAt)) {
            return false;
        }

        try {
            $startedTime = Carbon::parse((string) $startedAt);

            return $startedTime->diffInMinutes(now()) < self::DOWNLOAD_STALENESS_MINUTES;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Clear a stuck download lock. Called only when enqueueing a new download,
     * never from a read-only endpoint.
     */
    protected function clearStaleDownloadFlag(): void
    {
        Setting::set('geoip_downloading', 'false');
        Setting::set('geoip_download_started_at', null);
    }
}
