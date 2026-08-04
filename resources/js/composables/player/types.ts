import { reactive, watch } from 'vue';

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
    metadataMethod?: 'auto' | 'websocket' | 'sse' | 'polling' | null;
    listeners?: number;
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

export interface PlayerState {
    station: PlayerStation | null;
    metadata: PlayerMetadata;
    isPlaying: boolean;
    isLoading: boolean;
    lyricsLoading: boolean;
    volume: number;
    isMuted: boolean;
    /** Whether the radio stream is ducked while external audio (e.g. a track preview) plays. */
    isDucked: boolean;
    isExpanded: boolean;
    isFullscreen: boolean;
    activeTab: 'lyrics' | 'requests';
    error: string | null;
}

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
    isDucked: false,
    isExpanded: false,
    isFullscreen: false,
    activeTab: 'lyrics',
    error: null,
});

watch(
    () => state.volume,
    (v) => setStorageItem('radio_volume', v.toString()),
);
watch(
    () => state.isMuted,
    (m) => setStorageItem('radio_muted', m.toString()),
);
