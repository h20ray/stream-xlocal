<?php

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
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

    /**
     * Content-Type reported by the upstream during the last openUpstream()
     * call, or null when it could not be captured (e.g. the method was
     * stubbed in tests). Consumed by stream() before falling back to
     * extension-based guessing.
     */
    protected ?string $upstreamContentType = null;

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

        // Some stations are configured with a playlist file (.pls / .m3u)
        // rather than the direct mount — resolve to the first entry so the
        // proxy streams actual audio instead of playlist XML.
        $streamUrl = $this->resolvePlaylistUrl($streamUrl);

        if ($streamUrl === null || ! $this->isAllowedUrl($streamUrl)) {
            return response()->json([
                'error' => 'Audio stream playlist could not be resolved.',
            ], 502, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
            ]);
        }

        // HLS (m3u8) needs segment-rewriting and an HLS-capable player — fail
        // loudly instead of streaming a text playlist with audio/mpeg.
        if ($this->isHlsUrl($streamUrl)) {
            return response()->json([
                'error' => 'HLS (m3u8) streams are not supported by the proxy yet.',
            ], 502, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
            ]);
        }

        // Web Server Offloading (X-Accel-Redirect for Nginx).
        // Only emits X-Accel-Redirect when the site setting is enabled AND the
        // front-end nginx explicitly signals via `X-Nginx-Accel: 1` that the
        // `/internal-stream-proxy` location actually exists. Nginx proxies always
        // add `X-Real-IP`/`X-Forwarded-Server`, so detecting nginx by those (or by
        // SERVER_SOFTWARE) would emit X-Accel-Redirect on deployments without the
        // internal location and break playback with an nginx 500.
        $offloadingEnabled = filter_var(
            Setting::get('radio_stream_offloading_enabled', 'false'),
            FILTER_VALIDATE_BOOLEAN,
        );
        $accelSecret = (string) config('radio.nginx_accel_secret', '');
        $accelHeader = (string) $request->header('X-Nginx-Accel', '');
        $offloadingConfigured = $accelSecret !== ''
            ? hash_equals($accelSecret, $accelHeader)
            : $request->hasHeader('X-Nginx-Accel');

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

        $contentType = $this->upstreamContentType ?? $this->detectContentType($streamUrl);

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

        $contentType = $this->upstreamContentType ?? $contentType;

        return new StreamedResponse(function () use ($fp) {
            set_time_limit(0);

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

            $idleSince = null;
            $maxIdleSeconds = 15.0;

            while (! feof($fp) && ! connection_aborted()) {
                $buffer = fread($fp, 4096);
                if ($buffer === false) {
                    break;
                }

                $meta = stream_get_meta_data($fp);
                if ($meta['timed_out']) {
                    break;
                }

                if ($buffer === '') {
                    $idleSince ??= microtime(true);
                    if ((microtime(true) - $idleSince) >= $maxIdleSeconds) {
                        break;
                    }

                    if (! connection_aborted()) {
                        usleep(10000);

                        continue;
                    }

                    break;
                }

                $idleSince = null;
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
     * of hitting a live external stream origin. The upstream's Content-Type is
     * captured into $upstreamContentType so stream() can forward the real
     * answer instead of guessing from the URL extension.
     *
     * @return resource|null
     */
    protected function openUpstream(string $streamUrl): mixed
    {
        $this->upstreamContentType = null;
        $currentUrl = $streamUrl;
        $maxRedirects = 5;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            if (! $this->isAllowedUrl($currentUrl)) {
                Log::warning('StreamProxyController: Blocked disallowed upstream redirect '.$this->sanitizeUrl($currentUrl));

                return null;
            }

            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "User-Agent: StreamXLocal-Proxy/1.0\r\nAccept: */*\r\nIcy-MetaData: 0\r\nConnection: keep-alive\r\n",
                    'timeout' => 15,
                    'follow_location' => 0,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    // Fail closed on TLS, matching the header probe. Operators of
                    // upstreams with broken certificates can opt out explicitly.
                    'verify_peer' => ! config('radio.stream_proxy.allow_insecure_tls', false),
                    'verify_peer_name' => ! config('radio.stream_proxy.allow_insecure_tls', false),
                ],
            ]);

            $fp = @fopen($currentUrl, 'rb', false, $context);
            if ($fp === false) {
                Log::warning('StreamProxyController: Unable to open upstream stream '.$this->sanitizeUrl($currentUrl));

                return null;
            }

            $headers = function_exists('http_get_last_response_headers')
                ? (http_get_last_response_headers() ?? [])
                : (stream_get_meta_data($fp)['wrapper_data'] ?? []);

            $statusCode = null;
            $location = null;
            $contentType = null;

            foreach ($headers as $header) {
                if (! is_string($header)) {
                    continue;
                }
                if (preg_match('/^(?:HTTP\/\S+|ICY)\s+(\d{3})/i', $header, $matches)) {
                    $statusCode = (int) $matches[1];
                    $location = null;
                    $contentType = null;
                } elseif (stripos($header, 'location:') === 0) {
                    $location = trim(substr($header, strlen('location:')));
                } elseif (stripos($header, 'content-type:') === 0) {
                    $contentType = trim(substr($header, strlen('content-type:')));
                }
            }

            if ($statusCode !== null && $statusCode >= 300 && $statusCode < 400 && $location !== null && $location !== '') {
                fclose($fp);
                $nextUrl = $this->resolveRelativeUrl($location, $currentUrl);
                if ($nextUrl === null) {
                    return null;
                }
                $currentUrl = $nextUrl;

                continue;
            }

            if ($statusCode !== null && ($statusCode < 200 || $statusCode >= 300)) {
                fclose($fp);

                return null;
            }

            $this->upstreamContentType = $contentType;

            return $fp;
        }

        Log::warning('StreamProxyController: Exceeded max redirects for '.$this->sanitizeUrl($streamUrl));

        return null;
    }

    /**
     * Resolve .pls / .m3u playlist URLs to their first stream entry.
     */
    protected function resolvePlaylistUrl(string $streamUrl): ?string
    {
        if (! $this->isPlaylistUrl($streamUrl)) {
            return $streamUrl;
        }

        $currentUrl = $streamUrl;
        $body = null;

        for ($hop = 0; $hop <= 5; $hop++) {
            if (! $this->isAllowedUrl($currentUrl)) {
                return null;
            }

            try {
                $response = Http::timeout(4)
                    ->connectTimeout(2)
                    ->withOptions(['allow_redirects' => false])
                    ->get($currentUrl);
            } catch (\Throwable $e) {
                Log::warning('StreamProxyController: playlist fetch failed: '.$e->getMessage());

                return null;
            }

            if ($response->status() >= 300 && $response->status() < 400) {
                $location = trim((string) $response->header('Location'));
                $nextUrl = $location !== '' ? $this->resolveRelativeUrl($location, $currentUrl) : null;
                if ($nextUrl === null) {
                    return null;
                }
                $currentUrl = $nextUrl;

                continue;
            }

            if (! $response->successful()) {
                return null;
            }

            $body = trim($response->body());
            break;
        }

        if ($body === null || $body === '') {
            return null;
        }

        $entry = null;

        if (str_starts_with($body, '[playlist]')) {
            if (preg_match('/^File\d+\s*=\s*(.+)$/mi', $body, $matches)) {
                $entry = trim($matches[1]);
            }
        } else {
            foreach (preg_split('/\R/', $body) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $entry = $line;
                break;
            }
        }

        if ($entry === null || $entry === '') {
            return null;
        }

        return $this->resolveRelativeUrl($entry, $currentUrl);
    }

    private function resolveRelativeUrl(string $target, string $baseUrl): ?string
    {
        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
            return $target;
        }

        $parts = parse_url($baseUrl);
        if ($parts === false || empty($parts['host'])) {
            return null;
        }

        $base = ($parts['scheme'] ?? 'http').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($target, '/')) {
            return $base.$target;
        }

        $basePath = isset($parts['path']) ? preg_replace('/\/[^\/]*$/', '', $parts['path']) : '';

        return $base.$basePath.'/'.$target;
    }

    private function isPlaylistUrl(string $url): bool
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        return str_ends_with($path, '.pls') || str_ends_with($path, '.m3u');
    }

    private function isHlsUrl(string $url): bool
    {
        return str_ends_with(strtolower((string) parse_url($url, PHP_URL_PATH)), '.m3u8');
    }

    /**
     * Log-safe form of a stream URL (no query strings or embedded creds).
     */
    private function sanitizeUrl(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return '(invalid url)';
        }

        return ($parts['scheme'] ?? '').'://'.($parts['host'] ?? '').
            (isset($parts['port']) ? ':'.$parts['port'] : '').($parts['path'] ?? '');
    }

    /**
     * Detect audio MIME type from stream URL or default to audio/mpeg.
     */
    private function detectContentType(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'aac', 'aacp' => 'audio/aac',
            'ogg', 'oga', 'opus' => 'audio/ogg',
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
