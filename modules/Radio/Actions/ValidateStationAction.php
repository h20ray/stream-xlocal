<?php

namespace Modules\Radio\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Radio\Jobs\ValidateStationJob;

class ValidateStationAction
{
    /**
     * Start background station validation.
     *
     * @return string Token to track validation status
     */
    public function handle(string $url): string
    {
        $token = (string) Str::uuid();

        Cache::put("radio:validation:{$token}", [
            'status' => 'pending',
            'url' => $url,
            'result' => null,
            'error' => null,
        ], 600); // 10 minutes TTL

        // Dispatch background job
        ValidateStationJob::dispatch($url, $token);

        return $token;
    }
}
