<?php

namespace Modules\Radio\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Radio\Jobs\DiscoverStationJob;

class DiscoverStationAction
{
    /**
     * Start background station discovery.
     *
     * @return string Token to track discovery status
     */
    public function handle(string $url): string
    {
        $token = (string) Str::uuid();

        Cache::put("radio:discovery:{$token}", [
            'status' => 'pending',
            'url' => $url,
            'result' => null,
            'error' => null,
        ], 600); // 10 minutes TTL

        // Dispatch background job
        DiscoverStationJob::dispatch($url, $token);

        return $token;
    }
}
