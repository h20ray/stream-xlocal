import {
    buildCentrifugoUrl,
    CENTRIFUGO_CONNECT_TIMEOUT_MS,
    handleCentrifugoMessage,
} from './useRadioCentrifugo';
import type { LiveMetadata } from './useRadioCentrifugo';

export type { SSEMetadata, LiveMetadata } from './useRadioCentrifugo';

/** @deprecated Use CENTRIFUGO_CONNECT_TIMEOUT_MS — kept for existing imports. */
export const SSE_CONNECT_TIMEOUT_MS = CENTRIFUGO_CONNECT_TIMEOUT_MS;

/**
 * Connect directly to an AzuraCast SSE stream.
 * Parses the Centrifugo protocol (connect/pub messages) and calls onMetadata
 * with extracted song data + timing on each update.
 *
 * Returns a cleanup function — call it to close the connection.
 */
export function connectRadioSSE(
    apiBaseUrl: string,
    stationIdentifier: string,
    onMetadata: (data: LiveMetadata) => void,
    onError?: () => void,
): () => void {
    const url = buildCentrifugoUrl(apiBaseUrl, stationIdentifier, 'sse');
    const sse = new EventSource(url);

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

        sse.close();
        onError?.();
    };

    watchdog = setTimeout(() => {
        if (!receivedFirstMessage) {
            fail();
        }
    }, SSE_CONNECT_TIMEOUT_MS);

    sse.onmessage = (event: MessageEvent) => {
        receivedFirstMessage = true;

        try {
            const msg = JSON.parse(event.data);

            currentTime = handleCentrifugoMessage(
                msg,
                stationIdentifier,
                onMetadata,
                currentTime,
            );
        } catch {
            // Malformed message, skip
        }
    };

    sse.onerror = () => {
        fail();
    };

    return () => {
        closed = true;

        if (watchdog !== null) {
            clearTimeout(watchdog);
            watchdog = null;
        }

        sse.close();
    };
}
