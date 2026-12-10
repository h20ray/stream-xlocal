import { watch } from 'vue';
import { isAppDebugEnv } from '@/lib/appEnv';
import { proxyArtwork } from '@/lib/artworkProxy';
import { sanitizeTrackMetadata } from '@/lib/metadataSanitizer';
import { lyrics as lyricsRoute } from '@/routes/radio';
import {
    connectRadioLiveMetadata,
    hasDirectRealtimeFeed,
} from '../useRadioLiveMetadata';
import type { SSEMetadata } from '../useRadioSSE';
import { toRelativeUrl } from './types';
import type { PlayerState, PlayerStation } from './types';

const POLL_INTERVAL = 3000;
const REALTIME_RETRY_DELAY = 30000;
const DEBUG_TAG = '[radio-metadata]';

function debugLog(...args: unknown[]): void {
    if (isAppDebugEnv()) {
        console.info(DEBUG_TAG, ...args);
    }
}

let pollTimer: ReturnType<typeof setTimeout> | null = null;
let pollAbortController: AbortController | null = null;
let isPollingActive = false;
let closeRealtime: (() => void) | null = null;
let realtimeRetryTimer: ReturnType<typeof setTimeout> | null = null;
let mediaSessionHandlersRegistered = false;
// Stops the playbackState watcher when tracking is torn down. Without it the
// watcher (and the state it captured) would outlive a station switch.
let stopMediaSessionSync: (() => void) | null = null;
let currentTrackingStationId: number | null = null;
// Last artwork URL that triggered a proxy request per station, so an
// unchanged artwork URL across polls/SSE events never re-fires the proxy
// (which is rate-limited to 10/min/IP server-side).
const lastProxyArtworkByStation = new Map<number, string>();
// Authoritative "tracking is alive" flag, set by startMetadata and cleared by
// stopMetadata. The transport handles (closeRealtime / pollTimer / retryTimer)
// are unreliable for this: a real-time connection can die silently and its
// onError path may null closeRealtime before a retry is scheduled, so
// "everything is null" no longer means "tracking stopped". Using an explicit
// flag lets startMetadata restart a dead connection for the same station.
let isTracking = false;

// Vite hot-reload can replace this module while a real-time connection is
// active. Without cleanup the old WebSocket/SSE/Echo handlers keep pushing
// metadata into the shared player state forever — which looks exactly like
// "the now-playing switched to the previous station". Tear everything down
// when the module is swapped so a reloaded module starts fresh.
if (import.meta.hot) {
    import.meta.hot.dispose(() => {
        if (closeRealtime !== null) {
            try {
                closeRealtime();
            } catch {
                // Ignore real-time close error
            }

            closeRealtime = null;
        }

        if (pollTimer !== null) {
            clearTimeout(pollTimer);
            pollTimer = null;
        }

        if (pollAbortController !== null) {
            pollAbortController.abort();
            pollAbortController = null;
        }

        isPollingActive = false;

        if (realtimeRetryTimer !== null) {
            clearTimeout(realtimeRetryTimer);
            realtimeRetryTimer = null;
        }

        currentTrackingStationId = null;
        isTracking = false;
    });
}

// Tracks which (title/artist) pair the lyrics currently shown were resolved
// for. The metadata endpoint embeds lyrics on every poll; without this the
// lyrics watcher would wipe freshly-embedded lyrics and re-trigger the "no
// lyrics" flash it was meant to prevent.
let lyricsResolvedTrack: string | null = null;

function isLyricsDebug(): boolean {
    return (
        typeof import.meta !== 'undefined' &&
        import.meta.env?.VITE_DEBUG_LYRICS === 'true'
    );
}

export function usePlayerMetadata() {
    function stopPolling(): void {
        isPollingActive = false;

        if (pollTimer !== null) {
            clearTimeout(pollTimer);
            pollTimer = null;
        }

        if (pollAbortController !== null) {
            pollAbortController.abort();
            pollAbortController = null;
        }
    }

    function stopRealtimeRetry(): void {
        if (realtimeRetryTimer !== null) {
            clearTimeout(realtimeRetryTimer);
            realtimeRetryTimer = null;
        }
    }

    function stopMetadata(): void {
        isTracking = false;

        const trackingStationId = currentTrackingStationId;
        currentTrackingStationId = null;
        lyricsResolvedTrack = null;

        // A new session may pass different callbacks; force re-registration so
        // the media-session handlers never keep a stale closure from the first
        // station that was ever played. Unregister the browser action handlers
        // and stop the playbackState watcher so a torn-down session leaks
        // neither listeners nor the captured reactive state.
        if (mediaSessionHandlersRegistered) {
            mediaSessionHandlersRegistered = false;

            if (
                typeof navigator !== 'undefined' &&
                'mediaSession' in navigator
            ) {
                try {
                    navigator.mediaSession.setActionHandler('play', null);
                    navigator.mediaSession.setActionHandler('pause', null);
                } catch {
                    // Ignore — some platforms reject null handlers.
                }
            }
        }

        if (stopMediaSessionSync !== null) {
            stopMediaSessionSync();
            stopMediaSessionSync = null;
        }

        if (closeRealtime !== null) {
            try {
                closeRealtime();
            } catch {
                // Ignore real-time close error
            }

            closeRealtime = null;
        }

        stopPolling();
        stopRealtimeRetry();

        if (trackingStationId !== null) {
            lastProxyArtworkByStation.delete(trackingStationId);
        }
    }

    /**
     * Stop metadata tracking and release the SSE connection. Idempotent —
     * safe to call on a composable that never tracked anything.
     */
    function dispose(): void {
        stopMetadata();
    }

    function updateMediaSession(
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): void {
        if (
            typeof navigator === 'undefined' ||
            !('mediaSession' in navigator)
        ) {
            return;
        }

        const meta = state.metadata;
        const station = state.station;

        if (!station || !meta) {
            return;
        }

        let artworkSrc = meta.artworkUrl || station.logoUrl || '';

        if (
            artworkSrc &&
            !artworkSrc.startsWith('http://') &&
            !artworkSrc.startsWith('https://') &&
            !artworkSrc.startsWith('data:')
        ) {
            const origin =
                typeof window !== 'undefined'
                    ? window.location.origin
                    : 'http://localhost';

            artworkSrc = new URL(artworkSrc, origin).toString();
        }

        // Derive the MIME type from the URL instead of hardcoding JPEG — the
        // artwork source can be a PNG, WebP, or an iTunes/AzuraCast CDN URL with
        // no extension. MediaMetadata artwork type is only a hint; when it is
        // wrong (or missing) browsers still try to sniff the bytes, but a
        // correct type avoids decode failures on some lock-screen renderers.
        let artworkMime = 'image/jpeg';
        const artworkPath = artworkSrc.split('?')[0].toLowerCase();

        if (artworkPath.endsWith('.png')) {
            artworkMime = 'image/png';
        } else if (
            artworkPath.endsWith('.webp') ||
            artworkSrc.startsWith('data:image/webp')
        ) {
            artworkMime = 'image/webp';
        }

        const artworkArtwork: MediaImage[] = artworkSrc
            ? [96, 128, 192, 256, 384, 512].map((size) => ({
                  src: artworkSrc,
                  sizes: `${size}x${size}`,
                  type: artworkMime,
              }))
            : [];

        navigator.mediaSession.metadata = new MediaMetadata({
            title: meta.title || station.name,
            artist: meta.artist || 'Live',
            album: '',
            artwork: artworkArtwork,
        });

        navigator.mediaSession.playbackState = state.isPlaying
            ? 'playing'
            : 'paused';

        // Keep the lock-screen state in sync with playback transitions (pause,
        // resume, recovery, hard failure) — not just metadata updates. The
        // watcher is registered once per tracking session and torn down by
        // stopMetadata().
        if (stopMediaSessionSync === null) {
            stopMediaSessionSync = watch(
                () => state.isPlaying,
                (isPlaying) => {
                    if (
                        typeof navigator !== 'undefined' &&
                        'mediaSession' in navigator
                    ) {
                        navigator.mediaSession.playbackState = isPlaying
                            ? 'playing'
                            : 'paused';
                    }
                },
                { immediate: true },
            );
        }

        if (mediaSessionHandlersRegistered) {
            return;
        }

        mediaSessionHandlersRegistered = true;

        navigator.mediaSession.setActionHandler('play', () => {
            // The OS only surfaces the play button while playbackState is
            // 'paused', so a play action while already playing is a stale
            // signal — and routing it through onPlayRequested would run
            // handleStreamFailure on a healthy stream, draining a retry.
            if (!state.station || state.isPlaying) {
                return;
            }

            // Lock-screen play must actually start audio. The metadata tracker
            // normally supplies onPlayRequested (routed into the guarded
            // failure/recovery path); when it is absent, play the element
            // directly. Only flag loading when an operation actually starts.
            if (onPlayRequested) {
                state.isLoading = true;
                onPlayRequested();
            } else {
                const audio = getAudio();

                if (audio) {
                    state.isLoading = true;
                    audio.play().catch(() => {
                        state.isLoading = false;
                    });
                }
            }
        });

        // Lock-screen pause must stop audio without tearing the session down.
        // The element stays alive so play (or the UI resume) can restart it.
        navigator.mediaSession.setActionHandler('pause', () => {
            const audio = getAudio();

            if (audio && state.isPlaying) {
                audio.pause();
                state.isPlaying = false;
            }
        });
    }

    function updateMediaSessionSafe(
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): void {
        try {
            updateMediaSession(state, getAudio, onPlayRequested);
        } catch {
            // MediaMetadata / setActionHandler can throw on some platforms — non-critical.
        }
    }

    function applyMetadata(
        data: Partial<SSEMetadata>,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): void {
        if (!state.metadata) {
            return;
        }

        const rawTitle = data.title ?? state.metadata.title;
        const rawArtist = data.artist ?? state.metadata.artist;
        const sanitized = sanitizeTrackMetadata(rawTitle, rawArtist);
        const cleanTitle = sanitized.title;
        const cleanArtist = sanitized.artist;

        const hasIdentity =
            data.title !== undefined || data.artist !== undefined;
        const isTrackChanged =
            hasIdentity &&
            (state.metadata.title !== cleanTitle ||
                state.metadata.artist !== cleanArtist);

        if (data.title !== undefined && cleanTitle !== '') {
            state.metadata.title = cleanTitle;
        }

        if (data.artist !== undefined && cleanArtist !== '') {
            state.metadata.artist = cleanArtist;
        }

        if (
            data.listeners !== undefined &&
            data.listeners !== null &&
            data.listeners >= 0
        ) {
            state.metadata.listeners = data.listeners;
        }

        if (data.playedAt) {
            state.metadata.playedAt = data.playedAt;
        } else if (isTrackChanged || !state.metadata.playedAt) {
            state.metadata.playedAt = Math.floor(Date.now() / 1000);
        }

        if (data.duration !== undefined) {
            state.metadata.duration = data.duration;
        }

        if (!('artworkUrl' in data)) {
            // No artwork field in this update, but title/artist may have changed —
            // refresh MediaSession so lock-screen/notification stays in sync.
            updateMediaSessionSafe(state, getAudio, onPlayRequested);

            return;
        }

        const isGenericArt =
            !data.artworkUrl ||
            data.artworkUrl.includes('album_art.') ||
            data.artworkUrl.includes('generic_song');

        if (isGenericArt && state.station?.id) {
            fetchMetadata(state.station.id, state, getAudio, onPlayRequested);

            return;
        }

        const expectedArtist = cleanArtist || state.metadata.artist;
        const expectedTitle = cleanTitle || state.metadata.title;

        if (data.artworkUrl && state.station?.id) {
            proxyArtworkIfChanged(
                state.station.id,
                data.artworkUrl,
                state,
                getAudio,
                onPlayRequested,
                { artist: expectedArtist, title: expectedTitle },
            );
        }
    }

    /**
     * Proxy artwork only when the URL actually changed for this station.
     * Polling + SSE fire every few seconds; re-proxying an unchanged URL
     * exhausts the server's 10/min/IP rate limit and floods the console
     * with 429s. The in-memory cache in artworkProxy.ts already dedupes
     * within a session, but this guard stops the fetch entirely.
     *
     * `expected` (when provided) captures the title/artist at event time so a
     * slow proxy resolution from a previous track cannot overwrite a newer
     * track's artwork if the track changed while the request was in flight.
     *
     * On failure the guard entry is removed so a later poll/event can retry —
     * permanently poisoning it would leave the artwork external forever.
     */
    function proxyArtworkIfChanged(
        stationId: number,
        artworkUrl: string,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
        expected?: { artist: string | null; title: string | null },
    ): void {
        if (lastProxyArtworkByStation.get(stationId) === artworkUrl) {
            return; // unchanged — no re-proxy
        }

        lastProxyArtworkByStation.set(stationId, artworkUrl);

        proxyArtwork(artworkUrl)
            .then((localUrl) => {
                if (
                    state.metadata &&
                    state.station &&
                    stationId === state.station.id &&
                    (!expected ||
                        (state.metadata.artist === expected.artist &&
                            state.metadata.title === expected.title))
                ) {
                    state.metadata.artworkUrl = toRelativeUrl(localUrl);
                    updateMediaSessionSafe(state, getAudio, onPlayRequested);
                }
            })
            .catch(() => {
                // Artwork proxying failure is non-critical, but allow a retry on
                // the next poll/event — do not leave the URL flagged as done.
                if (lastProxyArtworkByStation.get(stationId) === artworkUrl) {
                    lastProxyArtworkByStation.delete(stationId);
                }
            });
    }

    async function fetchMetadata(
        stationId: number,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): Promise<void> {
        if (!state.station || stationId !== state.station.id) {
            return;
        }

        if (pollAbortController !== null) {
            pollAbortController.abort();
        }

        const controller =
            typeof AbortController !== 'undefined'
                ? new AbortController()
                : null;
        pollAbortController = controller;

        try {
            const response = await fetch(`/radio/${stationId}/metadata`, {
                signal: controller?.signal,
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            if (!state.station || stationId !== state.station.id) {
                return;
            }

            const rawTitle = (data.title || data.song || '').trim();
            const rawArtist = (data.artist || '').trim();
            const { title, artist } = sanitizeTrackMetadata(
                rawTitle,
                rawArtist,
            );

            if (title || artist) {
                const isTrackChanged =
                    state.metadata.title !== title ||
                    state.metadata.artist !== artist;

                if (title) {
                    state.metadata.title = title;
                }

                if (artist) {
                    state.metadata.artist = artist;
                }

                if (
                    data.listeners !== undefined &&
                    data.listeners !== null &&
                    data.listeners >= 0
                ) {
                    state.metadata.listeners = data.listeners;
                }

                const serverPlayedAt = data.played_at ?? null;

                if (serverPlayedAt) {
                    state.metadata.playedAt = serverPlayedAt;
                } else if (isTrackChanged || !state.metadata.playedAt) {
                    state.metadata.playedAt = Math.floor(Date.now() / 1000);
                }

                state.metadata.duration = data.duration ?? null;

                // The metadata endpoint already embeds lyrics (from the lyrics
                // DB cache) — prefer it over a second round-trip so the panel
                // never flashes "no lyrics" while watchLyrics fetches.
                if (typeof data.lyrics === 'string' && data.lyrics.length > 0) {
                    state.metadata.lyrics = data.lyrics;
                    state.lyricsLoading = false;
                    lyricsResolvedTrack = `${title}|${artist}`;

                    if (isLyricsDebug()) {
                        console.info('[lyrics] resolved (metadata)', {
                            title,
                            artist,
                            length: data.lyrics.length,
                            synced: /\[\d{1,3}:\d{1,2}(?:[.:]\d{2,3})?\]/.test(
                                data.lyrics,
                            ),
                        });
                    }
                }

                if (data.artwork_url) {
                    proxyArtworkIfChanged(
                        stationId,
                        data.artwork_url,
                        state,
                        getAudio,
                        onPlayRequested,
                        { artist, title },
                    );
                }
            }
        } catch {
            // Silently ignore poll failures
        } finally {
            if (pollAbortController === controller) {
                pollAbortController = null;
            }
        }
    }

    function startPolling(
        stationId: number,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
        intervalMs: number = POLL_INTERVAL,
    ): void {
        stopPolling();
        isPollingActive = true;

        const runCycle = async (): Promise<void> => {
            await fetchMetadata(stationId, state, getAudio, onPlayRequested);

            if (!isPollingActive || currentTrackingStationId !== stationId) {
                return;
            }

            pollTimer = setTimeout(() => {
                pollTimer = null;
                void runCycle();
            }, intervalMs);
        };

        void runCycle();
    }

    function connectRealtime(
        station: PlayerStation,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): void {
        const metadataMethod = station.metadataMethod || 'auto';
        const directFeed = hasDirectRealtimeFeed(
            station.provider ?? null,
            station.apiBaseUrl ?? undefined,
            station.stationIdentifier ?? undefined,
        );

        // Auto with no direct station feed can only rely on the app Echo
        // broadcast, which is fed by the backend harvester and can lag by
        // minutes. Polling is the reliability floor in that case; Echo just
        // adds instant updates when the backend does broadcast.
        const pollAsFloor = metadataMethod === 'auto' && !directFeed;

        if (pollAsFloor) {
            debugLog('auto → no direct feed; Echo + polling floor', {
                stationId: station.id,
                stationName: station.name,
                provider: station.provider ?? null,
                apiBaseUrl: station.apiBaseUrl ?? null,
                stationIdentifier: station.stationIdentifier ?? null,
                pollIntervalMs: POLL_INTERVAL,
            });
            startPolling(station.id, state, getAudio, onPlayRequested);
        } else {
            debugLog(
                directFeed
                    ? 'auto → direct station feed; real-time only'
                    : 'real-time mode; no polling floor',
                {
                    stationId: station.id,
                    stationName: station.name,
                    metadataMethod,
                },
            );
        }

        closeRealtime = connectRadioLiveMetadata(
            station.id,
            station.apiBaseUrl ?? undefined,
            station.stationIdentifier ?? undefined,
            (data: Partial<SSEMetadata>) => {
                // Only apply updates for the station currently being tracked.
                // A stale handler from a previously played station (e.g. an
                // orphaned pre-reload WebSocket) must never overwrite the
                // current station's now-playing.
                if (currentTrackingStationId !== station.id) {
                    return;
                }

                applyMetadata(data, state, getAudio, onPlayRequested);

                // A live event proves the direct feed works — the fallback
                // poller (only started after a failed connection) is no longer
                // needed. The Echo polling floor must keep running: its events
                // are often triggered by the very poll that synced the backend.
                if (!pollAsFloor && isPollingActive) {
                    stopPolling();
                }
            },
            () => {
                // The connection for a station the user has already left can
                // fire `unavailable` asynchronously, AFTER stopMetadata() has
                // torn down all tracking. Without this guard the failure would
                // re-start polling and re-arm the retry timer on a station that
                // is no longer playing — an orphaned poll timer that runs
                // forever.
                if (currentTrackingStationId !== station.id) {
                    return;
                }

                // Real-time connection failed/unavailable. Never let
                // now-playing freeze: fall back to polling and retry the
                // real-time feed in the background.
                closeRealtime = null;

                if (!isPollingActive) {
                    debugLog('real-time failed → polling fallback', {
                        stationId: station.id,
                    });
                    startPolling(station.id, state, getAudio, onPlayRequested);
                }

                scheduleRealtimeRetry(
                    station,
                    state,
                    getAudio,
                    onPlayRequested,
                );
            },
            metadataMethod,
            station.provider ?? undefined,
        );
    }

    function scheduleRealtimeRetry(
        station: PlayerStation,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): void {
        stopRealtimeRetry();

        realtimeRetryTimer = setTimeout(() => {
            realtimeRetryTimer = null;

            if (currentTrackingStationId !== station.id) {
                return;
            }

            connectRealtime(station, state, getAudio, onPlayRequested);
        }, REALTIME_RETRY_DELAY);
    }

    function startMetadata(
        station: PlayerStation,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): void {
        if (isTracking && currentTrackingStationId === station.id) {
            return;
        }

        stopMetadata();
        isTracking = true;
        currentTrackingStationId = station.id;

        // Seed the proxy guard with the currently displayed artwork only if it
        // is genuine artwork (not the station fallback logo), so an external
        // artwork URL is not re-proxied, but incoming real artwork is never blocked.
        if (
            state.metadata.artworkUrl &&
            state.metadata.artworkUrl !== station.logoUrl
        ) {
            lastProxyArtworkByStation.set(
                station.id,
                state.metadata.artworkUrl,
            );
        }

        const metadataMethod = station.metadataMethod || 'auto';

        if (metadataMethod === 'polling') {
            startPolling(station.id, state, getAudio, onPlayRequested);

            return;
        }

        // Real-time modes (auto/websocket/sse) connect the station feed
        // immediately — no continuous polling while the feed is alive.
        connectRealtime(station, state, getAudio, onPlayRequested);
    }

    function watchLyrics(state: PlayerState): void {
        watch(
            () => [state.metadata.title, state.metadata.artist],
            async ([title, artist]) => {
                if (
                    !title ||
                    !artist ||
                    !state.station ||
                    !state.station.lyricsEnabled
                ) {
                    state.metadata.lyrics = null;
                    state.lyricsLoading = false;
                    lyricsResolvedTrack = null;

                    return;
                }

                // Skip the wipe + refetch when the metadata endpoint already
                // embedded lyrics for this exact track on the last poll.
                if (lyricsResolvedTrack === `${title}|${artist}`) {
                    state.lyricsLoading = false;

                    return;
                }

                state.lyricsLoading = true;
                state.metadata.lyrics = null;

                try {
                    const url = lyricsRoute.url(state.station.id, {
                        query: {
                            title: title as string,
                            artist: artist as string,
                        },
                    });
                    const res = await fetch(url);

                    if (res.ok) {
                        const data = await res.json();

                        if (
                            state.metadata.title === title &&
                            state.metadata.artist === artist
                        ) {
                            state.metadata.lyrics = data.lyrics ?? null;

                            // DEBUG: trace where lyrics were resolved from on the backend.
                            if (isLyricsDebug()) {
                                console.info('[lyrics] resolved', {
                                    title,
                                    artist,
                                    source: data.lyrics_source ?? 'unknown',
                                    length: (data.lyrics ?? '').length,
                                    synced: /\[\d{1,3}:\d{1,2}(?:[.:]\d{2,3})?\]/.test(
                                        data.lyrics ?? '',
                                    ),
                                });
                            }
                        }
                    }
                } catch {
                    // Fail silent
                } finally {
                    if (
                        state.metadata.title === title &&
                        state.metadata.artist === artist
                    ) {
                        state.lyricsLoading = false;
                    }
                }
            },
        );
    }

    async function retryLyrics(state: PlayerState): Promise<void> {
        if (
            !state.station ||
            !state.metadata.title ||
            !state.metadata.artist ||
            !state.station.lyricsEnabled
        ) {
            return;
        }

        const title = state.metadata.title;
        const artist = state.metadata.artist;

        state.lyricsLoading = true;
        state.metadata.lyrics = null;

        try {
            const url = lyricsRoute.url(state.station.id, {
                query: { title, artist, force: '1' },
            });
            const res = await fetch(url);

            if (res.ok) {
                const data = await res.json();

                if (
                    state.metadata.title === title &&
                    state.metadata.artist === artist
                ) {
                    state.metadata.lyrics = data.lyrics ?? null;

                    if (isLyricsDebug()) {
                        console.info('[lyrics] resolved (retry)', {
                            title,
                            artist,
                            source: data.lyrics_source ?? 'unknown',
                            length: (data.lyrics ?? '').length,
                            synced: /\[\d{1,3}:\d{1,2}(?:[.:]\d{2,3})?\]/.test(
                                data.lyrics ?? '',
                            ),
                        });
                    }
                }
            }
        } catch {
            // Fail silent
        } finally {
            if (
                state.metadata.title === title &&
                state.metadata.artist === artist
            ) {
                state.lyricsLoading = false;
            }
        }
    }

    return {
        startMetadata,
        stopMetadata,
        updateMediaSession,
        watchLyrics,
        retryLyrics,
        dispose,
    };
}
