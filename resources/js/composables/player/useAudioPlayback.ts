import { translate } from '@/lib/i18n';
import type { PlayerState, PlayerStation } from './types';

const MAX_RETRIES = 20;

let audio: HTMLAudioElement | null = null;
let retryCount = 0;
let retryTimer: ReturnType<typeof setTimeout> | null = null;
let loadTimeout: ReturnType<typeof setTimeout> | null = null;
let isReconnecting = false;

/**
 * Cancels any in-flight hot swap (standby stream). Stops the swap timer,
 * pauses the standby element and releases its 'playing' listener so a stale
 * callback can never re-init audio after the user paused or switched stations.
 */
let cancelHotSwap: (() => void) | null = null;

function getAudioDiagnostics(el: HTMLAudioElement | null) {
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

function isStreamProxyDebug(): boolean {
    return (
        typeof import.meta !== 'undefined' &&
        import.meta.env?.VITE_DEBUG_STREAM_PROXY === 'true'
    );
}

export function useAudioPlayback() {
    function getAudio(): HTMLAudioElement | null {
        return audio;
    }

    function getIsReconnecting(): boolean {
        return isReconnecting;
    }

    function clearLoadTimeout(): void {
        if (loadTimeout !== null) {
            clearTimeout(loadTimeout);
            loadTimeout = null;
        }
    }

    function clearRetry(
        stopLiveness?: () => void,
        preserveRetryCount = false,
    ): void {
        if (retryTimer !== null) {
            clearTimeout(retryTimer);
            retryTimer = null;
        }

        cancelHotSwap?.();
        cancelHotSwap = null;

        if (!preserveRetryCount) {
            retryCount = 0;
        }

        isReconnecting = false;
        stopLiveness?.();
    }

    function destroyAudio(): void {
        clearLoadTimeout();
        cancelHotSwap?.();
        cancelHotSwap = null;

        if (audio) {
            try {
                (audio as any).__beforeUnloadCleanup?.();
                (audio as any).__playerCleanup?.();
                audio.pause();
                audio.src = '';
                audio.load();
            } catch {
                // Ignore cleanup errors
            }

            audio = null;
        }
    }

    function attemptHotSwap(
        station: PlayerStation,
        state: PlayerState,
        stopLiveness: () => void,
        startLiveness?: (station: PlayerStation) => void,
    ): boolean {
        if (!audio || isReconnecting) {
            return false;
        }

        isReconnecting = true;
        state.isLoading = true;

        let streamUrl = station.streamUrl;

        try {
            const baseOrigin =
                typeof window !== 'undefined'
                    ? window.location.origin
                    : 'http://localhost';
            const url = new URL(streamUrl, baseOrigin);

            url.searchParams.set('_t', Date.now().toString());
            streamUrl = url.toString();
        } catch {
            // Fallback
        }

        const standbyAudio = new Audio();
        let swapTimer: ReturnType<typeof setTimeout> | null = null;
        let settled = false;

        const cleanupStandby = (): void => {
            if (swapTimer) {
                clearTimeout(swapTimer);
                swapTimer = null;
            }

            standbyAudio.removeEventListener('playing', onPlaying);

            try {
                standbyAudio.pause();
                standbyAudio.src = '';
                standbyAudio.load();
            } catch {
                // Ignore cleanup errors
            }
        };

        const finalize = (): void => {
            settled = true;
            cancelHotSwap = null;
            cleanupStandby();
            isReconnecting = false;
        };

        // Fall back to a normal reconnect when the standby stream does not
        // reach 'playing' within 5s. Fires after play() rejects (AbortError)
        // too, so a genuinely dead standby only ever reconnects once.
        const reconnectAfterTimeout = (): void => {
            swapTimer = null;
            finalize();
            initAudio(station, state, stopLiveness, startLiveness);
        };

        const onPlaying = (): void => {
            if (swapTimer) {
                clearTimeout(swapTimer);
                swapTimer = null;
            }

            if (settled || !state.station || state.station.id !== station.id) {
                // User paused/switched away while the standby was buffering.
                // Abandon the swap entirely so nothing reconnects it later.
                settled = true;
                isReconnecting = false;
                cleanupStandby();

                return;
            }

            const oldAudio = audio;
            audio = standbyAudio;
            cancelHotSwap = null;

            if (oldAudio) {
                try {
                    (oldAudio as any).__beforeUnloadCleanup?.();
                    (oldAudio as any).__playerCleanup?.();
                    oldAudio.pause();
                    oldAudio.src = '';
                    oldAudio.load();
                } catch {
                    // Ignore cleanup errors
                }
            }

            // Re-init in place with the already-playing standby element. This
            // re-attaches the stream listeners. The standby is already playing
            // so initAudio's own 'playing' event will not fire again — reset
            // the retry budget here and restart liveness tracking explicitly.
            settled = true;
            retryCount = 0;
            initAudio(
                station,
                state,
                stopLiveness,
                startLiveness,
                standbyAudio,
            );

            if (startLiveness && state.station?.id === station.id) {
                startLiveness(station);
            }
        };

        standbyAudio.addEventListener('playing', onPlaying, { once: true });
        standbyAudio.volume = state.isMuted
            ? 0
            : state.volume * (state.isDucked ? 0.05 : 1);
        standbyAudio.src = streamUrl;
        standbyAudio.load();

        swapTimer = setTimeout(reconnectAfterTimeout, 5000);

        standbyAudio.play().catch(() => {
            if (!settled) {
                reconnectAfterTimeout();
            }
        });

        // Registered last so it runs before any other timeout/teardown path.
        // Marks the swap settled so a still-pending play() rejection cannot
        // reconnect a stream the user already paused or switched away from.
        cancelHotSwap = (): void => {
            if (!settled) {
                settled = true;
                cleanupStandby();
                isReconnecting = false;
            }
        };

        return true;
    }

    function handleStreamFailure(
        station: PlayerStation,
        state: PlayerState,
        stopLiveness: () => void,
        startLiveness?: (station: PlayerStation) => void,
    ): void {
        // Guard against a failure fired for a station the user has already
        // switched away from (stale play()/error from the previous stream).
        if (
            !state.station ||
            state.station.id !== station.id ||
            isReconnecting
        ) {
            return;
        }

        // Every recovery attempt — hot swap or delayed retry — draws from the
        // same budget so a permanently-dead stream still surfaces a hard error
        // instead of hot-swapping forever. A successful 'playing' event resets
        // the counter (see initAudio.onPlaying).
        if (retryCount >= MAX_RETRIES) {
            state.error = translate('player.error');
            state.isPlaying = false;
            state.isLoading = false;

            destroyAudio();
            clearRetry(stopLiveness);

            return;
        }

        retryCount++;

        if (state.isPlaying && audio) {
            if (attemptHotSwap(station, state, stopLiveness, startLiveness)) {
                return;
            }
        }

        stopLiveness();

        isReconnecting = true;
        state.isLoading = true;
        state.isPlaying = true;
        state.error = translate('player.reconnecting');

        const delay = Math.min(Math.pow(2, retryCount - 1) * 1000, 30000);

        if (retryTimer !== null) {
            clearTimeout(retryTimer);
            retryTimer = null;
        }

        retryTimer = setTimeout(() => {
            retryTimer = null;

            if (
                state.station &&
                state.station.id === station.id &&
                isReconnecting
            ) {
                initAudio(station, state, stopLiveness, startLiveness);
            }
        }, delay);
    }

    function applyVolume(state: PlayerState): void {
        if (!audio) {
            return;
        }

        audio.volume = state.isMuted
            ? 0
            : state.volume * (state.isDucked ? 0.05 : 1);
    }

    function initAudio(
        station: PlayerStation,
        state: PlayerState,
        stopLiveness: () => void,
        startLiveness?: (station: PlayerStation) => void,
        existingAudio?: HTMLAudioElement,
    ): void {
        // Cancel ongoing retries and load timeouts from previous stream.
        // The retry budget survives a reconnect so a dead stream still reaches
        // MAX_RETRIES and surfaces a hard error; only a successful 'playing'
        // event resets the counter.
        clearRetry(stopLiveness, true);

        if (existingAudio) {
            audio = existingAudio;
        } else {
            destroyAudio();
            audio = new Audio();
        }

        let streamUrl = station.streamUrl;

        try {
            const baseOrigin =
                typeof window !== 'undefined'
                    ? window.location.origin
                    : 'http://localhost';
            const url = new URL(streamUrl, baseOrigin);

            url.searchParams.set('_t', Date.now().toString());
            streamUrl = url.toString();
        } catch {
            // Fallback
        }

        const isProxied = streamUrl.includes('/live-stream');

        if (isStreamProxyDebug()) {
            console.group(`[StreamProxy Log] Playing Station: ${station.name}`);
            console.info(`[StreamProxy Log] Station & Stream Details:`, {
                stationId: station.id,
                stationSlug: station.slug,
                stationName: station.name,
                isProxiedStream: isProxied,
                playbackUrl: streamUrl,
                rawStationStreamUrl: station.streamUrl,
                provider: station.provider || 'custom/manual',
            });
            console.groupEnd();
        }

        audio.src = streamUrl;
        audio.load();
        applyVolume(state);

        const startLoadTimeout = (): void => {
            clearLoadTimeout();
            loadTimeout = setTimeout(() => {
                loadTimeout = null;

                if (state.isLoading || !state.isPlaying) {
                    if (isStreamProxyDebug()) {
                        console.warn(
                            `[StreamProxy Log] Stream load timed out after 10s:`,
                            {
                                stationId: station.id,
                                stationName: station.name,
                                playbackUrl: streamUrl,
                                diagnostics: getAudioDiagnostics(audio),
                            },
                        );
                    }

                    handleStreamFailure(
                        station,
                        state,
                        stopLiveness,
                        startLiveness,
                    );
                }
            }, 10000);
        };

        let initialPlayLogged = false;
        let lastWaitingTimestamp: number | null = null;

        const onPlaying = (): void => {
            clearLoadTimeout();
            state.isPlaying = true;
            state.isLoading = false;
            state.error = null;
            retryCount = 0;
            isReconnecting = false;

            const stallDurationMs = lastWaitingTimestamp
                ? Math.round(performance.now() - lastWaitingTimestamp)
                : null;
            lastWaitingTimestamp = null;

            if (isStreamProxyDebug()) {
                if (!initialPlayLogged) {
                    initialPlayLogged = true;
                    console.log(
                        `[StreamProxy Advanced Debug] HTML5 'playing' event (initial start):`,
                        {
                            stationId: station.id,
                            stationName: station.name,
                            activeSrc: audio?.src,
                            diagnostics: getAudioDiagnostics(audio),
                        },
                    );
                } else {
                    console.log(
                        `[StreamProxy Advanced Debug] HTML5 'playing' event (resumed after ${stallDurationMs ?? 0}ms stall):`,
                        {
                            stationId: station.id,
                            stationName: station.name,
                            stallDurationMs,
                            diagnostics: getAudioDiagnostics(audio),
                        },
                    );
                }
            }

            if (startLiveness && state.station) {
                startLiveness(state.station);
            }
        };

        const onWaiting = (): void => {
            state.isLoading = true;
            lastWaitingTimestamp = performance.now();

            if (isStreamProxyDebug()) {
                console.warn(
                    `[StreamProxy Advanced Debug] HTML5 'waiting' event (audio stalled / buffer empty):`,
                    {
                        stationId: station.id,
                        stationName: station.name,
                        diagnostics: getAudioDiagnostics(audio),
                    },
                );
            }
        };

        const onStalled = (): void => {
            if (isStreamProxyDebug()) {
                console.warn(
                    `[StreamProxy Advanced Debug] HTML5 'stalled' event (browser not receiving data):`,
                    {
                        stationId: station.id,
                        stationName: station.name,
                        diagnostics: getAudioDiagnostics(audio),
                    },
                );
            }
        };

        const onSuspend = (): void => {
            // HTML5 'suspend' fires whenever the browser's audio buffer is full and it intentionally
            // pauses network fetching. This is normal healthy browser behavior when playing smoothly.
        };

        const onError = (): void => {
            clearLoadTimeout();

            if (isStreamProxyDebug()) {
                console.error(
                    `[StreamProxy Advanced Debug] ❌ Audio playback error:`,
                    {
                        stationId: station.id,
                        stationName: station.name,
                        activeSrc: audio?.src,
                        diagnostics: getAudioDiagnostics(audio),
                        error: audio?.error
                            ? {
                                  code: audio.error.code,
                                  message: audio.error.message,
                              }
                            : 'Unknown HTML5 Audio Error',
                    },
                );
            }

            handleStreamFailure(station, state, stopLiveness, startLiveness);
        };

        audio.addEventListener('playing', onPlaying);
        audio.addEventListener('waiting', onWaiting);
        audio.addEventListener('stalled', onStalled);
        audio.addEventListener('suspend', onSuspend);
        audio.addEventListener('error', onError);

        (audio as any).__playerCleanup = (): void => {
            if (audio) {
                audio.removeEventListener('playing', onPlaying);
                audio.removeEventListener('waiting', onWaiting);
                audio.removeEventListener('stalled', onStalled);
                audio.removeEventListener('suspend', onSuspend);
                audio.removeEventListener('error', onError);
            }

            clearLoadTimeout();
        };

        const onBeforeUnload = (): void => {
            (audio as any).__playerCleanup?.();
        };

        if (typeof window !== 'undefined') {
            window.addEventListener('beforeunload', onBeforeUnload);
            (audio as any).__beforeUnloadCleanup = (): void => {
                window.removeEventListener('beforeunload', onBeforeUnload);
            };
        }

        startLoadTimeout();

        audio.play().catch((err: unknown) => {
            // pause()/destroyAudio() abort a still-pending play() → AbortError.
            // That is an intentional stop, not a stream failure; ignore it.
            if (err instanceof DOMException && err.name === 'AbortError') {
                return;
            }

            if (isStreamProxyDebug()) {
                console.warn(
                    `[StreamProxy Log] ⚠️ audio.play() promise rejected:`,
                    err,
                );
            }

            clearLoadTimeout();
            handleStreamFailure(station, state, stopLiveness, startLiveness);
        });
    }

    function pausePlayback(
        state: PlayerState,
        stopLiveness?: () => void,
    ): void {
        clearRetry(stopLiveness);
        destroyAudio();
        state.isPlaying = false;
    }

    function stopPlayback(state: PlayerState, stopLiveness?: () => void): void {
        clearRetry(stopLiveness);
        destroyAudio();
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
    }

    function resumePlayback(
        state: PlayerState,
        stopLiveness: () => void,
        startLiveness?: (station: PlayerStation) => void,
        playStationFallback?: (station: PlayerStation) => void,
    ): void {
        clearRetry(stopLiveness);

        if (audio) {
            state.isLoading = true;
            audio
                .play()
                .then(() => {
                    if (state.station && startLiveness) {
                        startLiveness(state.station);
                    }
                })
                .catch(() => {
                    if (state.station) {
                        handleStreamFailure(
                            state.station,
                            state,
                            stopLiveness,
                            startLiveness,
                        );
                    }
                });
        } else if (state.station && playStationFallback) {
            playStationFallback(state.station);
        }
    }

    function setVolume(v: number, state: PlayerState): void {
        state.volume = Math.max(0, Math.min(1, v));

        applyVolume(state);
    }

    function toggleMute(state: PlayerState): void {
        state.isMuted = !state.isMuted;

        applyVolume(state);
    }

    /** Duck the radio stream while external audio (e.g. track preview) plays. */
    function duck(state: PlayerState): void {
        state.isDucked = true;

        applyVolume(state);
    }

    /** Restore the radio stream's volume after external audio stops. */
    function unDuck(state: PlayerState): void {
        state.isDucked = false;

        applyVolume(state);
    }

    /** Stop the stream and release every timer/listener held by this composable. */
    function dispose(): void {
        clearRetry();
        destroyAudio();
    }

    /** Test/debug helper: whether a retry is scheduled. */
    function getRetryTimer(): boolean {
        return retryTimer !== null;
    }

    /** Test/debug helper: whether a load timeout is pending. */
    function getLoadTimeout(): boolean {
        return loadTimeout !== null;
    }

    return {
        getAudio,
        getIsReconnecting,
        applyVolume,
        initAudio,
        handleStreamFailure,
        clearRetry,
        destroyAudio,
        pausePlayback,
        stopPlayback,
        resumePlayback,
        setVolume,
        toggleMute,
        duck,
        unDuck,
        dispose,
        getRetryTimer,
        getLoadTimeout,
    };
}
