import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import type { PlayerState, PlayerStation } from '../types';
import { usePlayerMetadata } from '../usePlayerMetadata';

// Regression test for the lyrics race: `fetchMetadata` embeds lyrics on every
// metadata poll, then the `watchLyrics` watcher fires on the same title/artist
// change and used to wipe the freshly-embedded lyrics + re-fetch `/lyrics`,
// flashing "no lyrics". The guard keys off the track the embedded lyrics were
// resolved for and skips the wipe/refetch for that exact pair.

function makeState(): PlayerState {
    return reactive<PlayerState>({
        station: null,
        metadata: {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        },
        isPlaying: false,
        isLoading: false,
        lyricsLoading: false,
        volume: 0.8,
        isMuted: false,
        isDucked: false,
        isExpanded: false,
        isFullscreen: false,
        activeTab: 'lyrics',
        error: null,
    });
}

function makeStation(): PlayerStation {
    return {
        id: 1,
        name: 'Test FM',
        slug: 'test-fm',
        country: null,
        streamUrl: 'https://example.com/stream.mp3',
        logoUrl: null,
        coverUrl: null,
        cachedArtworkUrl: null,
        primaryColor: null,
        secondaryColor: null,
        apiBaseUrl: null,
        stationIdentifier: null,
        lyricsEnabled: true,
        metadataMethod: 'polling',
    };
}

describe('watchLyrics embedded-lyrics guard', () => {
    let fetchSpy: ReturnType<typeof vi.fn>;

    beforeEach(() => {
        fetchSpy = vi
            .fn()
            .mockImplementation((input: string | URL | Request) => {
                const url = String(input);

                if (url.includes('/metadata')) {
                    return Promise.resolve({
                        ok: true,
                        json: () =>
                            Promise.resolve({
                                title: 'Song 2',
                                artist: 'Artist 2',
                                lyrics: '[00:10.000] embedded from metadata',
                            }),
                    });
                }

                return Promise.resolve({
                    ok: true,
                    json: () =>
                        Promise.resolve({ lyrics: 'refetched via /lyrics' }),
                });
            });
        vi.stubGlobal('fetch', fetchSpy);
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('does not wipe embedded lyrics nor refetch /lyrics for the same track', async () => {
        const state = makeState();
        state.station = makeStation();
        state.metadata.title = 'Song 1';
        state.metadata.artist = 'Artist 1';

        const player = usePlayerMetadata();
        player.watchLyrics(state);
        player.startMetadata(state.station, state, () => null);

        // The poll resolves embedded lyrics for Song 2 / Artist 2, which also
        // triggers the lyrics watcher for that same pair. The guard must skip
        // the wipe + refetch.
        await vi.waitFor(() => {
            expect(state.metadata.lyrics).toBe(
                '[00:10.000] embedded from metadata',
            );
        });
        expect(state.lyricsLoading).toBe(false);

        const calledUrls = fetchSpy.mock.calls.map((c) => String(c[0]));
        expect(calledUrls.some((u) => u.includes('/lyrics'))).toBe(false);

        player.stopMetadata();
    });

    it('still refetches /lyrics when the track changes', async () => {
        const state = makeState();
        state.station = makeStation();
        state.metadata.title = 'Song 1';
        state.metadata.artist = 'Artist 1';

        const player = usePlayerMetadata();
        player.watchLyrics(state);
        player.startMetadata(state.station, state, () => null);
        await vi.waitFor(() => {
            expect(state.metadata.lyrics).toBe(
                '[00:10.000] embedded from metadata',
            );
        });

        // A different track must wipe + hit /lyrics (guard only matches the
        // track whose lyrics were embedded).
        state.metadata.title = 'Song 3';
        state.metadata.artist = 'Artist 3';
        await vi.waitFor(() => {
            expect(state.metadata.lyrics).toBe('refetched via /lyrics');
        });

        player.stopMetadata();
    });
});

describe('usePlayerMetadata MediaSession synchronization', () => {
    let player: ReturnType<typeof usePlayerMetadata>;

    beforeEach(() => {
        player = usePlayerMetadata();
        player.stopMetadata();

        const actionHandlers = new Map<string, () => void>();
        const mockMediaSession = {
            metadata: null as any,
            playbackState: 'none',
            setActionHandler: vi.fn(
                (action: string, handler: (() => void) | null) => {
                    if (handler) {
                        actionHandlers.set(action, handler);
                    } else {
                        actionHandlers.delete(action);
                    }
                },
            ),
            _actionHandlers: actionHandlers,
        };

        vi.stubGlobal('navigator', { mediaSession: mockMediaSession });
        vi.stubGlobal(
            'MediaMetadata',
            class MediaMetadataMock {
                constructor(public init: any) {}
            },
        );
    });

    afterEach(() => {
        player.stopMetadata();
        vi.unstubAllGlobals();
    });

    it('updates navigator.mediaSession.playbackState based on state.isPlaying', () => {
        const state = makeState();
        state.station = makeStation();
        state.isPlaying = true;

        const player = usePlayerMetadata();
        player.updateMediaSession(state, () => null);

        expect(navigator.mediaSession.playbackState).toBe('playing');

        state.isPlaying = false;
        player.updateMediaSession(state, () => null);

        expect(navigator.mediaSession.playbackState).toBe('paused');
    });

    it('invokes onPlayRequested when lockscreen play action handler fires', () => {
        const state = makeState();
        state.station = makeStation();
        state.isPlaying = false;

        const onPlayRequested = vi.fn();
        const player = usePlayerMetadata();

        player.updateMediaSession(state, () => null, onPlayRequested);

        const mockSession = navigator.mediaSession as any;
        const playHandler = mockSession._actionHandlers.get('play');

        expect(playHandler).toBeDefined();

        playHandler();

        expect(onPlayRequested).toHaveBeenCalledTimes(1);
        expect(state.isLoading).toBe(true);
    });
});
