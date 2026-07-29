<?php

namespace Modules\Radio\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Radio\Jobs\DiscoverStationJob;
use Modules\Radio\Services\UrlNormalizationService;

class DiscoverStationAction
{
    public function __construct(
        protected UrlNormalizationService $urlNormalizer
    ) {}

    /**
     * Start background station discovery.
     *
     * @return string Token to track discovery status
     */
    public function handle(string $url, ?string $provider = null): string
    {
        $url = $this->urlNormalizer->normalizeStreamUrl($url);
        $token = (string) Str::uuid();

        Cache::put("radio:discovery:{$token}", [
            'status' => 'pending',
            'url' => $url,
            'result' => null,
            'error' => null,
        ], 600); // 10 minutes TTL

        // Dispatch background job on sync connection to execute immediately
        DiscoverStationJob::dispatch($url, $token, $provider)->onConnection('sync');

        return $token;
    }
}
