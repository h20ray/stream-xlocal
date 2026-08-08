export interface SSEMetadata {
    title: string;
    artist: string;
    artworkUrl: string | null;
    listeners?: number;
    playedAt: number | null;
    duration: number | null;
}

/**
 * How long to wait for the first Centrifugo message before treating the
 * connection as failed. Some AzuraCast servers don't expose the SSE endpoint
 * at all and accept the request without ever responding, so a silent
 * connection must not block the caller's polling fallback forever.
 */
export const SSE_CONNECT_TIMEOUT_MS = 8000;

/**
 * Build the AzuraCast Centrifugo SSE URL with cf_connect subscription.
 */
function buildSSEUrl(apiBaseUrl: string, stationIdentifier: string): string {
    const base = apiBaseUrl.replace(/\/+$/, '');
    const payload = JSON.stringify({
        subs: { [`station:${stationIdentifier}`]: { recover: true } },
    });

    return `${base}/api/live/nowplaying/sse?cf_connect=${encodeURIComponent(payload)}`;
}

/**
 * Connect directly to an AzuraCast SSE stream.
 * Parses the Centrifugo protocol (connect/pub messages) and calls onMetadata
 * with extracted song data + timing on each update.
 *
 * Returns a cleanup function — call it to close the connection.
 */
export function connectRadioSSE(
    apiBaseUrl: string,
    stationIdentifier: string,
    onMetadata: (data: SSEMetadata) => void,
    onError?: () => void,
): () => void {
    const url = buildSSEUrl(apiBaseUrl, stationIdentifier);
    const sse = new EventSource(url);

    let currentTime: number | null = null;
    let receivedFirstMessage = false;
    let closed = false;
    let watchdog: ReturnType<typeof setTimeout> | null = null;

    const fail = (): void => {
        if (closed) {
            return;
        }

        closed = true;

        if (watchdog !== null) {
            clearTimeout(watchdog);
            watchdog = null;
        }

        sse.close();
        onError?.();
    };

    watchdog = setTimeout(() => {
        if (!receivedFirstMessage) {
            fail();
        }
    }, SSE_CONNECT_TIMEOUT_MS);

    sse.onmessage = (event: MessageEvent) => {
        receivedFirstMessage = true;

        try {
            const msg = JSON.parse(event.data);

            // Centrifugo connect — initial data + server time
            if ('connect' in msg) {
                const c = msg.connect;

                if (c.time) {
                    currentTime = Math.floor(c.time / 1000);
                }

                // Process initial publications
                const pubs =
                    c.data ??
                    c.subs?.[`station:${stationIdentifier}`]?.publications ??
                    [];

                for (const pub of pubs) {
                    emitFromPayload(pub.data ?? pub, onMetadata, currentTime);
                }

                return;
            }

            // Centrifugo pub — live update
            if ('pub' in msg) {
                emitFromPayload(
                    msg.pub.data ?? msg.pub,
                    onMetadata,
                    currentTime,
                );

                return;
            }

            // Direct flat metadata (fallback)
            emitFromPayload(msg, onMetadata, currentTime);
        } catch {
            // Malformed message, skip
        }
    };

    sse.onerror = () => {
        fail();
    };

    return () => {
        closed = true;

        if (watchdog !== null) {
            clearTimeout(watchdog);
            watchdog = null;
        }

        sse.close();
    };
}

function emitFromPayload(
    payload: any,
    onMetadata: (data: SSEMetadata) => void,
    serverTime: number | null,
): void {
    const np = payload?.np ?? payload;
    const song = np?.now_playing?.song ?? np?.song ?? {};

    const title = song.title ?? np?.title ?? null;
    const artist = song.artist ?? np?.artist ?? null;
    const artworkUrl = song.art ?? np?.artwork_url ?? null;
    const rawListeners = np?.listeners?.total ?? np?.listeners;
    const hasListeners = rawListeners !== undefined && rawListeners !== null;
    const listenersCount = hasListeners ? Number(rawListeners) : -1;

    // Timing
    const duration = np?.now_playing?.duration ?? np?.duration ?? null;
    const playedAt = np?.now_playing?.played_at ?? np?.played_at ?? null;
    const elapsed = np?.now_playing?.elapsed ?? np?.elapsed ?? null;

    let computedPlayedAt: number | null = playedAt ? Number(playedAt) : null;

    if (computedPlayedAt === null && elapsed !== null) {
        const now = serverTime ?? Math.floor(Date.now() / 1000);

        computedPlayedAt = now - Number(elapsed);
    }

    if (!title && !artist) {
        return;
    }

    try {
        const result: SSEMetadata = {
            title: title ?? '',
            artist: artist ?? '',
            artworkUrl: artworkUrl ?? null,
            playedAt: computedPlayedAt,
            duration: duration ? Number(duration) : null,
        };

        if (hasListeners && !isNaN(listenersCount) && listenersCount >= 0) {
            result.listeners = listenersCount;
        }

        onMetadata(result);
    } catch {
        // Skip if metadata handler throws (e.g. MediaSession unavailable)
    }
}
