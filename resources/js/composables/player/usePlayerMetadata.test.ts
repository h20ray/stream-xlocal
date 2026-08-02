import { beforeEach, describe, expect, it, vi } from 'vitest';
import { state } from './types';
import type { PlayerState, PlayerStation } from './types';
import { usePlayerMetadata } from './usePlayerMetadata';

// Avoid pulling in the Echo/SSE network layer by mocking the SSE connector.
const connectRadioSSE = vi.fn();
const disconnect = vi.fn();

vi.mock('../useRadioSSE', () => ({
    connectRadioSSE: (...args: unknown[]) => {
        connectRadioSSE(...args);

        return disconnect;
    },
}));

vi.mock('../useRadioLiveMetadata', () => ({
    connectRadioLiveMetadata: (
        _stationId: number,
        _apiBaseUrl?: string,
        _stationIdentifier?: string,
        _onMetadata?: (data: unknown) => void,
        _onError?: () => void,
        metadataMethod: 'auto' | 'websocket' | 'sse' | 'polling' = 'auto',
    ) => {
        // 'sse' path exercises the real teardown plumbing (connect + disconnect).
        if (metadataMethod === 'sse') {
            return () => {
                disconnect();
            };
        }

        // 'auto' defaults to Echo; that path is covered by playback/liveness tests.
        return () => undefined;
    },
}));

function station(): PlayerStation {
    return {
        id: 1,
        name: 'Test FM',
        streamUrl: 'https://example.test/stream.mp3',
        apiBaseUrl: 'https://example.test',
        stationIdentifier: 'test-station',
        provider: 'azuracast',
        metadataMethod: 'sse',
        logoUrl: null,
        coverUrl: null,
        cachedArtworkUrl: null,
        initialTitle: 'Song',
        initialArtist: 'Artist',
        supportsRequests: false,
        lyricsEnabled: false,
    } as PlayerStation;
}

describe('usePlayerMetadata dispose', () => {
    let metadata: ReturnType<typeof usePlayerMetadata>;

    beforeEach(() => {
        vi.clearAllMocks();
        metadata = usePlayerMetadata();
    });

    it('disconnects the SSE stream on dispose', () => {
        const st = state as PlayerState;

        metadata.startMetadata(station(), st, () => null);

        // The sse path should have opened a connection (disconnect mocked).
        expect(disconnect).not.toHaveBeenCalled();

        metadata.dispose();

        expect(disconnect).toHaveBeenCalledTimes(1);
    });

    it('is safe to call dispose() when nothing is tracking', () => {
        expect(() => metadata.dispose()).not.toThrow();
    });

    it('does not double-disconnect when disposed twice', () => {
        const st = state as PlayerState;

        metadata.startMetadata(station(), st, () => null);
        metadata.dispose();
        metadata.dispose();

        expect(disconnect).toHaveBeenCalledTimes(1);
    });
});
