import { createEchoInstance } from '@/echo';
import { isAppDebugEnv } from '@/lib/appEnv';
import { connectRadioSSE } from './useRadioSSE';
import type { SSEMetadata } from './useRadioSSE';
import { connectRadioWebSocket } from './useRadioWebSocket';

const DEBUG_TAG = '[radio-metadata]';

function debugLog(...args: unknown[]): void {
    if (isAppDebugEnv()) {
        console.info(DEBUG_TAG, ...args);
    }
}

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

    const pusher = (echo.connector as any)?.pusher;

    // Track every listener bound so teardown can unbind exactly what this
    // subscription registered. Bare echo.disconnect() severs the shared socket
    // (other channels die with it) and leaks the closures — they accumulate
    // per station switch / retry.
    let channel: any = null;
    let handleFailure: (() => void) | null = null;
    let onUnavailable: (() => void) | null = null;
    let onFailed: (() => void) | null = null;

    const disconnect = (): void => {
        try {
            if (channel) {
                channel.unbind('.TrackChanged');
                channel.unbind('.ListenersUpdated');
                echo.leaveChannel(channel.name);
            }

            if (pusher?.connection && handleFailure) {
                pusher.connection.unbind('unavailable', handleFailure);
                pusher.connection.unbind('failed', handleFailure);
                handleFailure = null;
            }

            echo.disconnect();
        } catch {
            // ignore
        }
    };

    try {
        channel = echo.channel(`stream-xlocal.radio.station.${stationId}`);

        if (pusher?.connection) {
            let failureHandled = false;

            handleFailure = () => {
                if (failureHandled) {
                    return;
                }

                failureHandled = true;
                disconnect();
                onError?.();
            };

            // Reverb reports a dead socket as a connection-level `unavailable` /
            // `failed` event. Bind from the connection object the same way the
            // channel did so we observe the shared socket's lifecycle.
            onUnavailable = handleFailure;
            onFailed = handleFailure;

            pusher.connection.bind('unavailable', onUnavailable);
            pusher.connection.bind('failed', onFailed);
        }

        const onTrackChanged = (e: any): void => {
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
        };

        const onListenersUpdated = (e: any): void => {
            if (
                onMetadata &&
                e.listenersCount !== undefined &&
                e.listenersCount !== null &&
                Number(e.listenersCount) >= 0
            ) {
                onMetadata({ listeners: Number(e.listenersCount) });
            }
        };

        channel.listen('.TrackChanged', onTrackChanged);
        channel.listen('.ListenersUpdated', onListenersUpdated);

        return disconnect;
    } catch {
        // Setup threw after a connection may have been established — tear it down
        // so we never leave a live Echo running alongside a station feed.
        disconnect();

        return null;
    }
}

function isAzuraCastStation(
    provider?: string | null,
    apiBaseUrl?: string,
): boolean {
    if (
        provider === 'radiojar' ||
        (apiBaseUrl && apiBaseUrl.includes('radiojar.com'))
    ) {
        return false;
    }

    if (provider === 'azuracast') {
        return true;
    }

    if (provider != null || !apiBaseUrl) {
        return false;
    }

    return apiBaseUrl.includes('azuracast');
}

/**
 * Whether the station has a reachable station-side realtime feed (AzuraCast
 * Centrifugo WebSocket/SSE). Requires an AzuraCast provider AND both the API
 * base URL and the station shortcode. Stations without one can only receive
 * realtime updates through the app's Echo broadcast (backend harvester).
 */
export function hasDirectRealtimeFeed(
    provider?: string | null,
    apiBaseUrl?: string,
    stationIdentifier?: string,
): boolean {
    return (
        isAzuraCastStation(provider, apiBaseUrl) &&
        Boolean(apiBaseUrl?.trim() && stationIdentifier?.trim())
    );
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

    const isAzuraCast = isAzuraCastStation(provider, apiBaseUrl);
    const baseUrl = apiBaseUrl ?? '';
    const identifier = stationIdentifier ?? '';
    const canDirectConnect = Boolean(baseUrl && identifier);
    const forward = (data: SSEMetadata) => onMetadata?.(data);

    // Forced SSE-only mode (station feed).
    if (metadataMethod === 'sse') {
        if (canDirectConnect && isAzuraCast) {
            debugLog('mode=sse → AzuraCast SSE feed', {
                stationId,
                apiBaseUrl: baseUrl,
                stationIdentifier: identifier,
            });

            cleanups.push(
                connectRadioSSE(baseUrl, identifier, forward, onError),
            );
        } else {
            debugLog('mode=sse → unavailable (no AzuraCast feed)', {
                stationId,
                isAzuraCast,
                canDirectConnect,
            });
            onError?.();
        }

        return teardown;
    }

    // Forced WebSocket-only mode (station feed for AzuraCast, app Echo
    // otherwise — error = report only, no fallback).
    if (metadataMethod === 'websocket') {
        if (canDirectConnect && isAzuraCast) {
            debugLog('mode=websocket → AzuraCast WebSocket feed', {
                stationId,
                apiBaseUrl: baseUrl,
                stationIdentifier: identifier,
            });

            cleanups.push(
                connectRadioWebSocket(baseUrl, identifier, forward, onError),
            );
        } else {
            debugLog(
                'mode=websocket → app Echo broadcast (no AzuraCast feed)',
                {
                    stationId,
                    isAzuraCast,
                    canDirectConnect,
                },
            );

            const cleanup = connectEchoChannel(stationId, onMetadata, onError);

            if (cleanup) {
                cleanups.push(cleanup);
            } else {
                onError?.();
            }
        }

        return teardown;
    }

    // 'auto' mode. For AzuraCast stations the station's own Centrifugo feed is
    // the source of truth: it pushes track changes the instant they happen,
    // with no dependency on our backend harvest/broadcast pipeline. Connect to
    // the WebSocket feed first and fall back to SSE if it is unavailable.
    // Running two real-time sources simultaneously caused duplicate / racing
    // metadata updates, so only one connection is active at a time.
    if (canDirectConnect && isAzuraCast) {
        let fellBackToSSE = false;

        debugLog(
            'mode=auto → AzuraCast station feed (WebSocket, SSE fallback)',
            {
                stationId,
                apiBaseUrl: baseUrl,
                stationIdentifier: identifier,
            },
        );

        cleanups.push(
            connectRadioWebSocket(baseUrl, identifier, forward, () => {
                if (fellBackToSSE) {
                    return;
                }

                fellBackToSSE = true;
                debugLog('WebSocket unavailable → falling back to SSE', {
                    stationId,
                });

                cleanups.push(
                    connectRadioSSE(baseUrl, identifier, forward, onError),
                );
            }),
        );

        return teardown;
    }

    // Non-AzuraCast stations have no station-side realtime feed — use the app
    // Echo broadcast (fed by the backend metadata pipeline).
    debugLog('mode=auto → app Echo broadcast (no direct station feed)', {
        stationId,
        provider: provider ?? null,
        apiBaseUrl: baseUrl || null,
        stationIdentifier: identifier || null,
        isAzuraCast,
    });

    const echoCleanup = connectEchoChannel(stationId, onMetadata, onError);

    if (echoCleanup) {
        cleanups.push(echoCleanup);
    } else {
        debugLog('Echo unavailable → reporting error', { stationId });
        onError?.();
    }

    return teardown;
}
