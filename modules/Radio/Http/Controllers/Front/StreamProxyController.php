<?php

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\UrlSafetyGuard;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamProxyController extends Controller
{
    /**
     * Generate a signed, time-limited token for a station audio stream.
     * Tokens are valid for 24–25 hours and rounded down to 1-hour time windows
     * so that repeated serialization produces a stable URL without thrashing.
     */
    /**
     * Whether PHP's built-in dev server (php artisan serve) is serving the
     * request. The dev server is single-threaded, so the streaming proxy path
     * would block the entire application for the lifetime of the stream; both
     * URL emission and the stream endpoint switch to the direct upstream.
     *
     * Nullable so tests can force the branch; falls back to the real runtime
     * SAPI detection when not overridden.
     */
    public static ?bool $isBuiltInDevServer = null;

    public static function isBuiltInDevServer(): bool
    {
        // Only the single-threaded PHP built-in server is exempt, and only in a
        // local environment. A misconfigured production that happens to run
        // `php -S` must never leak the raw upstream URL or skip the token gate.
        return self::$isBuiltInDevServer
            ?? (php_sapi_name() === 'cli-server' && app()->environment('local'));
    }

    public static function generateToken(int $stationId, int $ttlSeconds = 86400): string
    {
        $expires = $ttlSeconds >= 3600
            ? (int) (floor(time() / 3600) * 3600) + $ttlSeconds
            : time() + $ttlSeconds;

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
     *
     * The proxy path is emitted relative (not absolute) so it resolves against
     * whichever scheme the page is actually served over. An absolute URL built
     * from `APP_URL` (default http://localhost) would be blocked as mixed
     * content on HTTPS deployments where nginx terminates TLS.
     */
    public static function getCloakedStreamUrl(RadioStation $station): string
    {
        $stationProxyEnabled = filter_var($station->settings_json['stream_proxy_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

        if (! $stationProxyEnabled) {
            return $station->stream_url;
        }

        // PHP's built-in dev server (php artisan serve) is single-threaded, so
        // stream() short-circuits to a redirect to the upstream instead of
        // streaming endless bytes (which would block the whole app). The browser
        // then follows the redirect cross-origin with no CORS headers, and Web
        // Audio zeroes out the media source. Hand the direct upstream URL to the
        // player instead; the player detects the cross-origin stream and skips
        // Web Audio monitoring rather than mis-reporting dead air. Production
        // web servers (nginx/apache) always use the proxied bytes path.
        if (self::isBuiltInDevServer()) {
            return $station->stream_url;
        }

        $protectionEnabled = filter_var(Setting::get('radio_stream_protection_enabled', 'true'), FILTER_VALIDATE_BOOLEAN);
        $identifier = $station->slug ?: (string) $station->id;

        if (! $protectionEnabled) {
            return route('radio.stream.proxy', ['station' => $identifier], false);
        }

        $token = self::generateToken($station->id);

        return route('radio.stream.proxy', ['station' => $identifier, 'token' => $token], false);
    }

    /**
     * Proxy audio stream bytes to client while hiding the real upstream URL.
     */
    public function stream(Request $request, string $station): mixed
    {
        if ($request->isMethod('OPTIONS')) {
            return response('', 204, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
                'Access-Control-Max-Age' => '86400',
            ]);
        }

        if (session()->isStarted()) {
            session()->save();
        }

        $stationModel = RadioStation::where('slug', $station)
            ->orWhere('id', is_numeric($station) ? (int) $station : 0)
            ->firstOrFail();

        if (self::isBuiltInDevServer()) {
            return redirect()->away($stationModel->stream_url, 302, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
            ]);
        }

        $stationProxyEnabled = filter_var($stationModel->settings_json['stream_proxy_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

        if (! $stationProxyEnabled) {
            return response()->json([
                'error' => 'Stream proxy is disabled for this station.',
            ], 403, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
            ]);
        }

        $protectionEnabled = filter_var(Setting::get('radio_stream_protection_enabled', 'true'), FILTER_VALIDATE_BOOLEAN);

        if ($protectionEnabled) {
            $token = $request->query('token');
            if (! self::validateToken($stationModel->id, $token)) {
                return response()->json([
                    'error' => 'Invalid or expired stream playback token.',
                ], 403, [
                    'Access-Control-Allow-Origin' => '*',
                    'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                    'Access-Control-Allow-Headers' => '*',
                ]);
            }
        }

        $streamUrl = $stationModel->stream_url;

        if (empty($streamUrl) || ! $this->isAllowedUrl($streamUrl)) {
            abort(404, 'Audio stream unavailable.');
        }

        // Web Server Offloading (X-Accel-Redirect for Nginx).
        // Only emits X-Accel-Redirect when the site setting is enabled AND the
        // front-end nginx explicitly signals via `X-Nginx-Accel: 1` that the
        // `/internal-stream-proxy` location actually exists. Nginx proxies always
        // add `X-Real-IP`/`X-Forwarded-Server`, so detecting nginx by those (or by
        // SERVER_SOFTWARE) would emit X-Accel-Redirect on deployments without the
        // internal location and break playback with an nginx 500.
        $offloadingEnabled = (bool) Setting::get('radio_stream_offloading_enabled', false);
        $offloadingConfigured = $request->hasHeader('X-Nginx-Accel');

        if ($offloadingEnabled && $offloadingConfigured) {
            // urlencode keeps query/fragment delimiters inside the URL argument so
            // nginx's `$arg_url` captures the full upstream address, and neutralises
            // any CR/LF so an admin-supplied stream URL cannot inject headers.
            return response('', 200, [
                'X-Accel-Redirect' => '/internal-stream-proxy?url='.urlencode($streamUrl),
                'Content-Type' => $this->detectContentType($streamUrl),
                'Cache-Control' => 'no-cache, no-store, must-revalidate, private',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Content-Type-Options' => 'nosniff',
                'X-Accel-Buffering' => 'no',
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
            ]);
        }

        $contentType = $this->detectContentType($streamUrl);

        // Open the upstream stream up-front so a failure is reported as a real
        // 502 instead of a 200 response that then stalls with an empty body.
        $fp = $this->openUpstream($streamUrl);
        if (! $fp) {
            return response()->json([
                'error' => 'Audio stream unavailable.',
            ], 502, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
            ]);
        }

        return new StreamedResponse(function () use ($fp) {
            set_time_limit(0);
            ignore_user_abort(true);

            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            @ob_implicit_flush(true);
            if (function_exists('apache_setenv')) {
                @apache_setenv('no-gzip', '1');
            }
            @ini_set('zlib.output_compression', '0');

            stream_set_timeout($fp, 15);
            stream_set_chunk_size($fp, 4096);

            while (! feof($fp) && ! connection_aborted()) {
                $buffer = fread($fp, 4096);
                if ($buffer === false) {
                    break;
                }
                if ($buffer === '') {
                    // Idle read — keep the client alive briefly, then re-check
                    // whether the upstream or the client connection died.
                    if (! connection_aborted()) {
                        usleep(2000);

                        continue;
                    }

                    break;
                }
                echo $buffer;

                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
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
            'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
            'Access-Control-Allow-Headers' => '*',
        ]);
    }

    /**
     * Open the upstream audio stream for proxying.
     *
     * Factored behind a method so tests can stub the network boundary instead
     * of hitting a live external stream origin.
     *
     * @return resource|null
     */
    protected function openUpstream(string $streamUrl): mixed
    {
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
        if ($fp === false) {
            Log::warning("StreamProxyController: Unable to open upstream stream {$streamUrl}");

            return null;
        }

        return $fp;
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
     * SSRF guard — reject localhost, private/reserved IPs, and non-http(s).
     */
    private function isAllowedUrl(string $url): bool
    {
        return app(UrlSafetyGuard::class)->isAllowed($url);
    }
}
