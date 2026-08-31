import { beforeEach, describe, expect, it, vi } from 'vitest';
import { state } from './types';
import type { PlayerState, PlayerStation } from './types';
import { usePlayerMetadata } from './usePlayerMetadata';

const REALTIME_RETRY_DELAY = 30000;

// Avoid pulling in the Echo/SSE/WebSocket network layer by mocking the live
// metadata connector.
const connectRadioSSE = vi.fn();
const disconnect = vi.fn();

const {
    liveMetadataHandler,
    liveMetadataErrorHandler,
    connectCount,
    handlers,
    proxyArtworkMock,
} = vi.hoisted(() => ({
    liveMetadataHandler: {
        current: null as ((data: unknown) => void) | null,
    },
    liveMetadataErrorHandler: { current: null as (() => void) | null },
    connectCount: { current: 0 },
    handlers: { current: [] as Array<((data: unknown) => void) | null> },
    proxyArtworkMock: {
        // Proxy artwork to a local URL by default so the assert on call count
        // is the interesting signal, not the resolved value.
        fn: vi.fn(async (url: string) => `/storage/artwork/${url}.jpg`),
    },
}));

// Isolate the artwork proxy: count invocations without hitting fetch. The
// proxyArtworkIfChanged guard must collapse repeated identical artwork URLs
// into a single proxy call.
vi.mock('@/lib/artworkProxy', () => ({
    proxyArtwork: (url: string) => proxyArtworkMock.fn(url),
    clearArtworkProxyCache: () => {},
}));

vi.mock('../useRadioSSE', () => ({
    connectRadioSSE: (...args: unknown[]) => {
        connectRadioSSE(...args);

        return disconnect;
    },
}));

vi.mock('../useRadioLiveMetadata', () => ({
    hasDirectRealtimeFeed: (...args: unknown[]) => Boolean(args[1] && args[2]),
    connectRadioLiveMetadata: (
        _stationId: number,
        _apiBaseUrl?: string,
        _stationIdentifier?: string,
        onMetadata?: (data: unknown) => void,
        onError?: () => void,
        metadataMethod: 'auto' | 'websocket' | 'sse' | 'polling' = 'auto',
    ) => {
        connectCount.current += 1;
        liveMetadataHandler.current = onMetadata ?? null;
        liveMetadataErrorHandler.current = onError ?? null;
        handlers.current.push(onMetadata ?? null);

        // 'sse' path exercises the real teardown plumbing (connect + disconnect).
        if (metadataMethod === 'sse') {
            return () => {
                disconnect();
            };
        }

        // 'auto' defaults to Echo; that path is covered by playback/liveness tests.
        return () => undefined;
    },
}));

function station(): PlayerStation {
    return {
        id: 1,
        name: 'Test FM',
        streamUrl: 'https://example.test/stream.mp3',
        apiBaseUrl: 'https://example.test',
        stationIdentifier: 'test-station',
        provider: 'azuracast',
        metadataMethod: 'sse',
        logoUrl: null,
        coverUrl: null,
        cachedArtworkUrl: null,
        initialTitle: 'Song',
        initialArtist: 'Artist',
        supportsRequests: false,
        lyricsEnabled: false,
    } as PlayerStation;
}

function stubMetadataFetch(calls: { count: number }) {
    vi.stubGlobal(
        'fetch',
        vi.fn(async () => {
            calls.count += 1;

            return {
                ok: true,
                json: async () => ({
                    title: `Track ${calls.count}`,
                    artist: 'Artist',
                    played_at: 1,
                    duration: 200,
                }),
            };
        }),
    );
}

describe('usePlayerMetadata dispose', () => {
    let metadata: ReturnType<typeof usePlayerMetadata>;

    beforeEach(() => {
        vi.clearAllMocks();
        metadata = usePlayerMetadata();
    });

    it('disconnects the real-time stream on dispose', () => {
        const st = state as PlayerState;

        metadata.startMetadata(station(), st, () => null);

        // The sse path should have opened a connection (disconnect mocked).
        expect(disconnect).not.toHaveBeenCalled();

        metadata.dispose();

        expect(disconnect).toHaveBeenCalledTimes(1);
    });

    it('is safe to call dispose() when nothing is tracking', () => {
        expect(() => metadata.dispose()).not.toThrow();
    });

    it('does not double-disconnect when disposed twice', () => {
        const st = state as PlayerState;

        metadata.startMetadata(station(), st, () => null);
        metadata.dispose();
        metadata.dispose();

        expect(disconnect).toHaveBeenCalledTimes(1);
    });
});

describe('usePlayerMetadata live updates', () => {
    let metadata: ReturnType<typeof usePlayerMetadata>;

    beforeEach(() => {
        vi.clearAllMocks();
        vi.useFakeTimers();
        liveMetadataHandler.current = null;
        liveMetadataErrorHandler.current = null;
        connectCount.current = 0;
        handlers.current = [];
        metadata = usePlayerMetadata();
    });

    afterEach(() => {
        metadata.dispose();
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('updates metadata continuously while polling', async () => {
        const calls = { count: 0 };

        stubMetadataFetch(calls);

        const st = state as PlayerState;
        st.station = { ...station(), metadataMethod: 'polling' };
        st.metadata.title = 'Old';
        st.metadata.artist = 'Old Artist';

        metadata.startMetadata(st.station, st, () => null);

        await vi.advanceTimersByTimeAsync(0);
        expect(st.metadata.title).toBe('Track 1');

        await vi.advanceTimersByTimeAsync(3000);
        expect(st.metadata.title).toBe('Track 2');
    });

    it('does not poll while the real-time feed is alive', async () => {
        const calls = { count: 0 };

        stubMetadataFetch(calls);

        const st = state as PlayerState;
        st.station = { ...station(), metadataMethod: 'sse' };
        st.metadata.title = '';
        st.metadata.artist = '';

        metadata.startMetadata(st.station, st, () => null);

        // No real-time failure — polling must not start.
        await vi.advanceTimersByTimeAsync(9000);
        expect(calls.count).toBe(0);

        // A live event applies instantly without any HTTP poll.
        liveMetadataHandler.current?.({
            title: 'Live Track',
            artist: 'Live Artist',
        });
        expect(st.metadata.title).toBe('Live Track');
        expect(calls.count).toBe(0);
    });

    it('falls back to polling when real-time fails and retries the feed', async () => {
        const calls = { count: 0 };

        stubMetadataFetch(calls);

        const st = state as PlayerState;
        st.station = { ...station(), metadataMethod: 'sse' };
        st.metadata.title = 'Old';
        st.metadata.artist = 'Old Artist';

        metadata.startMetadata(st.station, st, () => null);
        expect(calls.count).toBe(0);
        expect(connectCount.current).toBe(1);

        liveMetadataErrorHandler.current?.();

        // Polling kicks in immediately (initial fetch + interval).
        await vi.advanceTimersByTimeAsync(0);
        expect(calls.count).toBe(1);
        expect(st.metadata.title).toBe('Track 1');

        await vi.advanceTimersByTimeAsync(3000);
        expect(calls.count).toBe(2);

        // After the retry delay the real-time feed is re-attempted.
        await vi.advanceTimersByTimeAsync(REALTIME_RETRY_DELAY - 3000);
        expect(connectCount.current).toBe(2);
    });

    it('applies live real-time metadata instantly', async () => {
        const calls = { count: 0 };

        stubMetadataFetch(calls);

        const st = state as PlayerState;
        st.station = station();
        st.metadata.title = '';
        st.metadata.artist = '';

        metadata.startMetadata(st.station, st, () => null);

        await vi.advanceTimersByTimeAsync(0);

        liveMetadataHandler.current?.({
            title: 'Live Track',
            artist: 'Live Artist',
        });

        expect(st.metadata.title).toBe('Live Track');
        expect(calls.count).toBe(0);
    });

    it('auto with a direct feed does not start polling', async () => {
        const calls = { count: 0 };

        stubMetadataFetch(calls);

        const st = state as PlayerState;
        st.station = { ...station(), metadataMethod: 'auto' };
        st.metadata.title = '';
        st.metadata.artist = '';

        metadata.startMetadata(st.station, st, () => null);

        await vi.advanceTimersByTimeAsync(9000);

        expect(calls.count).toBe(0);
    });

    it('auto without a direct feed runs polling as the floor and keeps it', async () => {
        const calls = { count: 0 };

        stubMetadataFetch(calls);

        const st = state as PlayerState;
        st.station = {
            ...station(),
            metadataMethod: 'auto',
            stationIdentifier: '',
        };
        st.metadata.title = '';
        st.metadata.artist = '';

        metadata.startMetadata(st.station, st, () => null);

        // The floor poll starts immediately and keeps running.
        await vi.advanceTimersByTimeAsync(0);
        expect(calls.count).toBe(1);
        expect(st.metadata.title).toBe('Track 1');

        // An Echo event applies instantly but must not stop the floor poller.
        liveMetadataHandler.current?.({
            title: 'Live Track',
            artist: 'Live Artist',
        });
        expect(st.metadata.title).toBe('Live Track');

        await vi.advanceTimersByTimeAsync(3000);
        expect(calls.count).toBe(2);
        expect(st.metadata.title).toBe('Track 2');
    });

    it('drops stale real-time updates from a previously played station', async () => {
        const calls = { count: 0 };

        stubMetadataFetch(calls);

        const st = state as PlayerState;

        // Station 1 (Tujuhcahaya) is playing via its real-time feed.
        st.station = { ...station(), id: 1 };
        st.metadata.title = 'Ini Abadi';
        st.metadata.artist = 'Perunggu';

        metadata.startMetadata(st.station, st, () => null);
        const staleHandler = handlers.current[0];

        // Switch to station 3 (Prambors) and start tracking it.
        st.station = { ...station(), id: 3 };
        st.metadata.title = 'Angel Baby';
        st.metadata.artist = 'Troye Sivan';

        metadata.startMetadata(st.station, st, () => null);

        // A late frame from the old station's feed must not overwrite the
        // current station's now-playing.
        staleHandler?.({
            title: 'Ini Abadi',
            artist: 'Perunggu',
        });

        expect(st.metadata.title).toBe('Angel Baby');
        expect(st.metadata.artist).toBe('Troye Sivan');
    });
});

describe('usePlayerMetadata artwork re-proxy guard', () => {
    let metadata: ReturnType<typeof usePlayerMetadata>;

    beforeEach(() => {
        vi.clearAllMocks();
        vi.useFakeTimers();
        liveMetadataHandler.current = null;
        liveMetadataErrorHandler.current = null;
        connectCount.current = 0;
        handlers.current = [];
        metadata = usePlayerMetadata();
    });

    afterEach(() => {
        metadata.dispose();
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('does not re-proxy artwork when the URL is unchanged across polls', async () => {
        const calls = { count: 0 };

        // Each poll returns the same external artwork URL.
        vi.stubGlobal(
            'fetch',
            vi.fn(async () => {
                calls.count += 1;

                return {
                    ok: true,
                    json: async () => ({
                        title: `Track ${calls.count}`,
                        artist: 'Artist',
                        artwork_url: 'https://cdn.example.com/art/same.jpg',
                        played_at: 1,
                        duration: 200,
                    }),
                };
            }),
        );

        const st = state as PlayerState;
        st.station = { ...station(), metadataMethod: 'polling' };
        st.metadata.artworkUrl = 'https://cdn.example.com/art/same.jpg';
        st.metadata.title = 'Old';
        st.metadata.artist = 'Old Artist';

        metadata.startMetadata(st.station, st, () => null);

        // First poll seeds the map (startMetadata sets current artwork); since
        // the polled URL equals the seeded value, the proxy must NOT fire.
        await vi.advanceTimersByTimeAsync(0);
        expect(proxyArtworkMock.fn).not.toHaveBeenCalled();

        // Later polls with the same URL still do not re-proxy.
        await vi.advanceTimersByTimeAsync(6000);
        expect(calls.count).toBeGreaterThanOrEqual(3);
        expect(proxyArtworkMock.fn).not.toHaveBeenCalled();
    });

    it('re-proxies artwork when the URL changes', async () => {
        const calls = { count: 0 };
        let artworkUrl = 'https://cdn.example.com/art/one.jpg';

        vi.stubGlobal(
            'fetch',
            vi.fn(async () => {
                calls.count += 1;

                return {
                    ok: true,
                    json: async () => ({
                        title: `Track ${calls.count}`,
                        artist: 'Artist',
                        artwork_url: artworkUrl,
                        played_at: 1,
                        duration: 200,
                    }),
                };
            }),
        );

        const st = state as PlayerState;
        st.station = { ...station(), metadataMethod: 'polling' };
        st.metadata.artworkUrl = '';
        st.metadata.title = 'Old';
        st.metadata.artist = 'Old Artist';

        metadata.startMetadata(st.station, st, () => null);

        // First poll: artwork goes '' → one.jpg → proxy fires once.
        await vi.advanceTimersByTimeAsync(0);
        expect(proxyArtworkMock.fn).toHaveBeenCalledTimes(1);
        expect(proxyArtworkMock.fn).toHaveBeenCalledWith(
            'https://cdn.example.com/art/one.jpg',
        );

        // Same URL on the next poll → no new proxy.
        await vi.advanceTimersByTimeAsync(3000);
        expect(proxyArtworkMock.fn).toHaveBeenCalledTimes(1);

        // Artwork changes → proxy fires for the new URL.
        artworkUrl = 'https://cdn.example.com/art/two.jpg';
        await vi.advanceTimersByTimeAsync(3000);
        expect(proxyArtworkMock.fn).toHaveBeenCalledTimes(2);
        expect(proxyArtworkMock.fn).toHaveBeenLastCalledWith(
            'https://cdn.example.com/art/two.jpg',
        );
    });
});
