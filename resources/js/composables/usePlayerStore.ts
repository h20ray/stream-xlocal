import { reactive, watch } from 'vue';
import { proxyArtwork } from '@/lib/artworkProxy';
import { translate } from '@/lib/i18n';
import { lyrics as lyricsRoute } from '@/routes/radio';
import { connectRadioLiveMetadata } from './useRadioLiveMetadata';
import type { SSEMetadata } from './useRadioSSE';

export function toRelativeUrl(url: string | null): string | null {
    if (!url) {
        return null;
    }

    try {
        if (url.startsWith('http://') || url.startsWith('https://')) {
            const parsed = new URL(url);

            if (parsed.pathname.includes('/storage/')) {
                return parsed.pathname;
            }
        }
    } catch {
        // Fallback
    }

    const storageIndex = url.indexOf('/storage/');

    if (storageIndex !== -1) {
        return url.substring(storageIndex);
    }

    return url;
}

export interface PlayerStation {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    streamUrl: string;
    logoUrl: string | null;
    coverUrl: string | null;
    /** Cached artwork URL from the last metadata sync — used as the initial
     *  artworkUrl so there's no logo→art flash on stations where the backend
     *  already resolved artwork before the user pressed play. */
    cachedArtworkUrl: string | null;
    initialTitle?: string | null;
    initialArtist?: string | null;
    primaryColor: string | null;
    secondaryColor: string | null;
    apiBaseUrl: string | null;
    stationIdentifier: string | null;
    provider?: string | null;
    supportsRequests?: boolean;
    lyricsEnabled?: boolean;
    requestLocationRestrictionEnabled?: boolean;
    latitude?: number | null;
    longitude?: number | null;
    radiusMeters?: number | null;
    isPremium?: boolean;
    isVerified?: boolean;
    lyricsSyncOffset?: number;
}

export interface PlayerMetadata {
    title: string;
    artist: string;
    artworkUrl: string | null;
    listeners: number;
    playedAt: number | null;
    duration: number | null;
    lyrics?: string | null;
}

interface PlayerState {
    station: PlayerStation | null;
    metadata: PlayerMetadata;
    isPlaying: boolean;
    isLoading: boolean;
    lyricsLoading: boolean;
    volume: number;
    isMuted: boolean;
    isExpanded: boolean;
    isFullscreen: boolean;
    activeTab: 'lyrics' | 'requests';
    error: string | null;
}

// Module-level audio element
let audio: HTMLAudioElement | null = null;
// Polling timer
let pollTimer: ReturnType<typeof setInterval> | null = null;
const POLL_INTERVAL = 3000; // 3 seconds

// Reconnection / Retry state for network resiliency (IP changes, drops)
let retryCount = 0;
const MAX_RETRIES = 20;
let retryTimer: ReturnType<typeof setTimeout> | null = null;
let isReconnecting = false;

// BroadcastChannel for cross-tab playback synchronization (only 1 tab plays at a time)
let playerChannel: BroadcastChannel | null = null;
let channelHandlerRegistered = false;

if (typeof window !== 'undefined' && 'BroadcastChannel' in window) {
    playerChannel = new BroadcastChannel('radio_player_channel');
}

// Module-level connection recovery
if (typeof window !== 'undefined') {
    window.addEventListener('online', () => {
        if (state.station && (state.error || isReconnecting)) {
            clearRetry();
            initAudio(state.station);
        }
    });

    window.addEventListener('offline', () => {
        if (state.station && state.isPlaying) {
            state.isLoading = true;
            state.error = translate('player.offline');

            if (audio) {
                try {
                    audio.pause();
                } catch {}
            }
        }
    });
}

// Liveness check for silent stalling (e.g. IP rotations, silent network drops)
let livenessTimer: ReturnType<typeof setInterval> | null = null;
let lastPlayTime = 0;
let stalledCount = 0;

function startLivenessCheck(station: PlayerStation): void {
    stopLivenessCheck();
    lastPlayTime = audio ? audio.currentTime : 0;
    stalledCount = 0;

    livenessTimer = setInterval(() => {
        if (!audio || !state.isPlaying || audio.paused) {
            return;
        }

        const current = audio.currentTime;

        // If the playback time hasn't changed (or changed insignificantly)
        if (Math.abs(current - lastPlayTime) < 0.05) {
            stalledCount++;

            if (stalledCount >= 2) {
                stopLivenessCheck();
                handleStreamFailure(station);
            }
        } else {
            stalledCount = 0;
            lastPlayTime = current;
        }
    }, 3000);
}

function stopLivenessCheck(): void {
    if (livenessTimer) {
        clearInterval(livenessTimer);
        livenessTimer = null;
    }

    stalledCount = 0;
    lastPlayTime = 0;
}

function clearRetry(): void {
    if (retryTimer) {
        clearTimeout(retryTimer);
        retryTimer = null;
    }

    retryCount = 0;
    isReconnecting = false;
    stopLivenessCheck();
}

function initAudio(station: PlayerStation): void {
    if (audio) {
        try {
            (audio as any).__beforeUnloadCleanup?.();
            (audio as any).__playerCleanup?.();
            audio.pause();
        } catch {
            // Ignore
        }
    } else {
        audio = new Audio();
    }

    let streamUrl = station.streamUrl;

    try {
        const url = new URL(streamUrl, window.location.origin);
        url.searchParams.set('_t', Date.now().toString());
        streamUrl = url.toString();
    } catch {
        // Fallback
    }

    audio.src = streamUrl;
    audio.load();
    audio.volume = state.isMuted ? 0 : state.volume;

    let loadTimeout: ReturnType<typeof setTimeout> | null = null;
    const startLoadTimeout = (): void => {
        clearLoadTimeout();
        loadTimeout = setTimeout(() => {
            if (state.isLoading || !state.isPlaying) {
                handleStreamFailure(station);
            }
        }, 10000);
    };
    const clearLoadTimeout = (): void => {
        if (loadTimeout) {
            clearTimeout(loadTimeout);
            loadTimeout = null;
        }
    };

    const onPlaying = (): void => {
        clearLoadTimeout();
        state.isPlaying = true;
        state.isLoading = false;
        state.error = null;
        retryCount = 0;
        isReconnecting = false;
        startLivenessCheck(station);
    };
    const onWaiting = (): void => {
        state.isLoading = true;
    };
    const onError = (): void => {
        clearLoadTimeout();
        handleStreamFailure(station);
    };
    const onStalled = (): void => {
        if (state.isPlaying && !state.isLoading) {
            clearLoadTimeout();
            handleStreamFailure(station);
        }
    };

    audio.addEventListener('playing', onPlaying);
    audio.addEventListener('waiting', onWaiting);
    audio.addEventListener('error', onError);
    audio.addEventListener('stalled', onStalled);

    (audio as any).__playerCleanup = (): void => {
        audio?.removeEventListener('playing', onPlaying);
        audio?.removeEventListener('waiting', onWaiting);
        audio?.removeEventListener('error', onError);
        audio?.removeEventListener('stalled', onStalled);
        clearLoadTimeout();
    };

    const onBeforeUnload = (): void => {
        (audio as any).__playerCleanup?.();
    };
    window.addEventListener('beforeunload', onBeforeUnload);
    (audio as any).__beforeUnloadCleanup = (): void => {
        window.removeEventListener('beforeunload', onBeforeUnload);
    };

    startLoadTimeout();
    audio.play().catch(() => {
        clearLoadTimeout();
        handleStreamFailure(station);
    });
}

function handleStreamFailure(station: PlayerStation): void {
    if (!state.station || isReconnecting) {
        return;
    }

    stopLivenessCheck();

    if (retryCount >= MAX_RETRIES) {
        state.error = translate('player.error');
        state.isPlaying = false;
        state.isLoading = false;

        if (audio) {
            try {
                (audio as any).__beforeUnloadCleanup?.();
                (audio as any).__playerCleanup?.();
                audio.pause();
                audio.src = '';
                audio.load();
            } catch {}

            audio = null;
        }

        clearRetry();

        return;
    }

    isReconnecting = true;
    state.isLoading = true;
    state.isPlaying = true;
    state.error = translate('player.reconnecting');
    retryCount++;

    const delay = Math.min(Math.pow(2, retryCount - 1) * 1000, 30000);

    if (retryTimer) {
        clearTimeout(retryTimer);
    }

    retryTimer = setTimeout(() => {
        if (state.station && isReconnecting) {
            isReconnecting = false;
            initAudio(station);
        }
    }, delay);
}

// SSR-safe localStorage access
function getStorageItem(key: string): string | null {
    if (typeof localStorage === 'undefined') {
        return null;
    }

    return localStorage.getItem(key);
}

function setStorageItem(key: string, value: string): void {
    if (typeof localStorage === 'undefined') {
        return;
    }

    localStorage.setItem(key, value);
}

// Initialize state from LocalStorage if exists
const savedVolume = getStorageItem('radio_volume');
const savedMuted = getStorageItem('radio_muted');

export const state = reactive<PlayerState>({
    station: null,
    metadata: {
        title: '',
        artist: '',
        artworkUrl: null,
        listeners: 0,
        playedAt: null,
        duration: null,
    },
    isPlaying: false,
    isLoading: false,
    lyricsLoading: false,
    volume: savedVolume ? parseFloat(savedVolume) : 0.8,
    isMuted: savedMuted === 'true',
    isExpanded: false,
    isFullscreen: false,
    activeTab: 'lyrics',
    error: null,
});

// Watch state changes to save to localStorage
watch(
    () => state.volume,
    (v) => setStorageItem('radio_volume', v.toString()),
);
watch(
    () => state.isMuted,
    (m) => setStorageItem('radio_muted', m.toString()),
);

// Watch song changes and dynamically load lyrics if enabled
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

            return;
        }

        state.lyricsLoading = true;
        state.metadata.lyrics = null;

        try {
            const url = lyricsRoute.url(state.station.id, {
                query: { title: title as string, artist: artist as string },
            });
            const res = await fetch(url);

            if (res.ok) {
                const data = await res.json();

                // Guard: discard stale response if song changed while fetching
                if (
                    state.metadata.title === title &&
                    state.metadata.artist === artist
                ) {
                    state.metadata.lyrics = data.lyrics ?? null;
                }
            }
        } catch {
            // fail-silent — lyrics are non-critical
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

// ── Metadata (SSE → Polling fallback) ──────────────────────────

// SSE connection handle
let closeSSE: (() => void) | null = null;

function applyMetadata(data: Partial<SSEMetadata>): void {
    // Only consider a track change when this update actually carries identity fields.
    // A listeners-only update (e.g. .ListenersUpdated) must not reset title/artist.
    const hasIdentity = data.title !== undefined || data.artist !== undefined;
    const isTrackChanged = hasIdentity && (
        state.metadata.title !== (data.title ?? state.metadata.title) ||
        state.metadata.artist !== (data.artist ?? state.metadata.artist)
    );

    if (data.title !== undefined) { state.metadata.title = data.title; }
    if (data.artist !== undefined) { state.metadata.artist = data.artist; }
    if (data.listeners !== undefined) { state.metadata.listeners = data.listeners; }

    // Provide a local playedAt fallback if the provider did not supply one
    if (data.playedAt) {
        state.metadata.playedAt = data.playedAt;
    } else if (isTrackChanged || !state.metadata.playedAt) {
        state.metadata.playedAt = Math.floor(Date.now() / 1000);
    }

    // Only overwrite duration when the incoming data actually includes it.
    // Echo .TrackChanged events don't carry duration, so we must not clobber
    // the value that the initial fetchMetadata / SSE already set.
    if (data.duration !== undefined) {
        state.metadata.duration = data.duration;
    }

    // Skip artwork when this update doesn't carry an artworkUrl at all
    // (e.g. listeners-only updates). artworkUrl: null is valid and means
    // the provider explicitly cleared artwork — that should still be applied.
    if (!('artworkUrl' in data)) {
        return;
    }

    // Snapshot the identity at the time of this call so the async guard
    // uses the values we intend, not whatever state might be at resolve-time.
    const expectedArtist = data.artist ?? state.metadata.artist;
    const expectedTitle = data.title ?? state.metadata.title;

    proxyArtwork(data.artworkUrl).then((localUrl) => {
        if (
            state.metadata.artist === expectedArtist &&
            state.metadata.title === expectedTitle
        ) {
            state.metadata.artworkUrl = toRelativeUrl(localUrl);
            updateMediaSession();
        }
    }).catch(() => {
        // Artwork proxying is non-critical — silently ignore failures
    });
}

function stopMetadata(): void {
    if (closeSSE) {
        closeSSE();
        closeSSE = null;
    }

    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}


function startMetadata(station: PlayerStation): void {
    stopMetadata();

    // Immediately fetch now-playing metadata so title & artist populate without waiting for WebSocket events
    fetchMetadata(station.id);

    closeSSE = connectRadioLiveMetadata(
        station.id,
        station.provider === 'azuracast' ? (station.apiBaseUrl ?? undefined) : undefined,
        station.provider === 'azuracast' ? (station.stationIdentifier ?? undefined) : undefined,
        (data: Partial<SSEMetadata>) => applyMetadata(data),
        () => {
            closeSSE = null;
            startPolling(station.id);
        },
    );
}

let mediaSessionHandlersRegistered = false;

function updateMediaSession(): void {
    if (typeof navigator === 'undefined' || !('mediaSession' in navigator)) {
        return;
    }

    const meta = state.metadata;
    const station = state.station;

    if (!station) {
        return;
    }

    // Prefer resolved track artwork; fall back to the station logo.
    let artworkSrc = meta.artworkUrl || station.logoUrl || '';

    if (artworkSrc && !artworkSrc.startsWith('http://') && !artworkSrc.startsWith('https://') && !artworkSrc.startsWith('data:')) {
        artworkSrc = new URL(artworkSrc, window.location.origin).toString();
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

    // Only register action handlers once
    if (mediaSessionHandlersRegistered) {
        return;
    }

    mediaSessionHandlersRegistered = true;

    navigator.mediaSession.setActionHandler('play', () => {
        if (audio && state.station && !state.isPlaying) {
            state.isLoading = true;
            audio
                .play()
                .catch(() => {
                    if (state.station) {
                        handleStreamFailure(state.station);
                    }
                });
        }
    });

    navigator.mediaSession.setActionHandler('pause', () => {
        if (audio && state.isPlaying) {
            audio.pause();
            state.isPlaying = false;
        }
    });
}

function stopPolling(): void {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

async function fetchMetadata(stationId: number): Promise<void> {
    // Guard against stale responses when station changed mid-flight
    if (stationId !== state.station?.id) {
        return;
    }

    try {
        const response = await fetch(`/radio/${stationId}/metadata`);

        if (!response.ok) {
            return;
        }

        const data = await response.json();

        // Re-check guard after await — station may have changed during fetch
        if (stationId !== state.station?.id) {
            return;
        }

        const isTrackChanged =
            state.metadata.title !== (data.song || '') ||
            state.metadata.artist !== (data.artist || '');

        state.metadata.title = data.song || '';
        state.metadata.artist = data.artist || '';
        state.metadata.listeners = data.listeners || 0;

        // Provide a local playedAt fallback if the provider did not supply one
        const serverPlayedAt = data.played_at ?? null;

        if (serverPlayedAt) {
            state.metadata.playedAt = serverPlayedAt;
        } else if (isTrackChanged || !state.metadata.playedAt) {
            state.metadata.playedAt = Math.floor(Date.now() / 1000);
        }

        state.metadata.duration = data.duration ?? null;

        // Same proxy treatment for polling responses.
        proxyArtwork(data.artwork_url || null).then((localUrl) => {
            if (stationId === state.station?.id) {
                state.metadata.artworkUrl = toRelativeUrl(localUrl);
                updateMediaSession();
            }
        }).catch(() => {
            // Artwork proxying is non-critical — silently ignore failures
        });
    } catch {
        // Silently ignore poll failures — next interval will retry
    }
}

function startPolling(stationId: number): void {
    stopPolling();
    fetchMetadata(stationId);
    pollTimer = setInterval(() => fetchMetadata(stationId), POLL_INTERVAL);
}

// ── Helpers ──────────────────────────────────────────────────────

/**
 * Normalizes raw PlayerStation input into a consistent shape.
 * Deduplicates the identical transformation required by play() and load().
 */
function normalizeStation(station: PlayerStation): PlayerStation {
    return {
        ...station,
        logoUrl: toRelativeUrl(station.logoUrl),
        coverUrl: toRelativeUrl(station.coverUrl),
        cachedArtworkUrl: toRelativeUrl(station.cachedArtworkUrl),
        supportsRequests: station.supportsRequests ?? false,
        lyricsEnabled: station.lyricsEnabled ?? false,
        requestLocationRestrictionEnabled:
            station.requestLocationRestrictionEnabled ?? false,
        latitude: station.latitude ?? null,
        longitude: station.longitude ?? null,
        radiusMeters: station.radiusMeters ?? null,
    };
}

// ── Public API ──────────────────────────────────────────────────

export function usePlayerStore() {
    // Wire the cross-tab broadcast handler exactly once.
    // Previously this was set on every call, so whichever component mounted last
    // would silently overwrite all previous listeners (race condition).
    if (playerChannel && !channelHandlerRegistered) {
        channelHandlerRegistered = true;
        playerChannel.onmessage = (event) => {
            if (event.data?.action === 'stop_playback') {
                if (state.isPlaying) {
                    pause();
                }
            }
        };
    }

    function play(station: PlayerStation): void {
        if (playerChannel) {
            playerChannel.postMessage({ action: 'stop_playback' });
        }

        const isSameStation = state.station?.id === station.id;
        const oldMetadata = { ...state.metadata };

        stop();

        const normalized = normalizeStation(station);

        state.station = normalized;
        state.isLoading = true;
        state.error = null;
        const initTitle = station.initialTitle ?? '';
        const initArtist = station.initialArtist ?? '';

        state.metadata =
            isSameStation && oldMetadata.title
                ? oldMetadata
                : {
                      title: initTitle,
                      artist: initArtist,
                      artworkUrl:
                          normalized.cachedArtworkUrl ??
                          normalized.logoUrl,
                      listeners: 0,
                      playedAt: null,
                      duration: null,
                      lyrics: null,
                  };

        initAudio(normalized);
        startMetadata(normalized);
    }

    function load(station: PlayerStation): void {
        if (state.station?.id === station.id) {
            return;
        }

        const normalized = normalizeStation(station);

        state.station = normalized;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
        const initTitle = station.initialTitle ?? '';
        const initArtist = station.initialArtist ?? '';

        state.metadata = {
            title: initTitle,
            artist: initArtist,
            artworkUrl: normalized.cachedArtworkUrl ?? normalized.logoUrl,
            listeners: 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        };

        startMetadata(normalized);
    }

    function pause(): void {
        clearRetry();

        if (audio) {
            (audio as any).__beforeUnloadCleanup?.();
            (audio as any).__playerCleanup?.();
            audio.pause();
            audio.src = '';
            audio.load();
            audio = null;
        }

        stopMetadata();
        state.isPlaying = false;
    }

    function resume(): void {
        clearRetry();

        if (playerChannel) {
            playerChannel.postMessage({ action: 'stop_playback' });
        }

        if (audio) {
            state.isLoading = true;
            audio
                .play()
                .then(() => {
                    if (state.station) {
                        startMetadata(state.station);
                    }
                })
                .catch(() => {
                    if (state.station) {
                        handleStreamFailure(state.station);
                    }
                });
        } else if (state.station) {
            play(state.station);
        }
    }

    function stop(): void {
        clearRetry();

        if (audio) {
            (audio as any).__beforeUnloadCleanup?.();
            (audio as any).__playerCleanup?.();
            audio.pause();
            audio.src = '';
            audio.load();
            audio = null;
        }

        stopMetadata();
        state.isPlaying = false;
        state.isLoading = false;
        state.lyricsLoading = false;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        };
        state.station = null;
        state.isFullscreen = false;
    }

    function setVolume(v: number): void {
        state.volume = Math.max(0, Math.min(1, v));

        if (audio) {
            audio.volume = state.isMuted ? 0 : state.volume;
        }
    }

    function toggleMute(): void {
        state.isMuted = !state.isMuted;

        if (audio) {
            audio.volume = state.isMuted ? 0 : state.volume;
        }
    }

    function toggleExpanded(): void {
        state.isExpanded = !state.isExpanded;

        if (!state.isExpanded) {
            state.isFullscreen = false;
        }
    }

    function toggleFullscreen(): void {
        state.isFullscreen = !state.isFullscreen;
    }

    function isStationPlaying(id: number | string): boolean {
        return Boolean(state.station) && String(state.station?.id) === String(id) && state.isPlaying;
    }

    function isStationLoading(id: number | string): boolean {
        return Boolean(state.station) && String(state.station?.id) === String(id) && state.isLoading;
    }

    async function retryLyrics(): Promise<void> {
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
                }
            }
        } catch {
            // fail-silent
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
        state,
        play,
        pause,
        resume,
        stop,
        load,
        setVolume,
        toggleMute,
        toggleExpanded,
        toggleFullscreen,
        isStationPlaying,
        isStationLoading,
        retryLyrics,
    };
}
