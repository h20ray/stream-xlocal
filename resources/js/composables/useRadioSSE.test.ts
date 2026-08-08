import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { connectRadioSSE, SSE_CONNECT_TIMEOUT_MS } from './useRadioSSE';

class FakeEventSource {
    static instances: FakeEventSource[] = [];

    onmessage: ((event: MessageEvent) => void) | null = null;
    onerror: (() => void) | null = null;
    closed = false;

    constructor(public url: string) {
        FakeEventSource.instances.push(this);
    }

    close(): void {
        this.closed = true;
    }

    emitMessage(data: string): void {
        this.onmessage?.({ data } as MessageEvent);
    }

    emitError(): void {
        this.onerror?.();
    }
}

describe('connectRadioSSE watchdog', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        FakeEventSource.instances = [];
        vi.stubGlobal('EventSource', FakeEventSource);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('fails the connection when no message arrives within the timeout', () => {
        const onError = vi.fn();
        const cleanup = connectRadioSSE(
            'https://stream.example.test',
            'station1',
            vi.fn(),
            onError,
        );

        expect(onError).not.toHaveBeenCalled();
        expect(FakeEventSource.instances[0].closed).toBe(false);

        vi.advanceTimersByTime(SSE_CONNECT_TIMEOUT_MS);

        expect(onError).toHaveBeenCalledTimes(1);
        expect(FakeEventSource.instances[0].closed).toBe(true);

        cleanup();
    });

    it('keeps the connection alive once a message arrives', () => {
        const onError = vi.fn();
        const onMetadata = vi.fn();
        connectRadioSSE(
            'https://stream.example.test',
            'station1',
            onMetadata,
            onError,
        );

        FakeEventSource.instances[0].emitMessage(
            JSON.stringify({ connect: { time: 1000 } }),
        );

        vi.advanceTimersByTime(SSE_CONNECT_TIMEOUT_MS * 2);

        expect(onError).not.toHaveBeenCalled();
    });

    it('reports an error when the server closes the connection early', () => {
        const onError = vi.fn();
        const cleanup = connectRadioSSE(
            'https://stream.example.test',
            'station1',
            vi.fn(),
            onError,
        );

        FakeEventSource.instances[0].emitError();

        expect(onError).toHaveBeenCalledTimes(1);

        cleanup();
    });

    it('cleans up the connection and watchdog on manual close', () => {
        const onError = vi.fn();
        const cleanup = connectRadioSSE(
            'https://stream.example.test',
            'station1',
            vi.fn(),
            onError,
        );

        cleanup();

        expect(FakeEventSource.instances[0].closed).toBe(true);

        vi.advanceTimersByTime(SSE_CONNECT_TIMEOUT_MS * 2);

        expect(onError).not.toHaveBeenCalled();
    });
});
