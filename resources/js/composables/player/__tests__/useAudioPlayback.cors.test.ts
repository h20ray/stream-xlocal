import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

// The real useAudioPlayback pulls in modules that import @inertiajs/vue3 and
// the generated @/routes/radio. Stub both so the module imports cleanly and the
// playback composable can be exercised in isolation.
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            auth: { user: null },
        },
    }),
}));

vi.mock('@/routes/radio', () => ({
    fallbackCandidates: vi.fn(() => '/radio/fallback-candidates'),
}));

import type { PlayerStation } from '../types';
import { state } from '../types';
import { useAudioPlayback } from '../useAudioPlayback';

function makeDirectStation(): PlayerStation {
    return {
        id: 21,
        name: 'Direct No-CORS FM',
        slug: 'direct-no-cors-fm',
        country: null,
        // Not a proxied /radio/.../live-stream URL.
        streamUrl: 'https://stream.example.test/direct.mp3',
        logoUrl: null,
        coverUrl: null,
        cachedArtworkUrl: null,
        primaryColor: null,
        secondaryColor: null,
        apiBaseUrl: null,
        stationIdentifier: null,
        lyricsEnabled: false,
        metadataMethod: 'auto',
    };
}

function startPlayback(
    playback: ReturnType<typeof useAudioPlayback>,
): HTMLAudioElement {
    state.station = makeDirectStation();
    state.isPlaying = true;
    state.isLoading = true;
    state.error = null;

    playback.initAudio(state.station, state, () => {});

    const audio = playback.getAudio();
    expect(audio).not.toBeNull();

    return audio!;
}

/**
 * Fire the registered 'error' handler. The test Audio stub records listeners via
 * addEventListener but cannot dispatch real events, so we pull the handler that
 * initAudio registered and invoke it directly with the error property set.
 */
function fireError(audio: HTMLAudioElement, code: number): void {
    Object.defineProperty(audio, 'error', {
        configurable: true,
        value: { code, message: 'MEDIA_ERR_' + code },
    });

    const calls = (audio.addEventListener as ReturnType<typeof vi.fn>).mock
        .calls as unknown as [string, () => void][];
    const errorHandler = calls.find(([type]) => type === 'error')?.[1];

    expect(errorHandler).toBeDefined();
    errorHandler!();
}

describe('useAudioPlayback direct-stream CORS fallback', () => {
    let playback: ReturnType<typeof useAudioPlayback>;

    beforeEach(() => {
        vi.useFakeTimers();
        playback = useAudioPlayback();
        playback.dispose();
        state.station = null;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
    });

    afterEach(() => {
        playback?.dispose();
        state.station = null;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
        vi.useRealTimers();
        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });

    it('toggles crossOrigin off and retries play() once when a direct stream errors', () => {
        const audio = startPlayback(playback);

        // A direct (non-proxied) stream starts with crossOrigin 'anonymous' and
        // fails with a network error — the browser refused it for missing CORS
        // headers. Expect one no-CORS retry.
        expect(audio.crossOrigin).toBe('anonymous');
        const playSpy = vi.spyOn(audio, 'play').mockResolvedValue();

        fireError(audio, 2 /* MEDIA_ERR_NETWORK */);

        expect(audio.crossOrigin).toBeNull();
        expect(playSpy).toHaveBeenCalledTimes(2); // initial + retry
    });

    it('does not re-toggle CORS on a second error for the same station', () => {
        const audio = startPlayback(playback);

        const playSpy = vi.spyOn(audio, 'play').mockResolvedValue();

        fireError(audio, 2);
        expect(audio.crossOrigin).toBeNull();
        expect(playSpy).toHaveBeenCalledTimes(2);

        // A second error (still dead) must NOT toggle CORS again — it routes to
        // the normal recovery path instead of looping.
        fireError(audio, 2);
        expect(audio.crossOrigin).toBeNull();
        expect(playSpy).toHaveBeenCalledTimes(2);
    });

    it('does not CORS-toggle proxied streams', () => {
        // A station whose streamUrl is a local proxy URL is CORS-safe by
        // construction — the fallback must not fire.
        const proxied: PlayerStation = {
            ...makeDirectStation(),
            id: 22,
            name: 'Proxied FM',
            streamUrl: 'http://localhost/radio/22/live-stream',
        };

        state.station = proxied;
        state.isPlaying = true;
        state.isLoading = true;
        state.error = null;

        playback.initAudio(proxied, state, () => {});
        const audio = playback.getAudio()!;

        const playSpy = vi.spyOn(audio, 'play').mockResolvedValue();
        expect(audio.crossOrigin).toBe('anonymous');

        fireError(audio, 2);

        // crossOrigin stays 'anonymous'; play() is not re-triggered by the
        // fallback (only the original call remains, plus any internal calls).
        expect(audio.crossOrigin).toBe('anonymous');
        expect(playSpy.mock.calls.length).toBeLessThanOrEqual(1);
    });
});
