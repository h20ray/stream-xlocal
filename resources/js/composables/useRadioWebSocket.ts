import {
    buildCentrifugoUrl,
    CENTRIFUGO_CONNECT_TIMEOUT_MS,
    handleCentrifugoMessage,
} from './useRadioCentrifugo';
import type { LiveMetadata } from './useRadioCentrifugo';

async function readMessageData(data: unknown): Promise<string> {
    if (typeof data === 'string') {
        return data;
    }

    if (data instanceof Blob) {
        return data.text();
    }

    if (data instanceof ArrayBuffer) {
        return new TextDecoder().decode(data);
    }

    if (ArrayBuffer.isView(data)) {
        return new TextDecoder().decode(data as ArrayBufferView);
    }

    return String(data);
}

/**
 * Connect directly to an AzuraCast Centrifugo WebSocket feed — the low-latency
 * realtime transport recommended by AzuraCast for now-playing updates.
 *
 * Parses the same Centrifugo protocol as the SSE connector (connect/pub
 * messages) and calls onMetadata with extracted song data + timing on each
 * update. Returns a cleanup function — call it to close the connection.
 */
export function connectRadioWebSocket(
    apiBaseUrl: string,
    stationIdentifier: string,
    onMetadata: (data: LiveMetadata) => void,
    onError?: () => void,
): () => void {
    const url = buildCentrifugoUrl(apiBaseUrl, stationIdentifier, 'websocket');
    const ws = new WebSocket(url);

    let currentTime: number | null = null;
    let receivedFirstMessage = false;
    let closed = false;
    let watchdog: ReturnType<typeof setTimeout> | null = null;

    const fail = (): void => {
        if (closed) {
            return;
        }

        closed = true;

        if (watchdog !== null) {
            clearTimeout(watchdog);
            watchdog = null;
        }

        try {
            ws.close();
        } catch {
            // Already closed
        }

        onError?.();
    };

    watchdog = setTimeout(() => {
        if (!receivedFirstMessage) {
            fail();
        }
    }, CENTRIFUGO_CONNECT_TIMEOUT_MS);

    ws.onmessage = (event: MessageEvent) => {
        receivedFirstMessage = true;

        void readMessageData(event.data)
            .then((raw) => {
                if (closed) {
                    return;
                }

                try {
                    const msg = JSON.parse(raw);

                    currentTime = handleCentrifugoMessage(
                        msg,
                        stationIdentifier,
                        onMetadata,
                        currentTime,
                    );
                } catch {
                    // Malformed message, skip
                }
            })
            .catch(() => {
                // Failed to read the frame, skip
            });
    };

    ws.onerror = () => {
        fail();
    };

    return () => {
        closed = true;

        if (watchdog !== null) {
            clearTimeout(watchdog);
            watchdog = null;
        }

        try {
            ws.close();
        } catch {
            // Already closed
        }
    };
}
