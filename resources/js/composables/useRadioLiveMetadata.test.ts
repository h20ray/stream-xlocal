import { beforeEach, describe, expect, it, vi } from 'vitest';
import {
    connectRadioLiveMetadata,
    hasDirectRealtimeFeed,
} from './useRadioLiveMetadata';

const mocks = vi.hoisted(() => {
    const fakeChannel = { listen: vi.fn() };

    type ConnectorFn = (
        apiBaseUrl: string,
        stationIdentifier: string,
        onMetadata: (data: unknown) => void,
        onError?: () => void,
    ) => () => void;

    return {
        connectRadioWebSocket: vi.fn<ConnectorFn>(() => () => undefined),
        connectRadioSSE: vi.fn<ConnectorFn>(() => () => undefined),
        createEchoInstance: vi.fn(() => null),
        fakeEcho: {
            channel: vi.fn(() => fakeChannel),
            disconnect: vi.fn(),
        } as any,
    };
});

vi.mock('@/echo', () => ({
    createEchoInstance: mocks.createEchoInstance,
}));

vi.mock('./useRadioWebSocket', () => ({
    connectRadioWebSocket: mocks.connectRadioWebSocket,
}));

vi.mock('./useRadioSSE', () => ({
    connectRadioSSE: mocks.connectRadioSSE,
}));

describe('connectRadioLiveMetadata', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        mocks.createEchoInstance.mockReturnValue(mocks.fakeEcho);
    });

    it('auto mode prefers the station WebSocket feed for AzuraCast', () => {
        const onMetadata = vi.fn();
        const onError = vi.fn();
        const cleanup = connectRadioLiveMetadata(
            1,
            'https://stream.example.test',
            'station1',
            onMetadata,
            onError,
            'auto',
            'azuracast',
        );

        expect(mocks.connectRadioWebSocket).toHaveBeenCalledTimes(1);
        expect(mocks.connectRadioSSE).not.toHaveBeenCalled();
        expect(mocks.createEchoInstance).not.toHaveBeenCalled();

        const [baseUrl, identifier, forward] =
            mocks.connectRadioWebSocket.mock.calls[0];

        expect(baseUrl).toBe('https://stream.example.test');
        expect(identifier).toBe('station1');

        forward({
            title: 'Live',
            artist: 'Artist',
            artworkUrl: null,
            playedAt: 1,
            duration: 200,
        });
        expect(onMetadata).toHaveBeenCalledWith(
            expect.objectContaining({ title: 'Live', artist: 'Artist' }),
        );

        cleanup();
    });

    it('auto mode falls back to SSE when the station WebSocket fails', () => {
        const onError = vi.fn();
        const cleanup = connectRadioLiveMetadata(
            1,
            'https://stream.example.test',
            'station1',
            undefined,
            onError,
            'auto',
            'azuracast',
        );

        const wsErrorHandler = mocks.connectRadioWebSocket.mock.calls[0][3];

        wsErrorHandler?.();

        expect(mocks.connectRadioSSE).toHaveBeenCalledTimes(1);
        expect(onError).not.toHaveBeenCalled();

        cleanup();
    });

    it('falls back to SSE only once', () => {
        const cleanup = connectRadioLiveMetadata(
            1,
            'https://stream.example.test',
            'station1',
            undefined,
            undefined,
            'auto',
            'azuracast',
        );

        const wsErrorHandler = mocks.connectRadioWebSocket.mock.calls[0][3];

        wsErrorHandler?.();
        wsErrorHandler?.();

        expect(mocks.connectRadioSSE).toHaveBeenCalledTimes(1);

        cleanup();
    });

    it('auto mode uses the app Echo broadcast for non-AzuraCast stations', () => {
        const cleanup = connectRadioLiveMetadata(
            5,
            'https://stream.icecast.test',
            'station5',
            undefined,
            undefined,
            'auto',
            'icecast',
        );

        expect(mocks.connectRadioWebSocket).not.toHaveBeenCalled();
        expect(mocks.connectRadioSSE).not.toHaveBeenCalled();
        expect(mocks.fakeEcho.channel).toHaveBeenCalledWith(
            'stream-xlocal.radio.station.5',
        );

        cleanup();
    });

    it('reports an error when Echo is unavailable for non-AzuraCast stations', () => {
        mocks.createEchoInstance.mockReturnValue(null);

        const onError = vi.fn();
        const cleanup = connectRadioLiveMetadata(
            5,
            undefined,
            undefined,
            undefined,
            onError,
            'auto',
            'icecast',
        );

        expect(onError).toHaveBeenCalledTimes(1);

        cleanup();
    });

    it('websocket mode connects only the station WebSocket for AzuraCast', () => {
        const cleanup = connectRadioLiveMetadata(
            1,
            'https://stream.example.test',
            'station1',
            undefined,
            undefined,
            'websocket',
            'azuracast',
        );

        expect(mocks.connectRadioWebSocket).toHaveBeenCalledTimes(1);
        expect(mocks.connectRadioSSE).not.toHaveBeenCalled();

        cleanup();
    });

    it('websocket mode uses app Echo for non-AzuraCast stations', () => {
        const cleanup = connectRadioLiveMetadata(
            5,
            'https://stream.icecast.test',
            'station5',
            undefined,
            undefined,
            'websocket',
            'icecast',
        );

        expect(mocks.connectRadioWebSocket).not.toHaveBeenCalled();
        expect(mocks.fakeEcho.channel).toHaveBeenCalledTimes(1);

        cleanup();
    });

    it('sse mode connects only the station SSE feed for AzuraCast', () => {
        const cleanup = connectRadioLiveMetadata(
            1,
            'https://stream.example.test',
            'station1',
            undefined,
            undefined,
            'sse',
            'azuracast',
        );

        expect(mocks.connectRadioSSE).toHaveBeenCalledTimes(1);
        expect(mocks.connectRadioWebSocket).not.toHaveBeenCalled();

        cleanup();
    });

    it('sse mode reports an error for stations without a station feed', () => {
        const onError = vi.fn();
        const cleanup = connectRadioLiveMetadata(
            5,
            'https://stream.icecast.test',
            'station5',
            undefined,
            onError,
            'sse',
            'icecast',
        );

        expect(onError).toHaveBeenCalledTimes(1);
        expect(mocks.connectRadioSSE).not.toHaveBeenCalled();

        cleanup();
    });
});

describe('hasDirectRealtimeFeed', () => {
    it('returns true for AzuraCast stations with base URL and identifier', () => {
        expect(
            hasDirectRealtimeFeed(
                'azuracast',
                'https://stream.example.test',
                'station1',
            ),
        ).toBe(true);
    });

    it('returns false when the station identifier is missing', () => {
        expect(
            hasDirectRealtimeFeed('azuracast', 'https://prambors.live', ''),
        ).toBe(false);
    });

    it('returns false for non-AzuraCast providers', () => {
        expect(
            hasDirectRealtimeFeed(
                'icecast',
                'https://stream.example.test',
                'station1',
            ),
        ).toBe(false);
    });

    it('returns false for RadioJar even with an identifier', () => {
        expect(
            hasDirectRealtimeFeed(
                'radiojar',
                'https://x.radiojar.com',
                'station1',
            ),
        ).toBe(false);
    });
});
