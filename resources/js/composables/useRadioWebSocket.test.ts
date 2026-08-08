import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { CENTRIFUGO_CONNECT_TIMEOUT_MS } from './useRadioCentrifugo';
import { connectRadioWebSocket } from './useRadioWebSocket';

class FakeWebSocket {
    static instances: FakeWebSocket[] = [];

    onmessage: ((event: MessageEvent) => void) | null = null;
    onerror: (() => void) | null = null;
    closed = false;

    constructor(public url: string) {
        FakeWebSocket.instances.push(this);
    }

    close(): void {
        this.closed = true;
    }

    emitMessage(data: unknown): void {
        this.onmessage?.({ data } as MessageEvent);
    }

    emitError(): void {
        this.onerror?.();
    }
}

describe('connectRadioWebSocket', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        FakeWebSocket.instances = [];
        vi.stubGlobal('WebSocket', FakeWebSocket);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('connects to the station WebSocket feed with the subscription token', () => {
        connectRadioWebSocket(
            'https://stream.example.test',
            'station1',
            vi.fn(),
        );

        const url = FakeWebSocket.instances[0].url;

        expect(url).toContain(
            'wss://stream.example.test/api/live/nowplaying/websocket',
        );
        expect(url).toContain(encodeURIComponent('station:station1'));
        expect(url).toContain(encodeURIComponent('"recover":true'));
    });

    it('delivers the initial now-playing track from the connect message', async () => {
        const onMetadata = vi.fn();
        const cleanup = connectRadioWebSocket(
            'https://stream.example.test',
            'station1',
            onMetadata,
        );

        FakeWebSocket.instances[0].emitMessage(
            JSON.stringify({
                connect: {
                    time: 1000000,
                    subs: {
                        'station:station1': {
                            publications: [
                                {
                                    data: {
                                        np: {
                                            now_playing: {
                                                song: {
                                                    title: 'First',
                                                    artist: 'Artist',
                                                    art: 'https://stream.example.test/art.jpg',
                                                },
                                                played_at: 123,
                                                duration: 200,
                                            },
                                        },
                                    },
                                },
                            ],
                        },
                    },
                },
            }),
        );

        await vi.advanceTimersByTimeAsync(0);

        expect(onMetadata).toHaveBeenCalledTimes(1);
        expect(onMetadata).toHaveBeenCalledWith({
            title: 'First',
            artist: 'Artist',
            artworkUrl: 'https://stream.example.test/art.jpg',
            playedAt: 123,
            duration: 200,
        });

        cleanup();
    });

    it('applies pub messages as instant track changes using server time', async () => {
        const onMetadata = vi.fn();
        const cleanup = connectRadioWebSocket(
            'https://stream.example.test',
            'station1',
            onMetadata,
        );

        FakeWebSocket.instances[0].emitMessage(
            JSON.stringify({ connect: { time: 2000000 } }),
        );
        await vi.advanceTimersByTimeAsync(0);

        FakeWebSocket.instances[0].emitMessage(
            JSON.stringify({
                channel: 'station:station1',
                pub: {
                    data: {
                        np: {
                            now_playing: {
                                song: { title: 'Next', artist: 'Band' },
                                elapsed: 10,
                            },
                        },
                    },
                },
            }),
        );
        await vi.advanceTimersByTimeAsync(0);

        // The empty connect message only establishes server time; the pub
        // delivers the actual track.
        expect(onMetadata).toHaveBeenCalledTimes(1);
        expect(onMetadata).toHaveBeenCalledWith(
            expect.objectContaining({ title: 'Next', artist: 'Band' }),
        );
        // elapsed-based playedAt is derived from the connect server time.
        expect(onMetadata.mock.calls[0][0].playedAt).toBe(1990);

        cleanup();
    });

    it('parses Blob frames (defensive for binary-delivering clients)', async () => {
        const onMetadata = vi.fn();
        const cleanup = connectRadioWebSocket(
            'https://stream.example.test',
            'station1',
            onMetadata,
        );

        FakeWebSocket.instances[0].emitMessage(
            new Blob([
                JSON.stringify({
                    pub: {
                        data: {
                            np: {
                                now_playing: {
                                    song: {
                                        title: 'Blob Track',
                                        artist: 'Blob Artist',
                                    },
                                },
                            },
                        },
                    },
                }),
            ]),
        );
        await vi.advanceTimersByTimeAsync(0);

        expect(onMetadata).toHaveBeenCalledTimes(1);
        expect(onMetadata).toHaveBeenCalledWith(
            expect.objectContaining({
                title: 'Blob Track',
                artist: 'Blob Artist',
            }),
        );

        cleanup();
    });

    it('fails the connection when no message arrives within the timeout', () => {
        const onError = vi.fn();
        const cleanup = connectRadioWebSocket(
            'https://stream.example.test',
            'station1',
            vi.fn(),
            onError,
        );

        expect(onError).not.toHaveBeenCalled();
        expect(FakeWebSocket.instances[0].closed).toBe(false);

        vi.advanceTimersByTime(CENTRIFUGO_CONNECT_TIMEOUT_MS);

        expect(onError).toHaveBeenCalledTimes(1);
        expect(FakeWebSocket.instances[0].closed).toBe(true);

        cleanup();
    });

    it('reports an error when the connection errors', () => {
        const onError = vi.fn();
        const cleanup = connectRadioWebSocket(
            'https://stream.example.test',
            'station1',
            vi.fn(),
            onError,
        );

        FakeWebSocket.instances[0].emitError();

        expect(onError).toHaveBeenCalledTimes(1);
        expect(FakeWebSocket.instances[0].closed).toBe(true);

        cleanup();
    });

    it('cleans up the connection and watchdog on manual close', () => {
        const onError = vi.fn();
        const cleanup = connectRadioWebSocket(
            'https://stream.example.test',
            'station1',
            vi.fn(),
            onError,
        );

        cleanup();

        expect(FakeWebSocket.instances[0].closed).toBe(true);

        vi.advanceTimersByTime(CENTRIFUGO_CONNECT_TIMEOUT_MS * 2);

        expect(onError).not.toHaveBeenCalled();
    });
});
