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

/**
 * Check if the stream URL is a local backend proxy endpoint (/radio/.../live-stream).
 */
export function isLocalProxyUrl(url: string): boolean {
    if (!url) {
        return false;
    }

    try {
        const origin =
            typeof window !== 'undefined'
                ? window.location.origin
                : 'http://localhost';
        const parsed = new URL(url, origin);

        return (
            parsed.pathname.startsWith('/radio/') &&
            parsed.pathname.includes('/live-stream')
        );
    } catch {
        return false;
    }
}

/**
 * Safely update the audio source with dynamic crossOrigin mode.
 * Ensures crossOrigin is configured BEFORE the new src is loaded, and
 * completely detaches the previous source to prevent CORS latching.
 */
export function setAudioSource(
    audio: HTMLAudioElement,
    url: string,
    crossOrigin: 'anonymous' | null = 'anonymous',
): void {
    try {
        audio.pause();
    } catch {
        // Ignore pause errors
    }

    // Detach old source cleanly
    if (typeof audio.removeAttribute === 'function') {
        audio.removeAttribute('src');
    }

    audio.src = '';

    if (crossOrigin) {
        audio.crossOrigin = crossOrigin;
    } else {
        if (typeof audio.removeAttribute === 'function') {
            audio.removeAttribute('crossorigin');
        }

        audio.crossOrigin = null;
    }

    audio.src = url;

    if (typeof audio.load === 'function') {
        try {
            audio.load();
        } catch {
            // Ignore load errors
        }
    }
}

export function useAudioElement() {
    return {
        getAudio,
        prepareElement,
        destroyAudio,
        setCleanupHooks,
        setAudioSource,
        isLocalProxyUrl,
    };
}
