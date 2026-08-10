import type { PlayerStation } from './types';

export function useAudioLiveness() {
    let livenessTimer: ReturnType<typeof setInterval> | null = null;
    let lastPlayTime = 0;
    let stalledCount = 0;

    let onlineListener: (() => void) | null = null;
    let offlineListener: (() => void) | null = null;
    let connectionListener: (() => void) | null = null;
    let visibilityListener: (() => void) | null = null;
    let focusListener: (() => void) | null = null;

    function stopLivenessCheck(): void {
        if (livenessTimer !== null) {
            clearInterval(livenessTimer);
            livenessTimer = null;
        }

        stalledCount = 0;
        lastPlayTime = 0;
    }

    function startLivenessCheck(
        station: PlayerStation | null,
        getAudio: () => HTMLAudioElement | null,
        getIsPlaying: () => boolean,
        onStalled: (station: PlayerStation) => boolean,
    ): void {
        stopLivenessCheck();

        if (!station) {
            return;
        }

        const audio = getAudio();

        lastPlayTime = audio ? audio.currentTime : 0;
        stalledCount = 0;

        livenessTimer = setInterval(() => {
            const currentAudio = getAudio();

            if (!currentAudio || !getIsPlaying()) {
                return;
            }

            // On mobile Chrome / PWA, if audio is unexpectedly paused or stuck while
            // state.isPlaying is true, count it as a stall episode so recovery can fire.
            const isPausedOrNotReady =
                currentAudio.paused || currentAudio.readyState < 2;

            const current = currentAudio.currentTime;

            if (isPausedOrNotReady || Math.abs(current - lastPlayTime) < 0.05) {
                stalledCount++;

                if (stalledCount >= 4) {
                    // Stop the interval only when the caller actually accepted
                    // the failure (scheduled a recovery). If handleStreamFailure
                    // declined — stale station or already reconnecting — the
                    // interval must keep watching, otherwise a frozen
                    // currentTime stream would never be detected again.
                    const accepted = onStalled(station);

                    if (accepted) {
                        stopLivenessCheck();
                    } else {
                        stalledCount = 0;
                    }
                }
            } else {
                stalledCount = 0;
                lastPlayTime = current;
            }
        }, 3000);
    }

    function setupNetworkListeners(
        onOnline: () => void,
        onOffline: () => void,
        onNetworkOrVisibilityChange?: () => void,
    ): void {
        cleanupNetworkListeners();

        if (typeof window === 'undefined') {
            return;
        }

        onlineListener = onOnline;
        offlineListener = onOffline;

        const handleReconnectedOrChanged = (): void => {
            if (onNetworkOrVisibilityChange) {
                onNetworkOrVisibilityChange();
            } else {
                onOnline();
            }
        };

        visibilityListener = (): void => {
            if (
                typeof document !== 'undefined' &&
                document.visibilityState === 'visible'
            ) {
                handleReconnectedOrChanged();
            }
        };

        focusListener = (): void => {
            handleReconnectedOrChanged();
        };

        connectionListener = (): void => {
            handleReconnectedOrChanged();
        };

        window.addEventListener('online', onlineListener);
        window.addEventListener('offline', offlineListener);

        if (typeof document !== 'undefined') {
            document.addEventListener('visibilitychange', visibilityListener);
        }

        window.addEventListener('focus', focusListener);

        const nav = navigator as unknown as {
            connection?: EventTarget;
            mozConnection?: EventTarget;
            webkitConnection?: EventTarget;
        };
        const conn =
            nav.connection || nav.mozConnection || nav.webkitConnection;

        if (conn && typeof conn.addEventListener === 'function') {
            conn.addEventListener('change', connectionListener);
        }
    }

    function cleanupNetworkListeners(): void {
        if (typeof window === 'undefined') {
            return;
        }

        if (onlineListener) {
            window.removeEventListener('online', onlineListener);
            onlineListener = null;
        }

        if (offlineListener) {
            window.removeEventListener('offline', offlineListener);
            offlineListener = null;
        }

        if (visibilityListener && typeof document !== 'undefined') {
            document.removeEventListener(
                'visibilitychange',
                visibilityListener,
            );
            visibilityListener = null;
        }

        if (focusListener) {
            window.removeEventListener('focus', focusListener);
            focusListener = null;
        }

        if (connectionListener) {
            const nav = navigator as unknown as {
                connection?: EventTarget & {
                    removeEventListener?: (
                        type: string,
                        fn: EventListenerOrEventListenerObject,
                    ) => void;
                };
                mozConnection?: EventTarget & {
                    removeEventListener?: (
                        type: string,
                        fn: EventListenerOrEventListenerObject,
                    ) => void;
                };
                webkitConnection?: EventTarget & {
                    removeEventListener?: (
                        type: string,
                        fn: EventListenerOrEventListenerObject,
                    ) => void;
                };
            };
            const conn =
                nav.connection || nav.mozConnection || nav.webkitConnection;

            if (conn && typeof conn.removeEventListener === 'function') {
                conn.removeEventListener('change', connectionListener);
            }

            connectionListener = null;
        }
    }

    function dispose(): void {
        stopLivenessCheck();
        cleanupNetworkListeners();
    }

    return {
        startLivenessCheck,
        stopLivenessCheck,
        setupNetworkListeners,
        cleanupNetworkListeners,
        dispose,
    };
}
