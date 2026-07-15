// Singleton audio player — persists across Inertia page navigations.
// Imported once, cached by ES module system for the lifetime of the SPA.

let audio: HTMLAudioElement | null = null;
let stationId: number | null = null;

function onEnded() {
    stationId = null;
    audio = null;
}

function onError() {
    stationId = null;
    audio = null;
}

export function useRadioPlayer() {
    function play(streamUrl: string, id: number) {
        stop();
        audio = new Audio(streamUrl);
        stationId = id;
        audio.addEventListener('ended', onEnded);
        audio.addEventListener('error', onError);
        audio.play().catch(() => {});
    }

    function stop() {
        if (audio) {
            audio.removeEventListener('ended', onEnded);
            audio.removeEventListener('error', onError);
            audio.pause();
        }

        audio = null;
        stationId = null;
    }

    function isPlaying(id: number): boolean {
        return stationId === id && audio !== null && !audio.paused;
    }

    function getPlayingId(): number | null {
        if (audio && !audio.paused) {
            return stationId;
        }

        return null;
    }

    return { play, stop, isPlaying, getPlayingId };
}
