<?php

namespace Modules\Radio\Services\GeoIp;

use App\Models\Setting;
use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\Radio\DTO\GeoLocationResult;
use Throwable;

class GeoIpService
{
    protected ?Reader $reader = null;

    /**
     * In-memory cache for successfully resolved IPs in the current lifecycle.
     *
     * @var array<string, GeoLocationResult>
     */
    protected array $resolvedCache = [];

    /**
     * Check if GeoIP lookup is globally enabled.
     */
    public function isEnabled(): bool
    {
        $setting = Setting::get('radio_geoip_enabled');

        if ($setting !== null) {
            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('radio.geoip.enabled', true);
    }

    /**
     * Get the configured path to the GeoLite2 database file.
     */
    public function getDatabasePath(): string
    {
        return (string) config('radio.geoip.db_path', storage_path('app/geoip/GeoLite2-City.mmdb'));
    }

    /**
     * Check if the GeoLite2 database file exists and is readable.
     */
    public function isDatabaseAvailable(): bool
    {
        $path = $this->getDatabasePath();

        return file_exists($path) && is_readable($path) && (filesize($path) ?: 0) > 1024;
    }

    /**
     * Get the active MaxMind license key (from DB setting or .env config fallback).
     */
    public function getLicenseKey(): string
    {
        $key = Setting::get('maxmind_license_key');

        if (! empty($key)) {
            return trim((string) $key);
        }

        return trim((string) config('radio.geoip.license_key', ''));
    }

    /**
     * Locate geolocation details for a given IP address.
     */
    public function locate(?string $ip = null, ?Request $request = null): ?GeoLocationResult
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $request = $request ?? request();
        $targetIp = $ip ?: $request->ip();

        if (empty($targetIp)) {
            return null;
        }

        if (array_key_exists($targetIp, $this->resolvedCache)) {
            return $this->resolvedCache[$targetIp];
        }

        // 1. Cloudflare CDN Headers shortcut (if running behind Cloudflare)
        if ($this->isCloudflareGeoPresent($request, $targetIp)) {
            $cfResult = $this->resolveFromCloudflareHeaders($request, $targetIp);
            if ($cfResult !== null) {
                $this->resolvedCache[$targetIp] = $cfResult;

                return $cfResult;
            }
        }

        // 2. Private or Loopback IP handling
        if (! $this->isPublicIp($targetIp)) {
            $fallback = $this->resolvePrivateIpFallback($targetIp);

            // Only cache a successful private-IP fallback; a null result can
            // become resolvable later in the request (e.g. the GeoLite2 DB is
            // installed while a background job runs) and must not be sticky.
            if ($fallback !== null) {
                $this->resolvedCache[$targetIp] = $fallback;
            }

            return $fallback;
        }

        // 3. Local MaxMind GeoLite2 MMDB resolution
        $result = $this->resolveFromMaxMind($targetIp);

        // Same rule as above: cache only non-null successes so a temporarily
        // unavailable DB does not poison the rest of the request lifecycle.
        if ($result !== null) {
            $this->resolvedCache[$targetIp] = $result;
        }

        return $result;
    }

    /**
     * Resolve IP using the local MaxMind GeoLite2-City database.
     */
    protected function resolveFromMaxMind(string $ip): ?GeoLocationResult
    {
        if (! $this->isDatabaseAvailable()) {
            return null;
        }

        try {
            $reader = $this->getReader();
            if ($reader === null) {
                return null;
            }

            $record = $reader->city($ip);

            return new GeoLocationResult(
                ip: $ip,
                countryCode: $record->country->isoCode,
                countryName: $record->country->name,
                regionCode: $record->mostSpecificSubdivision->isoCode,
                regionName: $record->mostSpecificSubdivision->name,
                cityName: $record->city->name,
                postalCode: $record->postal->code,
                latitude: $record->location->latitude,
                longitude: $record->location->longitude,
                timeZone: $record->location->timeZone,
                source: 'maxmind',
            );
        } catch (AddressNotFoundException) {
            // Address is not present in GeoLite2 database
            return null;
        } catch (Throwable $e) {
            Log::warning('GeoIpService lookup failed: '.$e->getMessage(), ['ip' => $ip]);

            return null;
        }
    }

    /**
     * Check if the given IP is a public routable IP.
     */
    public function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * Provide a fallback for local / private development IPs.
     */
    protected function resolvePrivateIpFallback(string $ip): ?GeoLocationResult
    {
        // When running in local/testing environment, provide a sensible mock if configured
        if (app()->environment('local', 'testing')) {
            $mockCity = config('radio.geoip.mock_city');
            if (! empty($mockCity)) {
                return new GeoLocationResult(
                    ip: $ip,
                    countryCode: 'ID',
                    countryName: 'Indonesia',
                    regionCode: 'JB',
                    regionName: 'Jawa Barat',
                    cityName: (string) $mockCity,
                    postalCode: '40115',
                    latitude: -6.917464,
                    longitude: 107.619123,
                    timeZone: 'Asia/Jakarta',
                    source: 'local_mock',
                );
            }
        }

        return null;
    }

    /**
     * Check if Cloudflare geo headers are present on the request.
     */
    protected function isCloudflareGeoPresent(Request $request, string $ip): bool
    {
        return $request->ip() === $ip && $request->hasHeader('CF-IPCountry');
    }

    /**
     * Parse geolocation from Cloudflare edge headers.
     */
    protected function resolveFromCloudflareHeaders(Request $request, string $ip): ?GeoLocationResult
    {
        $countryCode = $request->header('CF-IPCountry');
        $cityName = $request->header('CF-IPCity');
        $regionName = $request->header('CF-Region');
        $regionCode = $request->header('CF-Region-Code');
        $postalCode = $request->header('CF-Postal-Code');
        $latitude = is_numeric($request->header('CF-IPLatitude')) ? (float) $request->header('CF-IPLatitude') : null;
        $longitude = is_numeric($request->header('CF-IPLongitude')) ? (float) $request->header('CF-IPLongitude') : null;
        $timeZone = $request->header('CF-Timezone');

        if (empty($countryCode) && empty($cityName)) {
            return null;
        }

        return new GeoLocationResult(
            ip: $ip,
            countryCode: is_string($countryCode) ? $countryCode : null,
            countryName: null,
            regionCode: is_string($regionCode) ? $regionCode : null,
            regionName: is_string($regionName) ? $regionName : null,
            cityName: is_string($cityName) ? $cityName : null,
            postalCode: is_string($postalCode) ? $postalCode : null,
            latitude: $latitude,
            longitude: $longitude,
            timeZone: is_string($timeZone) ? $timeZone : null,
            source: 'cloudflare',
        );
    }

    /**
     * Get or instantiate the GeoIp2 Reader instance.
     */
    protected function getReader(): ?Reader
    {
        if ($this->reader !== null) {
            return $this->reader;
        }

        $dbPath = $this->getDatabasePath();

        if (! file_exists($dbPath) || ! is_readable($dbPath)) {
            return null;
        }

        try {
            $this->reader = new Reader($dbPath);

            return $this->reader;
        } catch (Throwable $e) {
            Log::error('Failed to initialize GeoIp2 Reader: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Get status information about the GeoLite2 database file.
     *
     * @return array{
     *     exists: bool,
     *     path: string,
     *     size_bytes: int,
     *     size_formatted: string,
     *     last_modified: string|null,
     *     license_key_configured: bool,
     *     enabled: bool
     * }
     */
    public function getDatabaseInfo(): array
    {
        $path = $this->getDatabasePath();
        $exists = file_exists($path);
        $size = $exists ? (int) (filesize($path) ?: 0) : 0;
        $lastModified = $exists ? Carbon::createFromTimestamp((int) filemtime($path))->toIso8601String() : null;

        return [
            'exists' => $exists && $size > 1024,
            'path' => $path,
            'size_bytes' => $size,
            'size_formatted' => $this->formatBytes($size),
            'last_modified' => $lastModified,
            'license_key_configured' => ! empty($this->getLicenseKey()),
            'enabled' => $this->isEnabled(),
        ];
    }

    /**
     * Run a test lookup for diagnostics.
     *
     * @return array{
     *     ip: string,
     *     is_public: bool,
     *     success: bool,
     *     location: array<string, mixed>|null,
     *     error: string|null
     * }
     */
    public function testLookup(string $ip): array
    {
        $cleanIp = trim($ip);
        $isPublic = $this->isPublicIp($cleanIp);

        if (! $isPublic) {
            // Reject private/loopback/reserved ranges outright: the test tool
            // must not act as a probe of the internal network.
            return [
                'ip' => $cleanIp,
                'is_public' => false,
                'success' => false,
                'location' => null,
                'error' => 'Only public IP addresses can be looked up. Private, loopback, and reserved ranges are not supported.',
            ];
        }

        if (! $this->isDatabaseAvailable()) {
            return [
                'ip' => $cleanIp,
                'is_public' => $isPublic,
                'success' => false,
                'location' => null,
                'error' => 'GeoLite2 database file is not installed or available on this server.',
            ];
        }

        $result = $this->locate($cleanIp);

        if ($result === null) {
            return [
                'ip' => $cleanIp,
                'is_public' => $isPublic,
                'success' => false,
                'location' => null,
                'error' => 'No location records found for this IP address.',
            ];
        }

        return [
            'ip' => $cleanIp,
            'is_public' => $isPublic,
            'success' => true,
            'location' => $result->toArray(),
            'error' => null,
        ];
    }

    /**
     * Format bytes into human readable format.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $power), $precision).' '.$units[$power];
    }
}
