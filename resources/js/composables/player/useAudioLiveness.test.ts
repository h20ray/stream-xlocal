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

    it('stops the liveness interval on dispose', () => {
        const onStalled = vi.fn();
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
        expect(onStalled.mock.calls.length).toBeLessThanOrEqual(1);
    });
});
