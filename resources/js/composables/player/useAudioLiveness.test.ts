import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useAudioLiveness } from './useAudioLiveness';

const originalListeners = new Map<string, EventListener[]>();
let windowAddSpy: ReturnType<typeof vi.spyOn> | null = null;
let windowRemoveSpy: ReturnType<typeof vi.spyOn> | null = null;

describe('useAudioLiveness dispose', () => {
    let liveness: ReturnType<typeof useAudioLiveness>;

    beforeEach(() => {
        vi.useFakeTimers();
        originalListeners.clear();

        // Capture listeners added/removed on the window.
        windowAddSpy = vi
            .spyOn(window, 'addEventListener')
            .mockImplementation(
                (type: string, cb: EventListenerOrEventListenerObject) => {
                    const list = originalListeners.get(type) ?? [];
                    list.push(cb as EventListener);
                    originalListeners.set(type, list);
                },
            );

        windowRemoveSpy = vi
            .spyOn(window, 'removeEventListener')
            .mockImplementation(
                (type: string, cb: EventListenerOrEventListenerObject) => {
                    const list = originalListeners.get(type) ?? [];
                    originalListeners.set(
                        type,
                        list.filter((fn) => fn !== cb),
                    );
                },
            );

        liveness = useAudioLiveness();
    });

    afterEach(() => {
        windowAddSpy?.mockRestore();
        windowRemoveSpy?.mockRestore();
        vi.useRealTimers();
    });

    it('removes network listeners on dispose', () => {
        liveness.setupNetworkListeners(
            () => undefined,
            () => undefined,
        );

        expect(originalListeners.get('online')?.length).toBe(1);
        expect(originalListeners.get('offline')?.length).toBe(1);

        liveness.dispose();

        expect(originalListeners.get('online')?.length).toBe(0);
        expect(originalListeners.get('offline')?.length).toBe(0);
    });

    it('stops the liveness interval after an accepted stall', () => {
        // Real callers pass handleStreamFailure, which returns true when a
        // recovery was scheduled — that acceptance must tear the interval down.
        const onStalled = vi.fn().mockReturnValue(true);
        const audio = {
            currentTime: 10,
            paused: false,
            readyState: 4,
        } as HTMLAudioElement;

        liveness.startLivenessCheck(
            { id: 1 } as never,
            () => audio,
            () => true,
            onStalled,
        );

        vi.advanceTimersByTime(15000);

        // Four stalls without progress should have fired onStalled.
        expect(onStalled).toHaveBeenCalled();

        liveness.dispose();

        vi.advanceTimersByTime(60000);

        // The timer is cleared — no further callbacks.
        expect(onStalled.mock.calls.length).toBe(1);
    });

    it('keeps the interval armed when the stall is declined', () => {
        // When handleStreamFailure declines (stale station / already
        // reconnecting) the interval must keep watching — otherwise a frozen
        // currentTime stream is never detected again.
        const onStalled = vi.fn().mockReturnValue(false);
        const audio = {
            currentTime: 10,
            paused: false,
            readyState: 4,
        } as HTMLAudioElement;

        liveness.startLivenessCheck(
            { id: 1 } as never,
            () => audio,
            () => true,
            onStalled,
        );

        vi.advanceTimersByTime(30000);

        // Declined → the interval stays armed → a further 4 stalls fire again.
        expect(onStalled.mock.calls.length).toBeGreaterThan(1);
    });
});
