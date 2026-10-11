<?php

namespace Modules\Radio\Contracts;

/**
 * Transport contract for bounded header probes of live audio streams.
 *
 * Implementations must never download the stream body and must keep TLS
 * verification enabled (fail closed on certificate errors).
 */
interface StreamHeaderProbe
{
    /**
     * Probe a stream URL and capture the final response's headers without
     * downloading the body.
     *
     * @return array{status: ?int, headers: array<string, string>, is_icy_status: bool}|null
     *                                                                                       The captured response, or null when the transport itself
     *                                                                                       failed (connection error, unsupported scheme, deadline).
     */
    public function probeHeaders(string $url): ?array;
}
