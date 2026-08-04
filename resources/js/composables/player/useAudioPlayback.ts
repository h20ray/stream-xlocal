import { translate } from '@/lib/i18n';
import type { PlayerState, PlayerStation } from './types';

const MAX_RETRIES = 20;

let audio: HTMLAudioElement | null = null;
let retryCount = 0;
let retryTimer: ReturnType<typeof setTimeout> | null = null;
let loadTimeout: ReturnType<typeof setTimeout> | null = null;
let isReconnecting = false;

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

    function clearRetry(stopLiveness?: () => void): void {
        if (retryTimer !== null) {
            clearTimeout(retryTimer);
            retryTimer = null;
        }

        retryCount = 0;
        isReconnecting = false;
        stopLiveness?.();
    }

    function destroyAudio(): void {
        clearLoadTimeout();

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

    function handleStreamFailure(
        station: PlayerStation,
        state: PlayerState,
        stopLiveness: () => void,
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

        stopLiveness();

        if (retryCount >= MAX_RETRIES) {
            state.error = translate('player.error');
            state.isPlaying = false;
            state.isLoading = false;

            destroyAudio();
            clearRetry(stopLiveness);

            return;
        }

        isReconnecting = true;
        state.isLoading = true;
        state.isPlaying = true;
        state.error = translate('player.reconnecting');
        retryCount++;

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
                isReconnecting = false;
                initAudio(station, state, stopLiveness);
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
    ): void {
        // Cancel ongoing retries and load timeouts from previous stream
        clearRetry(stopLiveness);
        destroyAudio();

        audio = new Audio();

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

        audio.src = streamUrl;
        audio.load();
        applyVolume(state);

        const startLoadTimeout = (): void => {
            clearLoadTimeout();
            loadTimeout = setTimeout(() => {
                loadTimeout = null;

                if (state.isLoading || !state.isPlaying) {
                    handleStreamFailure(station, state, stopLiveness);
                }
            }, 10000);
        };

        const onPlaying = (): void => {
            clearLoadTimeout();
            state.isPlaying = true;
            state.isLoading = false;
            state.error = null;
            retryCount = 0;
            isReconnecting = false;

            if (startLiveness && state.station) {
                startLiveness(state.station);
            }
        };

        const onWaiting = (): void => {
            state.isLoading = true;
        };

        const onError = (): void => {
            clearLoadTimeout();
            handleStreamFailure(station, state, stopLiveness);
        };

        audio.addEventListener('playing', onPlaying);
        audio.addEventListener('waiting', onWaiting);
        audio.addEventListener('error', onError);

        (audio as any).__playerCleanup = (): void => {
            if (audio) {
                audio.removeEventListener('playing', onPlaying);
                audio.removeEventListener('waiting', onWaiting);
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

            clearLoadTimeout();
            handleStreamFailure(station, state, stopLiveness);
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
                        handleStreamFailure(state.station, state, stopLiveness);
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
