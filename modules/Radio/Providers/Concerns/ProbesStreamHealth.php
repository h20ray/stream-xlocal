<?php

namespace Modules\Radio\Providers\Concerns;

use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\Services\Stream\StreamHealthCheck;

/**
 * Shared stream-health check for providers whose only health surface is the
 * audio stream itself. Delegates to StreamHealthCheck so every provider gets
 * the same bounded, content-type-validated semantics (and tests only need to
 * fake one HTTP shape).
 */
trait ProbesStreamHealth
{
    protected function healthFromStreamCheck(string $streamUrl, string $label): HealthInfo
    {
        /** @var array{up: bool, status: ?int, content_type: ?string, message: ?string} $check */
        $check = app(StreamHealthCheck::class)->check($streamUrl);

        $up = $check['up'];

        $message = $up
            ? "{$label} stream is healthy."
            : "{$label} stream unreachable".($check['message'] !== null ? ': '.$check['message'] : '.');

        return new HealthInfo(
            status: $up ? 'healthy' : 'offline',
            message: $message,
            score: $up ? 100 : 0,
            isStreamUp: $up,
            // For header-only providers the stream response is the only API
            // surface checked; report it honestly instead of hardcoding true.
            isApiUp: $up,
            responseCode: $check['status'],
        );
    }
}
