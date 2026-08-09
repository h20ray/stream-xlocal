let audio: HTMLAudioElement | null = null;

/**
 * Runs any stored cleanup hooks on the element, then stops it and detaches it.
 * Pausing + clearing the src releases the media resource; the same element can
 * later be re-created fresh by getOrCreateAudio().
 */
export function destroyAudio(): void {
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

function getAudio(): HTMLAudioElement | null {
    return audio;
}

/**
 * Returns the current element if one exists, otherwise creates one. Reusing the
 * element preserves the user-gesture autoplay privilege in the browser.
 */
function getOrCreateAudio(): HTMLAudioElement {
    if (audio) {
        return audio;
    }

    audio = new Audio();

    return audio;
}

/**
 * Reuses the current element for a fresh stream, pausing it and releasing any
 * stored cleanup hooks first. Used by initAudio so the same element carries
 * autoplay privilege across station switches.
 */
function prepareElement(): HTMLAudioElement {
    if (audio) {
        try {
            (audio as any).__beforeUnloadCleanup?.();
            (audio as any).__playerCleanup?.();
            audio.pause();
        } catch {
            // Ignore cleanup errors
        }
    }

    return getOrCreateAudio();
}

function setCleanupHooks(
    playerCleanup: () => void,
    beforeUnloadCleanup: () => void,
): void {
    if (!audio) {
        return;
    }

    (audio as any).__playerCleanup = playerCleanup;
    (audio as any).__beforeUnloadCleanup = beforeUnloadCleanup;
}

export function useAudioElement() {
    return {
        getAudio,
        prepareElement,
        destroyAudio,
        setCleanupHooks,
    };
}
