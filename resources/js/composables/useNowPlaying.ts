import { computed, onUnmounted, reactive, ref, watch } from 'vue';
import type { Ref } from 'vue';

export type NowPlayingState =
    'loading' | 'live' | 'stale' | 'offline' | 'empty';

export interface NowPlayingData {
    title: string;
    artist: string;
    artworkUrl: string | null;
    listeners: number;
    playedAt: number | null;
    duration: number | null;
    state: NowPlayingState;
}

interface CacheEntry {
    data: NowPlayingData;
    refs: number;
    timer: ReturnType<typeof setInterval> | null;
}

const cache = new Map<number, CacheEntry>();
const POLL_INTERVAL = 5000;

interface MetadataResponse {
    song?: string | null;
    artist?: string | null;
    artwork_url?: string | null;
    listeners?: number;
    played_at?: number | null;
    duration?: number | null;
    health?: string;
    is_stale?: boolean;
}

function resolveState(response: MetadataResponse | null): NowPlayingState {
    if (!response) {
        return 'empty';
    }

    const health = response.health ?? 'healthy';
    const hasTitle = !!(response.song && response.song !== 'Offline');

    if (health === 'offline') {
        return 'offline';
    }

    if (!hasTitle) {
        return 'empty';
    }

    if (response.is_stale) {
        return 'stale';
    }

    return 'live';
}

function mapResponse(
    response: MetadataResponse | null,
): Partial<NowPlayingData> {
    if (!response) {
        return { state: 'empty' };
    }

    return {
        title: response.song || '',
        artist: response.artist || '',
        artworkUrl: response.artwork_url || null,
        listeners: response.listeners || 0,
        playedAt: response.played_at ?? null,
        duration: response.duration ?? null,
        state: resolveState(response),
    };
}

function fetchNowPlaying(stationId: number): Promise<MetadataResponse | null> {
    return fetch(`/radio/${stationId}/metadata`)
        .then((r) => (r.ok ? r.json() : null))
        .catch(() => null);
}

function createData(): NowPlayingData {
    return reactive({
        title: '',
        artist: '',
        artworkUrl: null,
        listeners: 0,
        playedAt: null,
        duration: null,
        state: 'loading' as NowPlayingState,
    });
}

function getEntry(stationId: number): CacheEntry {
    let entry = cache.get(stationId);

    if (!entry) {
        entry = { data: createData(), refs: 0, timer: null };
        cache.set(stationId, entry);
    }

    return entry;
}

function startPolling(stationId: number): void {
    const entry = getEntry(stationId);

    if (entry.timer) {
        return;
    }

    const poll = (): void => {
        fetchNowPlaying(stationId)
            .then((response) => {
                if (!cache.has(stationId)) {
                    return;
                }

                if (response) {
                    Object.assign(entry.data, mapResponse(response));
                }
            })
            .catch(() => {
                // Silently ignore poll failures to preserve last known state
            });
    };

    poll();
    entry.timer = setInterval(poll, POLL_INTERVAL);
}

function stopPolling(stationId: number): void {
    const entry = cache.get(stationId);

    if (!entry?.timer) {
        return;
    }

    clearInterval(entry.timer);
    entry.timer = null;
}

/**
 * Fetch live now-playing metadata for a station. Multiple callers
 * with the same stationId share one cache entry and one poll interval.
 * Cleans up automatically when the last subscriber unmounts.
 *
 * State transitions: loading → live | stale | offline | empty
 */
export function useNowPlaying(
    stationId: Ref<number | null> | (() => number | null),
) {
    const id = computed(() =>
        typeof stationId === 'function' ? stationId() : stationId.value,
    );

    const currentId = ref<number | null>(null);

    function subscribe(newId: number | null): void {
        if (currentId.value !== null) {
            const prev = cache.get(currentId.value);

            if (prev) {
                prev.refs--;

                if (prev.refs <= 0) {
                    stopPolling(currentId.value);
                    cache.delete(currentId.value);
                }
            }
        }

        if (newId !== null) {
            const entry = getEntry(newId);

            entry.refs++;
            startPolling(newId);
        }

        currentId.value = newId;
    }

    watch(id, subscribe, { immediate: true });

    onUnmounted(() => {
        subscribe(null);
    });

    const data = computed<NowPlayingData>(() => {
        if (currentId.value === null) {
            return createData();
        }

        return getEntry(currentId.value).data;
    });

    return { data };
}
