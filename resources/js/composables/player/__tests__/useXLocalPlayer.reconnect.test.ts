import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

// The real useXLocalPlayer pulls in usePlayerMetadata, which imports the
// generated @/routes/radio module. Stub the route lookup so the module imports
// cleanly in the test environment. Importing the module also registers the
// window network listeners that drive handleFastReconnectSignal.
vi.mock('@/routes/radio', () => ({
    lyrics: vi.fn(() => '/lyrics'),
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            auth: { user: null },
        },
    }),
}));

import { useXLocalPlayer } from '../../useXLocalPlayer';
import { state } from '../types';
import type { PlayerStation } from '../types';
import { useAudioPlayback } from '../useAudioPlayback';
import { useStreamRecovery } from '../useStreamRecovery';

function makeStation(): PlayerStation {
    return {
        id: 7,
        name: 'Coalesce Test FM',
        slug: 'coalesce-test-fm',
        country: null,
        streamUrl: 'https://stream.example.test/coalesce.mp3',
        logoUrl: null,
        coverUrl: null,
        cachedArtworkUrl: null,
        primaryColor: null,
        secondaryColor: null,
        apiBaseUrl: null,
        stationIdentifier: null,
        lyricsEnabled: false,
        metadataMethod: 'auto',
    };
}

/**
 * Starts a stream the same way the coordinator sees one: station set, playback
 * intended, and an error marking the stream as needing recovery. Uses initAudio
 * directly (not player.play()) so no metadata / SSE connection is opened.
 */
function startRecoverySession(
    playback: ReturnType<typeof useAudioPlayback>,
): void {
    state.station = makeStation();
    state.isPlaying = true;
    state.error = 'offline';
    playback.initAudio(state.station, state, () => {});
}

function fireReconnectSignal(type: string): void {
    if (type === 'visibilitychange') {
        Object.defineProperty(document, 'visibilityState', {
            configurable: true,
            value: 'visible',
        });
    }

    window.dispatchEvent(new Event(type));
}

describe('useXLocalPlayer fast-reconnect coalescing', () => {
    let player: ReturnType<typeof useXLocalPlayer>;
    let playback: ReturnType<typeof useAudioPlayback>;
    let recovery: ReturnType<typeof useStreamRecovery>;

    beforeEach(() => {
        vi.useFakeTimers();
        // Pin Date.now() so the `_t` cache-buster and the debounce window are
        // deterministic across the test (fake timers alone leave Date flaky).
        vi.setSystemTime(10_000);
        playback = useAudioPlayback();
        recovery = useStreamRecovery();

        // The module-scope coordinator lives in useXLocalPlayer; invoke it so its
        // window listeners are registered before the assertions fire events.
        player = useXLocalPlayer();

        playback.dispose();
        recovery.clearRetry();
        state.station = null;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
    });

    afterEach(() => {
        // stop() resets the module-scope reinit-burst window (lastReinitAt) so
        // state does not leak into the next test.
        try {
            player?.stop();
        } catch {
            // Ignore teardown errors
        }

        playback?.dispose();
        recovery?.clearRetry();
        state.station = null;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
        vi.useRealTimers();
        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });

    it('coalesces a reconnect signal that arrives within the debounce window after a failed re-init', () => {
        startRecoverySession(playback);

        // First reconnect signal triggers a full re-init (fresh src).
        const srcAtStart = playback.getAudio()?.src;
        vi.setSystemTime(20_000);
        fireReconnectSignal('online');
        vi.advanceTimersByTime(0);
        const srcAfterFirst = playback.getAudio()?.src;
        expect(srcAfterFirst).not.toBe(srcAtStart);

        // A second signal arrives within the 1s debounce window. The first
        // re-init released the reconnect guard (initAudio -> clearRetry), so no
        // recovery is in flight; the signal must coalesce onto a timer instead
        // of being dropped.
        const srcAtSecond = playback.getAudio()?.src;
        fireReconnectSignal('focus');

        // Fire the coalesce timer — a second re-init runs (new src).
        vi.setSystemTime(25_000);
        vi.advanceTimersByTime(1000);
        const srcAfterCoalesce = playback.getAudio()?.src;
        expect(srcAfterCoalesce).not.toBe(srcAtSecond);
    });

    it('drops a redundant burst signal while a recovery is genuinely in flight', () => {
        startRecoverySession(playback);

        const srcAtStart = playback.getAudio()?.src;

        // Simulate an unreachable network: the failure handler raises the guard
        // and schedules a fixed-cadence retry whose callback re-inits.
        vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(false);
        playback.handleStreamFailure(state.station!, state, () => {});
        expect(recovery.getIsReconnecting()).toBe(true);
        expect(recovery.getRetryTimer()).toBe(true);

        // First reconnect signal fires the pending retry instantly — a re-init.
        vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(true);
        vi.setSystemTime(20_000);
        fireReconnectSignal('online');
        vi.advanceTimersByTime(0);
        const srcAfterFirst = playback.getAudio()?.src;
        expect(srcAfterFirst).not.toBe(srcAtStart);

        // Second burst signal within the window: a recovery IS still in flight
        // (guard raised / stream loading), so it is correctly collapsed — no
        // coalesced timer schedules an extra re-init.
        fireReconnectSignal('visibilitychange');
        vi.advanceTimersByTime(1500);
        expect(playback.getAudio()?.src).toBe(srcAfterFirst);
    });
});
