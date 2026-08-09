/**
 * Reads diagnostic state off a media element for the stream-proxy debug logs.
 * Returns null when no element is attached.
 */
export function getAudioDiagnostics(el: HTMLAudioElement | null) {
    if (!el) {
        return null;
    }

    let bufferAheadSec = 0;

    try {
        if (el.buffered && el.buffered.length > 0) {
            bufferAheadSec = Math.max(
                0,
                el.buffered.end(el.buffered.length - 1) - el.currentTime,
            );
        }
    } catch {
        // ignore
    }

    const networkStates = [
        'NETWORK_EMPTY',
        'NETWORK_IDLE',
        'NETWORK_LOADING',
        'NETWORK_NO_SOURCE',
    ];
    const readyStates = [
        'HAVE_NOTHING',
        'HAVE_METADATA',
        'HAVE_CURRENT_DATA',
        'HAVE_FUTURE_DATA',
        'HAVE_ENOUGH_DATA',
    ];

    return {
        currentTimeSec: Number(el.currentTime.toFixed(2)),
        bufferAheadSec: Number(bufferAheadSec.toFixed(2)),
        readyState: readyStates[el.readyState] || el.readyState,
        networkState: networkStates[el.networkState] || el.networkState,
        paused: el.paused,
        seeking: el.seeking,
    };
}

export function isStreamProxyDebug(): boolean {
    return (
        typeof import.meta !== 'undefined' &&
        import.meta.env?.VITE_DEBUG_STREAM_PROXY === 'true'
    );
}
