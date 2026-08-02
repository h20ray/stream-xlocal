import { beforeEach, describe, expect, it } from 'vitest';
import { state } from './types';
import type { PlayerState, PlayerStation } from './types';
import { useAudioPlayback } from './useAudioPlayback';

function station(): PlayerStation {
    return {
        id: 1,
        name: 'Test FM',
        streamUrl: 'https://example.test/stream.mp3',
        logoUrl: null,
        coverUrl: null,
        cachedArtworkUrl: null,
        initialTitle: 'Song',
        initialArtist: 'Artist',
        supportsRequests: false,
        lyricsEnabled: false,
        metadataMethod: 'auto',
    } as PlayerStation;
}

const emptyStop = (): void => undefined;

describe('useAudioPlayback dispose', () => {
    let playback: ReturnType<typeof useAudioPlayback>;

    beforeEach(() => {
        playback = useAudioPlayback();
    });

    it('clears the load timeout when dispose() is called', () => {
        const st = state as PlayerState;
        playback.initAudio(station(), st, emptyStop);

        // initAudio schedules a load timeout.
        expect(playback.getLoadTimeout()).toBe(true);

        playback.dispose();

        expect(playback.getLoadTimeout()).toBe(false);
    });

    it('clears a scheduled retry when dispose() is called', () => {
        const st = state as PlayerState;
        const fakeStation = station();

        // Force a stream failure so a retry timer is scheduled.
        st.station = fakeStation;
        st.isPlaying = true;
        st.isLoading = false;

        playback.handleStreamFailure(fakeStation, st, emptyStop);

        expect(playback.getRetryTimer()).toBe(true);

        playback.dispose();

        expect(playback.getRetryTimer()).toBe(false);
    });

    it('is safe to call dispose() on a fresh composable', () => {
        expect(() => playback.dispose()).not.toThrow();
        expect(playback.getRetryTimer()).toBe(false);
        expect(playback.getLoadTimeout()).toBe(false);
    });
});
