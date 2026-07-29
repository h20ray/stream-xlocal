<?php

namespace Modules\Radio\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Radio\Jobs\ValidateStationJob;
use Modules\Radio\Services\UrlNormalizationService;

class ValidateStationAction
{
    public function __construct(
        protected UrlNormalizationService $urlNormalizer
    ) {}

    /**
     * Start background station validation.
     *
     * @return string Token to track validation status
     */
    public function handle(string $url, ?string $provider = null): string
    {
        $url = $this->urlNormalizer->normalizeStreamUrl($url);
        $token = (string) Str::uuid();

        Cache::put("radio:validation:{$token}", [
            'status' => 'pending',
            'url' => $url,
            'result' => null,
            'error' => null,
        ], 600); // 10 minutes TTL

        // Dispatch background job on sync connection to execute immediately
        ValidateStationJob::dispatch($url, $token, $provider)->onConnection('sync');

        return $token;
    }
}
