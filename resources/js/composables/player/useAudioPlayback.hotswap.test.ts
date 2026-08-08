import { beforeEach, describe, expect, it, vi } from 'vitest';
import { translate } from '@/lib/i18n';
import { state } from './types';
import type { PlayerState, PlayerStation } from './types';
import { useAudioPlayback } from './useAudioPlayback';

// Mirrors the internal budget in useAudioPlayback.ts. Not exported on purpose;
// keep this in sync if MAX_RETRIES ever changes.
const MAX_RETRIES = 20;

class TrackedAudio {
    static instances: TrackedAudio[] = [];

    src = '';
    volume = 1;
    paused = true;
    currentTime = 0;
    play = vi.fn(() => Promise.resolve());
    pause = vi.fn();
    load = vi.fn();
    addEventListener = vi.fn();
    removeEventListener = vi.fn();

    constructor() {
        TrackedAudio.instances.push(this);
    }
}

// The player composables read `Audio` from the module scope at call time (inside
// initAudio / attemptHotSwap), so swapping the global before those calls is
// enough to intercept every element they create.
globalThis.Audio = TrackedAudio as unknown as typeof Audio;

function station(id = 1): PlayerStation {
    return {
        id,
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

function playingListenerOf(audio: TrackedAudio): () => void {
    const call = audio.addEventListener.mock.calls.find(
        (c) => c[0] === 'playing',
    );

    if (!call) {
        throw new Error('no playing listener registered');
    }

    return call[1] as () => void;
}

describe('useAudioPlayback hot swap', () => {
    let playback: ReturnType<typeof useAudioPlayback>;
    let st: PlayerState;

    beforeEach(() => {
        playback = useAudioPlayback();
        st = state as PlayerState;
        TrackedAudio.instances.length = 0;
        playback.dispose();
        st.station = null;
        st.isPlaying = false;
        st.isLoading = false;
        st.error = null;
    });

    it('abandons an in-flight hot swap when playback is paused', () => {
        const fake = station();
        st.station = fake;
        st.isPlaying = true;

        playback.initAudio(fake, st, emptyStop);
        expect(playback.getAudio()).not.toBeNull();

        playback.handleStreamFailure(fake, st, emptyStop);
        expect(playback.getIsReconnecting()).toBe(true);

        const standby = TrackedAudio.instances[1];

        playback.pausePlayback(st, emptyStop);
        expect(playback.getIsReconnecting()).toBe(false);
        expect(playback.getAudio()).toBeNull();

        // A stale 'playing' event from the abandoned standby must never
        // resurrect the stream after the user paused.
        playingListenerOf(standby)();
        expect(playback.getAudio()).toBeNull();
        expect(playback.getIsReconnecting()).toBe(false);
    });

    it('does not swap when the user switches stations while buffering', () => {
        const fakeA = station(1);
        st.station = fakeA;
        st.isPlaying = true;

        playback.initAudio(fakeA, st, emptyStop);
        playback.handleStreamFailure(fakeA, st, emptyStop);

        const active = TrackedAudio.instances[0];
        const standby = TrackedAudio.instances[1];

        // User taps a different station while the standby is buffering.
        st.station = station(2);
        playingListenerOf(standby)();

        expect(playback.getAudio()).toBe(active);
        expect(playback.getIsReconnecting()).toBe(false);
    });

    it('swaps to the standby stream once it starts playing and restarts liveness', () => {
        const fake = station();
        st.station = fake;
        st.isPlaying = true;
        const startLiveness = vi.fn();

        playback.initAudio(fake, st, emptyStop);
        playback.handleStreamFailure(fake, st, emptyStop, startLiveness);

        const standby = TrackedAudio.instances[1];
        playingListenerOf(standby)();

        expect(playback.getAudio()).toBe(standby);
        expect(playback.getIsReconnecting()).toBe(false);
        expect(startLiveness).toHaveBeenCalledWith(fake);
    });

    it('surfaces a hard error instead of reconnecting forever when retries are exhausted', () => {
        const fake = station();
        st.station = fake;
        st.isPlaying = true;

        // Exhaust the budget. clearRetry(…, true) mirrors what initAudio does
        // on every reconnect: timers reset, budget preserved.
        for (let i = 0; i < MAX_RETRIES; i++) {
            playback.handleStreamFailure(fake, st, emptyStop);
            playback.clearRetry(emptyStop, true);
        }

        // The next failure — with the budget already spent — must hard-error
        // instead of spawning yet another reconnect/hot-swap.
        playback.handleStreamFailure(fake, st, emptyStop);

        expect(st.error).toBe(translate('player.error'));
        expect(st.isPlaying).toBe(false);
        expect(playback.getIsReconnecting()).toBe(false);
        expect(playback.getAudio()).toBeNull();
    });

    it('resets the retry budget after a successful hot swap', () => {
        const fake = station();
        st.station = fake;
        st.isPlaying = true;

        playback.initAudio(fake, st, emptyStop);

        // Burn 19 of the 20 retries, then let the 20th failure hot-swap and
        // succeed. A successful swap must reset the budget.
        for (let i = 0; i < MAX_RETRIES - 1; i++) {
            playback.handleStreamFailure(fake, st, emptyStop);
            playback.clearRetry(emptyStop, true);
        }

        playback.handleStreamFailure(fake, st, emptyStop);
        const standby =
            TrackedAudio.instances[TrackedAudio.instances.length - 1];
        playingListenerOf(standby)();
        expect(playback.getAudio()).toBe(standby);

        // Budget was reset to 0: another 19 failures are tolerated…
        for (let i = 0; i < MAX_RETRIES - 1; i++) {
            playback.handleStreamFailure(fake, st, emptyStop);
            playback.clearRetry(emptyStop, true);
        }

        playback.handleStreamFailure(fake, st, emptyStop);
        expect(st.error).not.toBe(translate('player.error'));

        // …and only the 20th post-reset failure exhausts it.
        playback.clearRetry(emptyStop, true);
        playback.handleStreamFailure(fake, st, emptyStop);

        expect(st.error).toBe(translate('player.error'));
    });
});
