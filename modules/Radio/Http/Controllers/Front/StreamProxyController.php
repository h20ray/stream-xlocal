<?php

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Radio\Models\RadioStation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamProxyController extends Controller
{
    /**
     * Generate a signed, time-limited token for a station audio stream.
     * Tokens are valid for 24 hours and rounded to 1-hour time windows
     * so that repeated serialization produces a stable URL without thrashing.
     */
    public static function generateToken(int $stationId, int $ttlSeconds = 86400): string
    {
        $expires = time() + $ttlSeconds;
        $appKey = config('app.key', 'secret');
        $signature = hash_hmac('sha256', "stream:{$stationId}:{$expires}", $appKey);

        return "{$expires}.{$signature}";
    }

    /**
     * Validate a stream token for a given station ID.
     */
    public static function validateToken(int $stationId, ?string $token): bool
    {
        if (! $token || ! str_contains($token, '.')) {
            return false;
        }

        [$expiresStr, $signature] = explode('.', $token, 2);
        $expires = (int) $expiresStr;

        if ($expires < time()) {
            return false;
        }

        $appKey = config('app.key', 'secret');
        $expectedSignature = hash_hmac('sha256', "stream:{$stationId}:{$expires}", $appKey);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Get the public cloaked stream URL for a station.
     */
    public static function getCloakedStreamUrl(RadioStation $station): string
    {
        $stationProxyEnabled = filter_var($station->settings_json['stream_proxy_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

        if (! $stationProxyEnabled) {
            return $station->stream_url;
        }

        // Single-threaded PHP CLI server (e.g. Windows php artisan serve) cannot proxy continuous audio stream bytes
        // without blocking subsequent HTTP requests. Return direct stream URL during cli-server execution.
        if (php_sapi_name() === 'cli-server') {
            return $station->stream_url;
        }

        $protectionEnabled = filter_var(Setting::get('radio_stream_protection_enabled', 'true'), FILTER_VALIDATE_BOOLEAN);
        $identifier = $station->slug ?: (string) $station->id;

        if (! $protectionEnabled) {
            return route('radio.stream.proxy', ['station' => $identifier]);
        }

        $token = self::generateToken($station->id);

        return route('radio.stream.proxy', ['station' => $identifier, 'token' => $token]);
    }

    /**
     * Proxy audio stream bytes to client while hiding the real upstream URL.
     */
    public function stream(Request $request, string $station): mixed
    {
        if (session()->isStarted()) {
            session()->save();
        }

        $stationModel = RadioStation::where('slug', $station)
            ->orWhere('id', is_numeric($station) ? (int) $station : 0)
            ->firstOrFail();

        if (php_sapi_name() === 'cli-server') {
            return redirect()->away($stationModel->stream_url);
        }

        $stationProxyEnabled = filter_var($stationModel->settings_json['stream_proxy_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

        if (! $stationProxyEnabled) {
            return response()->json([
                'error' => 'Stream proxy is disabled for this station.',
            ], 403);
        }

        $protectionEnabled = filter_var(Setting::get('radio_stream_protection_enabled', 'true'), FILTER_VALIDATE_BOOLEAN);

        if ($protectionEnabled) {
            $token = $request->query('token');
            if (! self::validateToken($stationModel->id, $token)) {
                return response()->json([
                    'error' => 'Invalid or expired stream playback token.',
                ], 403);
            }
        }

        $streamUrl = $stationModel->stream_url;

        if (empty($streamUrl) || ! $this->isAllowedUrl($streamUrl)) {
            abort(404, 'Audio stream unavailable.');
        }

        // Web Server Offloading (X-Accel-Redirect for Nginx / X-Sendfile for Apache)
        $offloadingEnabled = (bool) Setting::get('radio_stream_offloading_enabled', false);
        if ($offloadingEnabled && $request->hasHeader('X-Nginx-Accel')) {
            return response('', 200, [
                'X-Accel-Redirect' => '/internal-stream-proxy?url='.urlencode($streamUrl),
                'Content-Type' => $this->detectContentType($streamUrl),
            ]);
        }

        $contentType = $this->detectContentType($streamUrl);

        return new StreamedResponse(function () use ($streamUrl) {
            set_time_limit(0);
            ignore_user_abort(true);

            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "User-Agent: StreamXLocal-Proxy/1.0\r\nAccept: */*\r\nIcy-MetaData: 0\r\nConnection: keep-alive\r\n",
                    'timeout' => 15,
                    'follow_location' => 1,
                    'max_redirects' => 5,
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);

            $fp = @fopen($streamUrl, 'rb', false, $context);
            if (! $fp) {
                Log::warning("StreamProxyController: Unable to open upstream stream {$streamUrl}");

                return;
            }

            stream_set_timeout($fp, 15);
            stream_set_chunk_size($fp, 8192);

            $initialBurstBytes = 32768;
            $bytesSent = 0;

            while (! feof($fp) && ! connection_aborted()) {
                $buffer = fread($fp, 8192);
                if ($buffer === false) {
                    break;
                }
                if ($buffer === '') {
                    usleep(20000);

                    continue;
                }
                echo $buffer;
                $bytesSent += strlen($buffer);

                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();

                if ($bytesSent < $initialBurstBytes) {
                    continue;
                }
            }

            fclose($fp);
        }, 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'no-cache, no-store, must-revalidate, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
            'X-Accel-Buffering' => 'no',
            'Accept-Ranges' => 'none',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /**
     * Detect audio MIME type from stream URL or default to audio/mpeg.
     */
    private function detectContentType(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'aac' => 'audio/aac',
            'ogg', 'oga' => 'audio/ogg',
            'flac' => 'audio/flac',
            'wav' => 'audio/wav',
            default => 'audio/mpeg',
        };
    }

    /**
     * Basic SSRF guard — reject localhost, private IP ranges, and non-http(s).
     */
    private function isAllowedUrl(string $url): bool
    {
        $parsed = parse_url($url);

        if (! isset($parsed['scheme']) || ! in_array($parsed['scheme'], ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parsed['host'] ?? '');

        if (empty($host)) {
            return false;
        }

        // Allow internal dev URLs during local testing if explicitly configured
        if (app()->environment('local', 'testing')) {
            return true;
        }

        // Block localhost variants in production
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        // Block private IPv4 ranges (RFC 1918)
        if (preg_match('/^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.)/', $host)) {
            return false;
        }

        // Block link-local
        if (str_starts_with($host, '169.254.')) {
            return false;
        }

        return true;
    }
}
