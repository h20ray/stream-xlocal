import { reactive, watch } from 'vue';

export interface PlayerStation {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    streamUrl: string;
    logoUrl: string | null;
    coverUrl: string | null;
}

export interface PlayerMetadata {
    title: string;
    artist: string;
    artworkUrl: string | null;
    listeners: number;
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
// Module-level EventSource
let sse: EventSource | null = null;

// Initialize state from LocalStorage if exists
const savedVolume = localStorage.getItem('radio_volume');
const savedMuted = localStorage.getItem('radio_muted');

const state = reactive<PlayerState>({
    station: null,
    metadata: {
        title: '',
        artist: '',
        artworkUrl: null,
        listeners: 0,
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
    (v) => localStorage.setItem('radio_volume', v.toString())
);
watch(
    () => state.isMuted,
    (m) => localStorage.setItem('radio_muted', m.toString())
);

function cleanupSse() {
    if (sse) {
        sse.close();
        sse = null;
    }
}

function connectSse(stationId: number) {
    cleanupSse();
    
    // Connect to the public SSE stream
    sse = new EventSource(`/radio/${stationId}/stream`);
    
    sse.onmessage = (event) => {
        try {
            const data = JSON.parse(event.data);
            state.metadata.title = data.song || '';
            state.metadata.artist = data.artist || '';
            state.metadata.artworkUrl = data.artwork_url || null;
            state.metadata.listeners = data.listeners || 0;
            state.isLoading = false;
        } catch (err) {
            console.error('Failed to parse SSE metadata', err);
        }
    };

    sse.onerror = (err) => {
        console.error('SSE metadata connection error', err);
    };
}

export function usePlayerStore() {
    function play(station: PlayerStation) {
        stop();
        
        state.station = station;
        state.isLoading = true;
        state.error = null;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: station.logoUrl, // default artwork to logo first
            listeners: 0,
        };

        audio = new Audio(station.streamUrl);
        audio.volume = state.isMuted ? 0 : state.volume;

        audio.addEventListener('playing', () => {
            state.isPlaying = true;
            state.isLoading = false;
        });

        audio.addEventListener('waiting', () => {
            state.isLoading = true;
        });

        audio.addEventListener('error', () => {
            state.error = 'Playback error occurred';
            state.isPlaying = false;
            state.isLoading = false;
            stop();
        });

        audio.play().catch((err) => {
            state.error = 'Failed to start playback';
            state.isPlaying = false;
            state.isLoading = false;
            console.error(err);
        });

        connectSse(station.id);
    }

    function pause() {
        if (audio) {
            audio.pause();
            state.isPlaying = false;
        }
    }

    function resume() {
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

    function stop() {
        if (audio) {
            audio.pause();
            audio.src = '';
            audio.load();
            audio = null;
        }

        cleanupSse();
        state.isPlaying = false;
        state.isLoading = false;
        state.station = null;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
        };
    }

    function setVolume(v: number) {
        state.volume = Math.max(0, Math.min(1, v));

        if (audio) {
            audio.volume = state.isMuted ? 0 : state.volume;
        }
    }

    function toggleMute() {
        state.isMuted = !state.isMuted;

        if (audio) {
            audio.volume = state.isMuted ? 0 : state.volume;
        }
    }

    function toggleExpanded() {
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
