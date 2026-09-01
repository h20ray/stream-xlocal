<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Radio\Jobs\UpdateGeoIpDatabaseJob;
use Modules\Radio\Services\GeoIp\GeoIpService;

class GeoIpAdminController extends Controller
{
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
            'downloading' => filter_var(Setting::get('geoip_downloading', 'false'), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    /**
     * Trigger downloading or updating the MaxMind GeoLite2 database.
     *
     * The actual download/extract runs as a queued job so a ~60MB MaxMind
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

        // Refuse to enqueue a second download while one is already running.
        if (filter_var(Setting::get('geoip_downloading', 'false'), FILTER_VALIDATE_BOOLEAN)) {
            return response()->json([
                'success' => false,
                'message' => __('A MaxMind database download is already in progress.'),
                'downloading' => true,
                'database' => $this->geoIpService->getDatabaseInfo(),
            ], 409);
        }

        Setting::set('geoip_downloading', 'true');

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
}
