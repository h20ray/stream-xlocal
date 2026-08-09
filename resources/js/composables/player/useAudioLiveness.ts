import type { PlayerStation } from './types';

export function useAudioLiveness() {
    let livenessTimer: ReturnType<typeof setInterval> | null = null;
    let lastPlayTime = 0;
    let stalledCount = 0;

    let onlineListener: (() => void) | null = null;
    let offlineListener: (() => void) | null = null;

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

            if (
                !currentAudio ||
                !getIsPlaying() ||
                currentAudio.paused ||
                currentAudio.readyState < 2
            ) {
                return;
            }

            const current = currentAudio.currentTime;

            if (Math.abs(current - lastPlayTime) < 0.05) {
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
    ): void {
        cleanupNetworkListeners();

        if (typeof window === 'undefined') {
            return;
        }

        onlineListener = onOnline;
        offlineListener = onOffline;

        window.addEventListener('online', onlineListener);
        window.addEventListener('offline', offlineListener);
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
