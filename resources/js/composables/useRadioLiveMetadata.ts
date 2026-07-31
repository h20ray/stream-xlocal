import { createEchoInstance } from '@/echo';
import { connectRadioSSE  } from './useRadioSSE';
import type {SSEMetadata} from './useRadioSSE';

export function connectRadioLiveMetadata(
    stationId: number,
    apiBaseUrl?: string,
    stationIdentifier?: string,
    onMetadata?: (data: Partial<SSEMetadata>) => void,
    onError?: () => void,
    metadataMethod: 'auto' | 'websocket' | 'sse' | 'polling' = 'auto',
): () => void {
    const cleanups: Array<() => void> = [];

    // Forced SSE-only mode (skip Echo)
    if (metadataMethod === 'sse') {
        if (apiBaseUrl && stationIdentifier) {
            const sseCleanup = connectRadioSSE(
                apiBaseUrl,
                stationIdentifier,
                (data) => {
 onMetadata?.(data); 
},
                onError,
            );
            cleanups.push(sseCleanup);
        }

        return () => {
 cleanups.forEach((fn) => fn()); 
};
    }

    // Forced WebSocket-only mode (skip SSE fallback, error = report only)
    if (metadataMethod === 'websocket') {
        const echo = createEchoInstance();

        if (echo) {
            try {
                const channel = echo.channel(`stream-xlocal.radio.station.${stationId}`);
                const pusher = (echo.connector as any)?.pusher;

                if (pusher?.connection) {
                    const handleFailure = () => {
 try {
 echo.disconnect(); 
} catch {}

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
                            playedAt: e.track.played_at ? Math.floor(new Date(e.track.played_at).getTime() / 1000) : null,
                        };

                        if (e.track.listeners_count !== undefined && e.track.listeners_count !== null && Number(e.track.listeners_count) >= 0) {
                            data.listeners = Number(e.track.listeners_count);
                        }

                        onMetadata(data);
                    }
                });
                channel.listen('.ListenersUpdated', (e: any) => {
                    if (onMetadata && e.listenersCount !== undefined && e.listenersCount !== null && Number(e.listenersCount) >= 0) {
                        onMetadata({ listeners: Number(e.listenersCount) });
                    }
                });
                cleanups.push(() => {
 try {
 echo.disconnect(); 
} catch {} 
});
            } catch {
                onError?.();
            }
        } else {
            onError?.();
        }

        return () => {
 cleanups.forEach((fn) => fn()); 
};
    }

    // 'auto' mode continues below (existing Echo → SSE logic)

    // 1. Try Laravel Echo WebSocket connection first.
    // If Echo connects successfully we skip SSE entirely — running both
    // simultaneously caused duplicate / racing metadata updates that left
    // the player "stuck" on the previous track.
    const echo = createEchoInstance();

    if (echo) {
        try {
            const channelName = `stream-xlocal.radio.station.${stationId}`;
            const channel = echo.channel(channelName);

            // Bind connection state failure handler to disconnect cleanly if Reverb is unreachable
            const pusher = (echo.connector as any)?.pusher;

            if (pusher?.connection) {
                let failureHandled = false;
                const handleFailure = () => {
                    if (failureHandled) {
                        return;
                    }

                    failureHandled = true;

                    try {
                        echo.disconnect();
                    } catch {
                        // ignore
                    }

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
                        playedAt: e.track.played_at ? Math.floor(new Date(e.track.played_at).getTime() / 1000) : null,
                    };

                    if (e.track.listeners_count !== undefined && e.track.listeners_count !== null && Number(e.track.listeners_count) >= 0) {
                        data.listeners = Number(e.track.listeners_count);
                    }

                    onMetadata(data);
                }
            });

            channel.listen('.ListenersUpdated', (e: any) => {
                if (onMetadata && e.listenersCount !== undefined && e.listenersCount !== null && Number(e.listenersCount) >= 0) {
                    onMetadata({
                        listeners: Number(e.listenersCount),
                    });
                }
            });

            cleanups.push(() => {
                try {
                    echo.disconnect();
                } catch {
                    // ignore
                }
            });

            // Echo is live — return now so SSE is never started alongside it.
            return () => {
                cleanups.forEach((fn) => fn());
            };
        } catch {
            // Echo setup threw synchronously — fall through to SSE below.
        }
    }

    // 2. SSE fallback — only reached when Reverb credentials are absent or
    //    Echo threw during channel setup.
    if (apiBaseUrl && stationIdentifier) {
        const sseCleanup = connectRadioSSE(
            apiBaseUrl,
            stationIdentifier,
            (data) => {
                if (onMetadata) {
                    onMetadata(data);
                }
            },
            onError,
        );
        cleanups.push(sseCleanup);
    }

    return () => {
        cleanups.forEach((fn) => fn());
    };
}
