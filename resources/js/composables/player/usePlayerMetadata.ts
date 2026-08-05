import { watch } from 'vue';
import { proxyArtwork } from '@/lib/artworkProxy';
import { lyrics as lyricsRoute } from '@/routes/radio';
import { connectRadioLiveMetadata } from '../useRadioLiveMetadata';
import type { SSEMetadata } from '../useRadioSSE';
import { toRelativeUrl } from './types';
import type { PlayerState, PlayerStation } from './types';

const POLL_INTERVAL = 3000;

let pollTimer: ReturnType<typeof setInterval> | null = null;
let closeSSE: (() => void) | null = null;
let mediaSessionHandlersRegistered = false;
let currentTrackingStationId: number | null = null;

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
        if (pollTimer !== null) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function stopMetadata(): void {
        currentTrackingStationId = null;
        lyricsResolvedTrack = null;

        if (closeSSE !== null) {
            try {
                closeSSE();
            } catch {
                // Ignore SSE close error
            }

            closeSSE = null;
        }

        stopPolling();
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

        navigator.mediaSession.metadata = new MediaMetadata({
            title: meta.title || station.name,
            artist: meta.artist || 'Live',
            album: '',
            artwork: artworkSrc
                ? [
                      { src: artworkSrc, sizes: '96x96', type: 'image/jpeg' },
                      { src: artworkSrc, sizes: '128x128', type: 'image/jpeg' },
                      { src: artworkSrc, sizes: '192x192', type: 'image/jpeg' },
                      { src: artworkSrc, sizes: '256x256', type: 'image/jpeg' },
                      { src: artworkSrc, sizes: '384x384', type: 'image/jpeg' },
                      { src: artworkSrc, sizes: '512x512', type: 'image/jpeg' },
                  ]
                : [],
        });

        if (mediaSessionHandlersRegistered) {
            return;
        }

        mediaSessionHandlersRegistered = true;

        navigator.mediaSession.setActionHandler('play', () => {
            const audio = getAudio();

            if (audio && state.station && !state.isPlaying) {
                state.isLoading = true;
                audio.play().catch(() => {
                    onPlayRequested?.();
                });
            }
        });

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

        const hasIdentity =
            data.title !== undefined || data.artist !== undefined;
        const isTrackChanged =
            hasIdentity &&
            (state.metadata.title !== (data.title ?? state.metadata.title) ||
                state.metadata.artist !==
                    (data.artist ?? state.metadata.artist));

        if (
            data.title !== undefined &&
            data.title !== null &&
            data.title.trim() !== ''
        ) {
            state.metadata.title = data.title;
        }

        if (
            data.artist !== undefined &&
            data.artist !== null &&
            data.artist.trim() !== ''
        ) {
            state.metadata.artist = data.artist;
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
            data.artworkUrl && data.artworkUrl.includes('album_art.');

        if (isGenericArt && state.station?.id) {
            fetchMetadata(state.station.id, state, getAudio, onPlayRequested);

            return;
        }

        const expectedArtist = data.artist ?? state.metadata.artist;
        const expectedTitle = data.title ?? state.metadata.title;

        if (data.artworkUrl) {
            proxyArtwork(data.artworkUrl)
                .then((localUrl) => {
                    if (
                        state.metadata &&
                        state.metadata.artist === expectedArtist &&
                        state.metadata.title === expectedTitle
                    ) {
                        state.metadata.artworkUrl = toRelativeUrl(localUrl);
                        updateMediaSessionSafe(
                            state,
                            getAudio,
                            onPlayRequested,
                        );
                    }
                })
                .catch(() => {
                    // Artwork proxying failure is non-critical
                });
        }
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

        try {
            const response = await fetch(`/radio/${stationId}/metadata`);

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            if (!state.station || stationId !== state.station.id) {
                return;
            }

            const title = (data.title || data.song || '').trim();
            const artist = (data.artist || '').trim();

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
                    proxyArtwork(data.artwork_url)
                        .then((localUrl) => {
                            if (
                                state.station &&
                                stationId === state.station.id
                            ) {
                                state.metadata.artworkUrl =
                                    toRelativeUrl(localUrl);
                                updateMediaSessionSafe(
                                    state,
                                    getAudio,
                                    onPlayRequested,
                                );
                            }
                        })
                        .catch(() => {
                            // Ignore non-critical artwork failure
                        });
                }
            }
        } catch {
            // Silently ignore poll failures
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
        fetchMetadata(stationId, state, getAudio, onPlayRequested);
        pollTimer = setInterval(
            () => fetchMetadata(stationId, state, getAudio, onPlayRequested),
            intervalMs,
        );
    }

    function startMetadata(
        station: PlayerStation,
        state: PlayerState,
        getAudio: () => HTMLAudioElement | null,
        onPlayRequested?: () => void,
    ): void {
        if (
            currentTrackingStationId === station.id &&
            (closeSSE !== null || pollTimer !== null)
        ) {
            return;
        }

        stopMetadata();
        currentTrackingStationId = station.id;
        fetchMetadata(station.id, state, getAudio, onPlayRequested);

        const metadataMethod = station.metadataMethod || 'auto';

        if (metadataMethod === 'polling') {
            startPolling(station.id, state, getAudio, onPlayRequested);

            return;
        }

        closeSSE = connectRadioLiveMetadata(
            station.id,
            station.apiBaseUrl ?? undefined,
            station.stationIdentifier ?? undefined,
            (data: Partial<SSEMetadata>) =>
                applyMetadata(data, state, getAudio, onPlayRequested),
            () => {
                // Real-time connection (Echo/SSE) failed — fall back to polling.
                closeSSE = null;
                startPolling(station.id, state, getAudio, onPlayRequested);
            },
            metadataMethod,
            station.provider ?? undefined,
        );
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
                query: { title, artist },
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
