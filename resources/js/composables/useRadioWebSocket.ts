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

    let ws: WebSocket;

    try {
        ws = new WebSocket(url);
    } catch {
        // A malformed/DB-sourced apiBaseUrl can produce a non-ws: URL and the
        // constructor throws synchronously. Report the failure so the caller
        // falls back to SSE/Echo instead of crashing station play().
        onError?.();

        return () => {};
    }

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

    // A server may close the socket without ever firing an error event (idle
    // timeout, server restart, network half-close). The watchdog only covers the
    // initial connect window, so a mid-stream close must also trip onError or
    // the dead connection is never detected. `onclose` always fires after
    // `onerror`, so fail() is idempotent via the `closed` guard.
    ws.onclose = () => {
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
