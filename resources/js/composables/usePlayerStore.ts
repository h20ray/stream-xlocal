import { reactive, watch } from 'vue';
import { translate } from '@/lib/i18n';
import { connectRadioSSE } from './useRadioSSE';
import type { SSEMetadata } from './useRadioSSE';

export interface PlayerStation {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    streamUrl: string;
    logoUrl: string | null;
    coverUrl: string | null;
    primaryColor: string | null;
    secondaryColor: string | null;
    apiBaseUrl: string | null;
    stationIdentifier: string | null;
}

export interface PlayerMetadata {
    title: string;
    artist: string;
    artworkUrl: string | null;
    listeners: number;
    playedAt: number | null;
    duration: number | null;
}

interface PlayerState {
    station: PlayerStation | null;
    metadata: PlayerMetadata;
    isPlaying: boolean;
    isLoading: boolean;
    volume: number;
    isMuted: boolean;
    isExpanded: boolean;
    error: string | null;
}

// Module-level audio element
let audio: HTMLAudioElement | null = null;
// Polling timer
let pollTimer: ReturnType<typeof setInterval> | null = null;
const POLL_INTERVAL = 3000; // 3 seconds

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
    volume: savedVolume ? parseFloat(savedVolume) : 0.8,
    isMuted: savedMuted === 'true',
    isExpanded: false,
    error: null,
});

// Watch state changes to save to localStorage
watch(
    () => state.volume,
    (v) => setStorageItem('radio_volume', v.toString())
);
watch(
    () => state.isMuted,
    (m) => setStorageItem('radio_muted', m.toString())
);

// ── Metadata (SSE → Polling fallback) ──────────────────────────

// SSE connection handle
let closeSSE: (() => void) | null = null;

function applyMetadata(data: SSEMetadata): void {
    state.metadata.title = data.title;
    state.metadata.artist = data.artist;
    state.metadata.artworkUrl = data.artworkUrl;
    state.metadata.listeners = data.listeners;
    state.metadata.playedAt = data.playedAt;
    state.metadata.duration = data.duration;
    state.isLoading = false;
    updateMediaSession();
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

    // Try direct AzuraCast SSE if we have the connection details
    if (station.apiBaseUrl && station.stationIdentifier) {
        closeSSE = connectRadioSSE(
            station.apiBaseUrl,
            station.stationIdentifier,
            (data) => applyMetadata(data),
            () => {
                // SSE failed — fall back to polling
                closeSSE = null;
                startPolling(station.id);
            },
        );

        return;
    }

    // No SSE config — use polling
    startPolling(station.id);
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

    navigator.mediaSession.metadata = new MediaMetadata({
        title: meta.title || station.name,
        artist: meta.artist || 'Live',
        album: '',
        artwork: station.logoUrl
            ? [{ src: station.logoUrl, sizes: '512x512', type: 'image/png' }]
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
            audio.play().then(() => {
                state.isPlaying = true;
                state.isLoading = false;
            }).catch(() => {
                state.isPlaying = false;
                state.isLoading = false;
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

        state.metadata.title = data.song || '';
        state.metadata.artist = data.artist || '';
        state.metadata.artworkUrl = data.artwork_url || null;
        state.metadata.listeners = data.listeners || 0;
        state.metadata.playedAt = data.played_at ?? null;
        state.metadata.duration = data.duration ?? null;
        state.isLoading = false;

        updateMediaSession();
    } catch {
        // Silently ignore poll failures — next interval will retry
    }
}

function startPolling(stationId: number): void {
    stopPolling();
    fetchMetadata(stationId);
    pollTimer = setInterval(() => fetchMetadata(stationId), POLL_INTERVAL);
}

// ── Public API ──────────────────────────────────────────────────

export function usePlayerStore() {
    function play(station: PlayerStation): void {
        stop();

        state.station = station;
        state.isLoading = true;
        state.error = null;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: station.logoUrl, // default artwork to logo first
            listeners: 0,
            playedAt: null,
            duration: null,
        };

        audio = new Audio(station.streamUrl);
        audio.volume = state.isMuted ? 0 : state.volume;

        const onPlaying = (): void => {
            state.isPlaying = true;
            state.isLoading = false;
        };
        const onWaiting = (): void => {
            state.isLoading = true;
        };
        const onError = (): void => {
            state.error = translate('player.error');
            state.isPlaying = false;
            state.isLoading = false;
            stop();
        };

        audio.addEventListener('playing', onPlaying);
        audio.addEventListener('waiting', onWaiting);
        audio.addEventListener('error', onError);

        // Store cleanup references on the audio element
        (audio as any).__playerCleanup = (): void => {
            audio?.removeEventListener('playing', onPlaying);
            audio?.removeEventListener('waiting', onWaiting);
            audio?.removeEventListener('error', onError);
        };

        // Clean up on page unload to prevent listener leaks
        const onBeforeUnload = (): void => {
            (audio as any).__playerCleanup?.();
        };
        window.addEventListener('beforeunload', onBeforeUnload);
        (audio as any).__beforeUnloadCleanup = (): void => {
            window.removeEventListener('beforeunload', onBeforeUnload);
        };

        audio.play().catch((err) => {
            state.error = translate('player.error');
            state.isPlaying = false;
            state.isLoading = false;
            console.error(err);
        });

        startMetadata(station);
    }

    function pause(): void {
        if (audio) {
            audio.pause();
            state.isPlaying = false;
        }
    }

    function resume(): void {
        if (audio) {
            state.isLoading = true;
            audio.play().then(() => {
                state.isPlaying = true;
                state.isLoading = false;
            }).catch(() => {
                state.isPlaying = false;
                state.isLoading = false;
            });
        } else if (state.station) {
            play(state.station);
        }
    }

    function stop(): void {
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
        state.station = null;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
        };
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
    }

    function isStationPlaying(id: number): boolean {
        return state.station?.id === id && state.isPlaying;
    }

    return {
        state,
        play,
        pause,
        resume,
        stop,
        setVolume,
        toggleMute,
        toggleExpanded,
        isStationPlaying,
    };
}
