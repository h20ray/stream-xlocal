import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { translate } from '@/lib/i18n';
import { state } from '../types';
import type { PlayerState, PlayerStation } from '../types';
import { useAudioLiveness } from '../useAudioLiveness';
import { useStallBudget } from '../useStallBudget';
import { useStreamFailure } from '../useStreamFailure';
import { useStreamRecovery } from '../useStreamRecovery';

function createStation(): PlayerStation {
    return {
        id: 99,
        name: 'Test Mobile FM',
        streamUrl: 'https://example.test/stream.mp3',
        logoUrl: null,
        coverUrl: null,
        cachedArtworkUrl: null,
        initialTitle: 'Mobile Track',
        initialArtist: 'Mobile Artist',
        supportsRequests: false,
        lyricsEnabled: false,
        metadataMethod: 'auto',
    } as PlayerStation;
}

const emptyCleanup = (): void => undefined;

describe('useStreamRecovery triggerInstantRetry', () => {
    let recovery: ReturnType<typeof useStreamRecovery>;

    beforeEach(() => {
        vi.useFakeTimers();
        recovery = useStreamRecovery();
        recovery.clearRetry();
    });

    afterEach(() => {
        recovery.clearRetry();
        vi.useRealTimers();
    });

    it('returns false when no retry is pending', () => {
        expect(recovery.triggerInstantRetry()).toBe(false);
    });

    it('immediately executes pending recovery callback and cancels sleeping backoff timer', () => {
        const onFire = vi.fn();
        recovery.beginRetry();
        recovery.scheduleRetry(30000, onFire);

        expect(recovery.getRetryTimer()).toBe(true);

        const triggered = recovery.triggerInstantRetry();

        expect(triggered).toBe(true);
        expect(onFire).toHaveBeenCalledTimes(1);
        expect(recovery.getRetryTimer()).toBe(false);

        // Fast forward 30s to verify callback is not fired again by the cleared timer
        vi.advanceTimersByTime(30000);
        expect(onFire).toHaveBeenCalledTimes(1);
    });

    it('fires a retry scheduled by another recovery instance', () => {
        // useAudioPlayback and useStreamFailure each call useStreamRecovery(),
        // so the pending retry callback must live at module scope — otherwise
        // triggerInstantRetry on one instance can never see a retry scheduled
        // by the other, and the fast-reconnect path would always fall through
        // to a budget-wiping full re-init.
        const recoveryA = useStreamRecovery();
        const recoveryB = useStreamRecovery();
        recoveryA.clearRetry();
        recoveryB.clearRetry();

        const onFire = vi.fn();
        recoveryB.beginRetry();
        recoveryB.scheduleRetry(30000, onFire);

        const triggered = recoveryA.triggerInstantRetry();

        expect(triggered).toBe(true);
        expect(onFire).toHaveBeenCalledTimes(1);
    });
});

describe('useStreamFailure offline protection', () => {
    let failure: ReturnType<typeof useStreamFailure>;
    let recovery: ReturnType<typeof useStreamRecovery>;
    let stallBudget: ReturnType<typeof useStallBudget>;

    beforeEach(() => {
        vi.useFakeTimers();
        failure = useStreamFailure();
        recovery = useStreamRecovery();
        stallBudget = useStallBudget();
        recovery.clearRetry();
        stallBudget.resetStall();
    });

    afterEach(() => {
        recovery.clearRetry();
        stallBudget.resetStall();
        // The player state singleton is shared with the liveness describe below —
        // reset every field this suite touched so the next block starts clean.
        state.station = null;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('does not exhaust stall budget or hard fail when device is offline', () => {
        const st = state as PlayerState;
        const fakeStation = createStation();

        st.station = fakeStation;
        st.isPlaying = true;
        st.isLoading = false;
        st.error = null;

        // Mock navigator.onLine to false (e.g. driving in tunnel)
        vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(false);

        // Simulate multiple failure events while offline
        for (let i = 0; i < 5; i++) {
            recovery.releaseReconnect();
            const scheduled = failure.handleStreamFailure(
                fakeStation,
                st,
                emptyCleanup,
            );

            expect(scheduled).toBe(true);
            expect(st.isPlaying).toBe(true);
            expect(st.error).toBe(translate('player.offline'));
        }

        // Stall budget should be 0 because device was offline
        expect(stallBudget.getTotalStalledMs()).toBe(0);
    });

    it('does not consume the retry budget while offline', () => {
        const st = state as PlayerState;
        const fakeStation = createStation();

        st.station = fakeStation;
        st.isPlaying = true;
        st.isLoading = false;
        st.error = null;

        vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(false);

        for (let i = 0; i < 30; i++) {
            recovery.releaseReconnect();
            const scheduled = failure.handleStreamFailure(
                fakeStation,
                st,
                emptyCleanup,
            );

            expect(scheduled).toBe(true);
        }

        // The retry budget (MAX_RETRIES) must not drain while offline — a 20+
        // attempt tunnel ride would otherwise surface a hard error that is not
        // the stream's fault.
        expect(recovery.getRetryCount()).toBe(0);
        expect(recovery.getIsReconnecting()).toBe(true);
    });
});

describe('useAudioLiveness network & visibility listeners', () => {
    let liveness: ReturnType<typeof useAudioLiveness>;
    const registeredEvents = new Map<string, EventListener[]>();

    beforeEach(() => {
        registeredEvents.clear();
        vi.spyOn(window, 'addEventListener').mockImplementation(
            (type: string, cb: EventListenerOrEventListenerObject) => {
                const list = registeredEvents.get(type) ?? [];
                list.push(cb as EventListener);
                registeredEvents.set(type, list);
            },
        );

        vi.spyOn(window, 'removeEventListener').mockImplementation(
            (type: string, cb: EventListenerOrEventListenerObject) => {
                const list = registeredEvents.get(type) ?? [];
                registeredEvents.set(
                    type,
                    list.filter((fn) => fn !== cb),
                );
            },
        );

        liveness = useAudioLiveness();
    });

    afterEach(() => {
        liveness.dispose();
        vi.restoreAllMocks();
    });

    it('attaches and removes focus and online/offline listeners', () => {
        liveness.setupNetworkListeners(
            emptyCleanup,
            emptyCleanup,
            emptyCleanup,
        );

        expect(registeredEvents.get('online')?.length).toBe(1);
        expect(registeredEvents.get('offline')?.length).toBe(1);
        expect(registeredEvents.get('focus')?.length).toBe(1);

        liveness.dispose();

        expect(registeredEvents.get('online')?.length).toBe(0);
        expect(registeredEvents.get('offline')?.length).toBe(0);
        expect(registeredEvents.get('focus')?.length).toBe(0);
    });

});
