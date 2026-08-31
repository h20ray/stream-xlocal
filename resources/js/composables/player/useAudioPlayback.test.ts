import { beforeEach, describe, expect, it, vi } from 'vitest';
import { translate } from '@/lib/i18n';
import { state } from './types';
import type { PlayerState, PlayerStation } from './types';
import { useAudioPlayback } from './useAudioPlayback';
import { useStreamRecovery } from './useStreamRecovery';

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

/**
 * Lets the reachability probe's promise chain (fetch → then → catch → finally →
 * the classification continuation) settle. Drains several microtask ticks —
 * each tier in the chain is one tick, so a single await is not enough.
 */
async function flushProbe(): Promise<void> {
    for (let i = 0; i < 10; i++) {
        await Promise.resolve();
    }
}

/** The app origin is reachable — the stream server is at fault. */
function mockFetchReachable(): void {
    vi.stubGlobal(
        'fetch',
        vi.fn().mockResolvedValue({ status: 200 } as Response),
    );
}

/** The app origin is unreachable — network outage. */
function mockFetchUnreachable(): void {
    vi.stubGlobal(
        'fetch',
        vi.fn().mockRejectedValue(new TypeError('Network error')),
    );
}

describe('useAudioPlayback dispose', () => {
    let playback: ReturnType<typeof useAudioPlayback>;

    beforeEach(() => {
        playback = useAudioPlayback();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('clears the load timeout when dispose() is called', () => {
        const st = state as PlayerState;
        playback.initAudio(station(), st, emptyStop);

        // initAudio schedules a load timeout.
        expect(playback.getLoadTimeout()).toBe(true);

        playback.dispose();

        expect(playback.getLoadTimeout()).toBe(false);
    });

    it('clears a scheduled retry when dispose() is called', async () => {
        const st = state as PlayerState;
        const fakeStation = station();
        mockFetchReachable();

        // Force a stream failure so a retry timer is scheduled once the
        // reachability probe resolves.
        st.station = fakeStation;
        st.isPlaying = true;
        st.isLoading = false;

        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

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

describe('useAudioPlayback audio teardown on hard failure', () => {
    let playback: ReturnType<typeof useAudioPlayback>;

    beforeEach(() => {
        playback = useAudioPlayback();
        mockFetchReachable();
    });

    afterEach(() => {
        playback.dispose();
        vi.unstubAllGlobals();
    });

    it('destroys the audio element when the stall budget is exhausted', async () => {
        const st = state as PlayerState;
        const fakeStation = station();

        st.station = fakeStation;
        st.isPlaying = false;
        st.isLoading = false;
        st.error = null;

        playback.initAudio(fakeStation, st, emptyStop);
        expect(playback.getAudio()).not.toBeNull();

        // Four failures bank 4×8s = 32s ≥ the 30s cap, exhausting the budget.
        for (let i = 1; i <= 3; i++) {
            playback.handleStreamFailure(fakeStation, st, emptyStop);
            await flushProbe();
            expect(st.error).toBe(translate('player.reconnecting'));
            playback.clearRetry(emptyStop, true);
        }

        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

        expect(st.error).toBe(translate('player.error'));
        // The dead stream must not keep playing silently — the element is gone.
        expect(playback.getAudio()).toBeNull();
    });
});

describe('useAudioPlayback stale retry guard', () => {
    let playback: ReturnType<typeof useAudioPlayback>;
    let recovery: ReturnType<typeof useStreamRecovery>;

    beforeEach(() => {
        playback = useAudioPlayback();
        recovery = useStreamRecovery();
        mockFetchReachable();
        vi.useFakeTimers();
    });

    afterEach(() => {
        playback.dispose();
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('does not re-init the stream when a pending retry fires after the guard was released', async () => {
        const st = state as PlayerState;
        const fakeStation = station();

        st.station = fakeStation;
        st.isPlaying = false;
        st.isLoading = false;
        st.error = null;

        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

        expect(playback.getRetryTimer()).toBe(true);
        expect(playback.getLoadTimeout()).toBe(false);

        // Simulate `playing` firing — it releases the reconnect guard without
        // clearing the pending retry timer.
        recovery.releaseReconnect();
        vi.runAllTimers();

        // The retry ran but the guard is down, so it must NOT re-init the
        // stream. A re-init would start a fresh load timeout.
        expect(playback.getLoadTimeout()).toBe(false);
    });

    it('still re-inits when the guard is held at fire time', async () => {
        const st = state as PlayerState;
        const fakeStation = station();

        st.station = fakeStation;
        st.isPlaying = false;
        st.isLoading = false;
        st.error = null;

        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

        expect(playback.getRetryTimer()).toBe(true);

        // Fire only the retry timer (2000ms). Advancing past the 10s load timeout
        // would re-enter handleStreamFailure and cancel what we're asserting.
        vi.advanceTimersByTime(2000);

        // Guard still up → recover ran → initAudio started a load timeout.
        expect(playback.getLoadTimeout()).toBe(true);
    });
});

describe('useAudioPlayback stall budget', () => {
    let playback: ReturnType<typeof useAudioPlayback>;

    beforeEach(() => {
        playback = useAudioPlayback();
        mockFetchReachable();
    });

    afterEach(() => {
        playback.dispose();
        vi.unstubAllGlobals();
    });

    it('surfaces a hard error after repeated failures exhaust the stall budget', async () => {
        const st = state as PlayerState;
        const fakeStation = station();

        st.station = fakeStation;
        st.isPlaying = false;
        st.isLoading = false;
        st.error = null;

        // Each failure banks an 8s stall episode (STALL_EPISODE_MS). Four
        // episodes = 32s ≥ the 30s MAX_STALL_MS cap, so the fourth failure
        // must surface a hard error instead of scheduling another retry.
        // clearRetry(true) preserves the budget while releasing the
        // isReconnecting guard between attempts.
        for (let i = 1; i <= 3; i++) {
            playback.handleStreamFailure(fakeStation, st, emptyStop);
            await flushProbe();
            expect(st.error).toBe(translate('player.reconnecting'));
            playback.clearRetry(emptyStop, true);
        }

        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

        expect(st.error).toBe(translate('player.error'));
        expect(st.isPlaying).toBe(false);
        expect(st.isLoading).toBe(false);
        expect(playback.getRetryTimer()).toBe(false);
    });

    it('does not exhaust the stall budget on isolated failures', async () => {
        const st = state as PlayerState;
        const fakeStation = station();

        st.station = fakeStation;
        st.isPlaying = false;
        st.isLoading = false;
        st.error = null;

        // A single isolated failure stays below the cap and just schedules a
        // retry — normal flakiness must not kill the stream.
        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

        expect(st.error).toBe(translate('player.reconnecting'));
        expect(playback.getRetryTimer()).toBe(true);
    });
});

describe('useAudioPlayback unreachable network', () => {
    let playback: ReturnType<typeof useAudioPlayback>;

    beforeEach(() => {
        playback = useAudioPlayback();
        mockFetchUnreachable();
    });

    afterEach(() => {
        playback.dispose();
        vi.unstubAllGlobals();
    });

    it('keeps the stream alive with a fixed poll and does not drain budgets', async () => {
        const st = state as PlayerState;
        const fakeStation = station();

        st.station = fakeStation;
        st.isPlaying = true;
        st.isLoading = false;
        st.error = null;

        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

        expect(st.error).toBe(translate('player.offline'));
        expect(st.isPlaying).toBe(true);
        expect(playback.getRetryTimer()).toBe(true);

        // A burst of failures while the network is down must not drain the
        // retry budget nor surface a hard error.
        for (let i = 0; i < 5; i++) {
            playback.clearRetry(emptyStop, true);
            playback.handleStreamFailure(fakeStation, st, emptyStop);
            await flushProbe();
            expect(st.error).toBe(translate('player.offline'));
        }

        expect(st.isPlaying).toBe(true);
        expect(playback.getRetryTimer()).toBe(true);
    });
});

describe('useAudioPlayback stream URL and autoplay optimizations', () => {
    let playback: ReturnType<typeof useAudioPlayback>;
    let recovery: ReturnType<typeof useStreamRecovery>;

    beforeEach(() => {
        playback = useAudioPlayback();
        recovery = useStreamRecovery();
        state.error = null;
        state.isPlaying = false;
        state.isLoading = false;
        state.station = null;
        vi.unstubAllGlobals();
    });

    afterEach(() => {
        playback.dispose();
        state.error = null;
        state.isPlaying = false;
        state.isLoading = false;
        state.station = null;
        vi.unstubAllGlobals();
    });

    it('uses clean stream URL without cache buster on initial playback', () => {
        const st = state as PlayerState;
        const fakeStation = station();
        playback.initAudio(fakeStation, st, emptyStop);

        const audio = playback.getAudio();
        expect(audio?.src).toBe('https://example.test/stream.mp3');
        expect(audio?.src).not.toContain('_t=');
    });

    it('does not add a cache buster when only a stale error is set (fresh session)', () => {
        const st = state as PlayerState;
        const fakeStation = station();

        // A lingering error from a previous session must NOT trigger the
        // cache buster on a genuinely fresh start.
        state.error = translate('player.error');
        playback.initAudio(fakeStation, st, emptyStop);

        const audio = playback.getAudio();
        expect(audio?.src).toBe('https://example.test/stream.mp3');
        expect(audio?.src).not.toContain('_t=');
    });

    it('appends cache buster on reconnect attempt', () => {
        const st = state as PlayerState;
        const fakeStation = station();

        // Simulate reconnecting state before initAudio runs in recovery
        recovery.raiseReconnectGuard();
        expect(recovery.getIsReconnecting()).toBe(true);

        playback.initAudio(fakeStation, st, emptyStop);

        const audio = playback.getAudio();
        expect(audio?.src).toContain('https://example.test/stream.mp3?_t=');
    });

    it('appends the cache buster after a real recovery cycle', async () => {
        const st = state as PlayerState;
        const fakeStation = station();
        mockFetchReachable();
        vi.useFakeTimers();

        st.station = fakeStation;
        st.isPlaying = true;
        st.isLoading = false;
        st.error = null;

        // Drive the full failure → probe → handledFailure → recover path.
        playback.handleStreamFailure(fakeStation, st, emptyStop);
        await flushProbe();

        // The recovery scheduled a backoff retry; firing it re-inits with a
        // cache-busting timestamp.
        expect(st.error).toBe(translate('player.reconnecting'));
        vi.advanceTimersByTime(2000);
        await flushProbe();

        const audio = playback.getAudio();
        expect(audio?.src).toContain('_t=');
        vi.useRealTimers();
    });

    it('falls back to muted playback when autoplay is blocked, without persisting the mute', async () => {
        const st = state as PlayerState;
        const fakeStation = station();
        st.isMuted = false;

        // First play() rejects with NotAllowedError; the muted retry succeeds.
        const playMock = vi
            .fn()
            .mockRejectedValueOnce(
                new DOMException('blocked', 'NotAllowedError'),
            )
            .mockResolvedValueOnce(undefined);

        class AutoplayBlockedAudio {
            src = '';
            volume = 1;
            muted = false;
            paused = true;
            currentTime = 0;
            play = playMock;
            pause = vi.fn();
            load = vi.fn();
            addEventListener = vi.fn();
            removeEventListener = vi.fn();
        }

        vi.stubGlobal('Audio', AutoplayBlockedAudio);

        playback.initAudio(fakeStation, st, emptyStop);
        await vi.waitFor(() => {
            expect(playMock).toHaveBeenCalledTimes(2);
        });

        const audio = playback.getAudio() as unknown as AutoplayBlockedAudio;
        // Element is muted for the transient fallback...
        expect(audio.muted).toBe(true);
        // ...but the persisted preference is untouched.
        expect(st.isMuted).toBe(false);
    });
});
