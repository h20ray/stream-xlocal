import { createEchoInstance } from '@/echo';
import { connectRadioSSE } from './useRadioSSE';
import type { SSEMetadata } from './useRadioSSE';

/**
 * Subscribe to a station's Echo channel and wire TrackChanged / ListenersUpdated
 * events to onMetadata. Returns a cleanup that disconnects Echo, or null if Echo
 * is unavailable / setup threw (caller should fall back).
 *
 * onError is invoked when the underlying Reverb connection reports unavailable/failed.
 */
function connectEchoChannel(
    stationId: number,
    onMetadata: ((data: Partial<SSEMetadata>) => void) | undefined,
    onError: (() => void) | undefined,
): (() => void) | null {
    const echo = createEchoInstance();

    if (!echo) {
        return null;
    }

    const disconnect = (): void => {
        try {
            echo.disconnect();
        } catch {
            // ignore
        }
    };

    try {
        const channel = echo.channel(
            `stream-xlocal.radio.station.${stationId}`,
        );
        const pusher = (echo.connector as any)?.pusher;

        if (pusher?.connection) {
            let failureHandled = false;
            const handleFailure = () => {
                if (failureHandled) {
                    return;
                }

                failureHandled = true;
                disconnect();
                onError?.();
            };

            pusher.connection.bind('unavailable', handleFailure);
            pusher.connection.bind('failed', handleFailure);
        }

        channel.listen('.TrackChanged', (e: any) => {
            if (onMetadata && e.track) {
                const data: Partial<SSEMetadata> = {
                    title: e.track.title || '',
                    artist: e.track.artist || '',
                    artworkUrl: e.track.artwork_url || null,
                    playedAt: e.track.played_at
                        ? Math.floor(
                              new Date(e.track.played_at).getTime() / 1000,
                          )
                        : null,
                };

                if (
                    e.track.listeners_count !== undefined &&
                    e.track.listeners_count !== null &&
                    Number(e.track.listeners_count) >= 0
                ) {
                    data.listeners = Number(e.track.listeners_count);
                }

                onMetadata(data);
            }
        });

        channel.listen('.ListenersUpdated', (e: any) => {
            if (
                onMetadata &&
                e.listenersCount !== undefined &&
                e.listenersCount !== null &&
                Number(e.listenersCount) >= 0
            ) {
                onMetadata({ listeners: Number(e.listenersCount) });
            }
        });

        return disconnect;
    } catch {
        // Setup threw after a connection may have been established — tear it down
        // so we never leave a live Echo running alongside an SSE fallback.
        disconnect();

        return null;
    }
}

export function connectRadioLiveMetadata(
    stationId: number,
    apiBaseUrl?: string,
    stationIdentifier?: string,
    onMetadata?: (data: Partial<SSEMetadata>) => void,
    onError?: () => void,
    metadataMethod: 'auto' | 'websocket' | 'sse' | 'polling' = 'auto',
    provider?: string | null,
): () => void {
    const cleanups: Array<() => void> = [];
    const teardown = () => {
        cleanups.forEach((fn) => fn());
    };

    // Forced SSE-only mode (skip Echo)
    if (metadataMethod === 'sse') {
        if (apiBaseUrl && stationIdentifier) {
            cleanups.push(
                connectRadioSSE(
                    apiBaseUrl,
                    stationIdentifier,
                    (data) => onMetadata?.(data),
                    onError,
                ),
            );
        }

        return teardown;
    }

    // Forced WebSocket-only mode (error = report only, no SSE fallback).
    if (metadataMethod === 'websocket') {
        const cleanup = connectEchoChannel(stationId, onMetadata, onError);

        if (cleanup) {
            cleanups.push(cleanup);
        } else {
            onError?.();
        }

        return teardown;
    }

    // 'auto' mode: try Echo first. Running Echo and SSE simultaneously caused
    // duplicate / racing metadata updates, so SSE is only started when Echo is
    // unavailable or its setup failed.
    const echoCleanup = connectEchoChannel(stationId, onMetadata, onError);

    if (echoCleanup) {
        cleanups.push(echoCleanup);

        return teardown;
    }

    // SSE fallback — Echo unavailable / setup threw.
    // Centrifugo SSE (/api/live/nowplaying/sse) is an AzuraCast-specific protocol endpoint.
    // For non-AzuraCast providers (RadioJar, Revma, Icecast, Shoutcast, Manual), do not attempt external SSE.
    const isRadioJar =
        provider === 'radiojar' ||
        (apiBaseUrl && apiBaseUrl.includes('radiojar.com'));

    const isAzuraCast =
        !isRadioJar &&
        (provider === 'azuracast' ||
            (provider == null &&
                apiBaseUrl &&
                apiBaseUrl.includes('azuracast')));

    if (apiBaseUrl && stationIdentifier && isAzuraCast) {
        cleanups.push(
            connectRadioSSE(
                apiBaseUrl,
                stationIdentifier,
                (data) => onMetadata?.(data),
                onError,
            ),
        );
    } else {
        onError?.();
    }

    return teardown;
}
