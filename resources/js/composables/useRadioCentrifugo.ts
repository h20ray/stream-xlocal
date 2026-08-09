/**
 * Shared parsing for AzuraCast's Centrifugo-powered realtime Now Playing feed.
 *
 * AzuraCast exposes the same unidirectional feed over WebSocket, SSE and
 * long-polling (see https://www.azuracast.com/docs/developers/now-playing-data/).
 * Every transport speaks the Centrifugo protocol, so the connect/pub message
 * handling lives here once and is reused by the transport connectors.
 */

export interface LiveMetadata {
    title: string;
    artist: string;
    artworkUrl: string | null;
    listeners?: number;
    playedAt: number | null;
    duration: number | null;
}

/** Backward-compatible alias for code that predates the WebSocket connector. */
export type SSEMetadata = LiveMetadata;

/**
 * How long to wait for the first Centrifugo message before treating the
 * connection as failed. Some AzuraCast servers don't expose the realtime
 * endpoint at all and accept the request without ever responding, so a silent
 * connection must not block the caller's fallback forever.
 */
export const CENTRIFUGO_CONNECT_TIMEOUT_MS = 8000;

export type CentrifugoTransport = 'sse' | 'websocket';

/**
 * Build the AzuraCast Centrifugo URL for a transport with the cf_connect
 * subscription token.
 */
export function buildCentrifugoUrl(
    apiBaseUrl: string,
    stationIdentifier: string,
    transport: CentrifugoTransport,
): string {
    const base = apiBaseUrl.replace(/\/+$/, '');
    const payload = JSON.stringify({
        subs: { [`station:${stationIdentifier}`]: { recover: true } },
    });

    if (transport === 'sse') {
        return `${base}/api/live/nowplaying/sse?cf_connect=${encodeURIComponent(payload)}`;
    }

    const wsBase = base.replace(/^http:/, 'ws:').replace(/^https:/, 'wss:');

    return `${wsBase}/api/live/nowplaying/websocket?cf_connect=${encodeURIComponent(payload)}`;
}

/**
 * Handle one parsed Centrifugo message. Returns the server time in seconds
 * (updated when a connect message arrives) so the caller can keep feeding it
 * into later pub messages for elapsed-based timestamps.
 */
export function handleCentrifugoMessage(
    msg: any,
    stationIdentifier: string,
    onMetadata: (data: LiveMetadata) => void,
    serverTime: number | null,
): number | null {
    // Centrifugo connect — initial data + server time
    if ('connect' in msg) {
        const c = msg.connect;
        let nextTime = serverTime;

        if (c.time) {
            nextTime = Math.floor(c.time / 1000);
        }

        // Process initial publications. AzuraCast may send `data` as either a
        // publication array or a single object — guard both so a TypeError
        // can't drop the initial pubs (and leave nextTime stale, skewing
        // elapsed-based playedAt timestamps).
        const rawPubs =
            c.data ??
            c.subs?.[`station:${stationIdentifier}`]?.publications ??
            [];
        const pubs = Array.isArray(rawPubs)
            ? rawPubs
            : rawPubs
              ? [rawPubs]
              : [];

        for (const pub of pubs) {
            emitFromPayload(pub.data ?? pub, onMetadata, nextTime);
        }

        return nextTime;
    }

    // Centrifugo pub — live update
    if ('pub' in msg) {
        emitFromPayload(msg.pub.data ?? msg.pub, onMetadata, serverTime);

        return serverTime;
    }

    // Direct flat metadata (fallback)
    emitFromPayload(msg, onMetadata, serverTime);

    return serverTime;
}

export function emitFromPayload(
    payload: any,
    onMetadata: (data: LiveMetadata) => void,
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
        const result: LiveMetadata = {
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
