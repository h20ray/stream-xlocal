import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import { translate } from '@/lib/i18n';
import type { PlayerState, PlayerStation } from '../types';
import { useAudioLiveness } from '../useAudioLiveness';
import { useAudioPlayback } from '../useAudioPlayback';
import { usePlayerMetadata } from '../usePlayerMetadata';
import { useStreamRecovery } from '../useStreamRecovery';

function makeStation(): PlayerStation {
    return {
        id: 42,
        name: 'Riding Hits FM',
        slug: 'riding-hits-fm',
        country: 'ID',
        streamUrl: 'https://stream.example.test/live.mp3',
        logoUrl: 'https://stream.example.test/logo.png',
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

function makeState(): PlayerState {
    return reactive<PlayerState>({
        station: null,
        metadata: {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        },
        isPlaying: false,
        isLoading: false,
        lyricsLoading: false,
        volume: 1.0,
        isMuted: false,
        isDucked: false,
        isExpanded: false,
        isFullscreen: false,
        activeTab: 'lyrics',
        error: null,
    });
}

const emptyStop = (): void => undefined;

/** Model multiple listeners per event type, as production registers them. */
function fireWindow(
    type: string,
    listeners: Map<string, Set<EventListener>>,
): void {
    for (const cb of listeners.get(type) ?? []) {
        cb(new Event(type));
    }
}

/**
 * Captures the media handlers initAudio registers on the element. The happy-dom
 * `Audio` stub (see setup.ts) stores no listeners and has no dispatchEvent, so
 * element events must be invoked through their captured callbacks.
 */
function captureAudioEvents(audio: any): Map<string, EventListener> {
    const listeners = new Map<string, EventListener>();

    // Replace the stub's no-op methods directly — spyOn on a value typed `any`
    // infers the DOM overload union and rejects a narrower callback signature.
    audio.addEventListener = vi.fn(
        (type: string, cb: EventListenerOrEventListenerObject) => {
            listeners.set(type, cb as EventListener);
        },
    );

    audio.removeEventListener = vi.fn((type: string) => {
        listeners.delete(type);
    });

    return listeners;
}

function fireAudioEvent(
    listeners: Map<string, EventListener>,
    type: string,
): void {
    listeners.get(type)?.(new Event(type));
}

async function flushProbe(): Promise<void> {
    for (let i = 0; i < 10; i++) {
        await Promise.resolve();
    }
}

describe('Driving Scenario: Network Switch & Bluetooth TWS Stress Test', () => {
    let playback: ReturnType<typeof useAudioPlayback>;
    let recovery: ReturnType<typeof useStreamRecovery>;
    let liveness: ReturnType<typeof useAudioLiveness>;
    let playerMetadata: ReturnType<typeof usePlayerMetadata>;
    let windowListeners: Map<string, Set<EventListener>>;

    beforeEach(() => {
        vi.useFakeTimers();
        windowListeners = new Map<string, Set<EventListener>>();

        vi.spyOn(window, 'addEventListener').mockImplementation(
            (type: string, cb: EventListenerOrEventListenerObject) => {
                const set =
                    windowListeners.get(type) ?? new Set<EventListener>();
                set.add(cb as EventListener);
                windowListeners.set(type, set);
            },
        );

        vi.spyOn(window, 'removeEventListener').mockImplementation(
            (type: string, cb: EventListenerOrEventListenerObject) => {
                windowListeners.get(type)?.delete(cb as EventListener);
            },
        );

        vi.spyOn(window.HTMLMediaElement.prototype, 'play').mockImplementation(
            () => Promise.resolve(),
        );

        vi.spyOn(window.HTMLMediaElement.prototype, 'pause').mockImplementation(
            () => undefined,
        );

        // Mock MediaSession
        const actionHandlers = new Map<string, () => void>();
        const mockMediaSession = {
            metadata: null,
            playbackState: 'none',
            setActionHandler: vi.fn(
                (action: string, handler: (() => void) | null) => {
                    if (handler) {
                        actionHandlers.set(action, handler);
                    } else {
                        actionHandlers.delete(action);
                    }
                },
            ),
            _actionHandlers: actionHandlers,
        };

        vi.stubGlobal('navigator', {
            onLine: true,
            mediaSession: mockMediaSession,
        });

        vi.stubGlobal(
            'MediaMetadata',
            class MediaMetadataMock {
                constructor(public init: any) {}
            },
        );

        playback = useAudioPlayback();
        recovery = useStreamRecovery();
        liveness = useAudioLiveness();
        playerMetadata = usePlayerMetadata();

        recovery.clearRetry();
        playerMetadata.stopMetadata();
    });

    afterEach(() => {
        recovery?.clearRetry();
        playerMetadata?.stopMetadata();
        liveness?.dispose();
        playback?.dispose();
        vi.useRealTimers();
        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });

    /**
     * Registers the network coordinator the same way useXLocalPlayer does: a
     * reconnect signal (online / visibilitychange / focus) fires the pending
     * retry instantly, and offline marks the stream as unreachable.
     */
    function setupCoordinator(
        state: PlayerState,
        station: PlayerStation,
    ): void {
        const onReconnectSignal = (): void => {
            if (
                state.station &&
                state.isPlaying &&
                (state.error || playback.getIsReconnecting())
            ) {
                if (!playback.triggerInstantRetry()) {
                    playback.clearRetry();
                    playback.initAudio(station, state, emptyStop);
                }
            }
        };

        liveness.setupNetworkListeners(
            onReconnectSignal,
            () => {
                if (state.station && state.isPlaying) {
                    state.isLoading = true;
                    state.error = translate('player.offline');
                }
            },
            onReconnectSignal,
        );
    }

    it('Scenario 1: Wi-Fi drops to Cellular (5G handoff) -> Auto-reconnects when cellular connection restores', async () => {
        const state = makeState();
        const station = makeStation();

        // 1. User is riding/driving. Stream starts playing.
        playback.initAudio(station, state, emptyStop);
        state.station = station;
        state.isPlaying = true;

        setupCoordinator(state, station);

        const initialAudio = playback.getAudio();
        expect(initialAudio).not.toBeNull();
        expect(initialAudio?.src).toContain(
            'https://stream.example.test/live.mp3',
        );

        // Spy the element instance — the happy-dom Audio stub shadows prototype
        // spies, and its handlers must be captured to emulate `playing`.
        const loadSpy = vi
            .spyOn(initialAudio as any, 'load')
            .mockImplementation(() => undefined);
        // The Audio stub's load is already a vi.fn(); the spy reuses it and keeps
        // the pre-spy call history — reset so counts are per-reconnect only.
        loadSpy.mockClear();
        const events = captureAudioEvents(initialAudio as any);

        // 2. Wi-Fi drops completely while driving -> OS reports offline, the
        //    guarded unreachable poll is armed and the intent to play survives.
        vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(false);
        playback.handleStreamFailure(station, state, emptyStop);

        expect(state.error).toBe(translate('player.offline'));
        expect(state.isPlaying).toBe(true);
        expect(playback.getIsReconnecting()).toBe(true);
        expect(playback.getRetryTimer()).toBe(true);

        fireWindow('offline', windowListeners);
        expect(state.error).toBe(translate('player.offline'));

        // 3. Two seconds later Cellular 5G connects — the first reconnect
        //    signal fires the pending poll instantly (no 5s wait). A couple of
        //    seconds of fake time pass so the `_t` cache-buster differs.
        vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(true);
        const srcBefore = playback.getAudio()?.src;
        vi.advanceTimersByTime(2000);
        const loadCallsBefore = loadSpy.mock.calls.length;

        fireWindow('online', windowListeners);
        await flushProbe();

        const reconnectedAudio = playback.getAudio();
        expect(reconnectedAudio).not.toBeNull();
        expect(reconnectedAudio?.src).toContain(
            'https://stream.example.test/live.mp3',
        );
        expect(reconnectedAudio?.src).toContain('_t=');
        expect(reconnectedAudio?.src).not.toBe(srcBefore);
        expect(loadSpy.mock.calls.length).toBeGreaterThan(loadCallsBefore);

        // 4. The healed stream emits a real `playing` — the guard releases and
        //    the retry budget resets for the next handoff.
        fireAudioEvent(events, 'playing');
        expect(playback.getIsReconnecting()).toBe(false);
        expect(recovery.getRetryCount()).toBe(0);
    });

    it('Scenario 2: Repeated BTS tower handoff drops (10 consecutive signal blips) -> Recovers every time without exhausting retry budget', async () => {
        const state = makeState();
        const station = makeStation();

        playback.initAudio(station, state, emptyStop);
        state.station = station;
        state.isPlaying = true;

        const initialAudio = playback.getAudio();
        const loadSpy = vi
            .spyOn(initialAudio as any, 'load')
            .mockImplementation(() => undefined);
        // The Audio stub's load is already a vi.fn(); the spy reuses it and keeps
        // the pre-spy call history — reset so counts are per-reconnect only.
        loadSpy.mockClear();
        const events = captureAudioEvents(initialAudio as any);

        for (let handoff = 1; handoff <= 10; handoff++) {
            // Signal drops between cell towers.
            vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(false);
            playback.handleStreamFailure(station, state, emptyStop);

            expect(state.error).toBe(translate('player.offline'));
            expect(playback.getIsReconnecting()).toBe(true);

            // Signal restores ~1.5s later — the reconnect signal fires the poll.
            // A 1ms fake-time tick per handoff makes the `_t` cache-buster
            // differ without getting anywhere near the 10s load timeout.
            vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(true);
            const srcBefore = playback.getAudio()?.src;
            vi.advanceTimersByTime(1);
            expect(playback.triggerInstantRetry()).toBe(true);
            await flushProbe();

            const audio = playback.getAudio();
            expect(audio).not.toBeNull();
            expect(audio?.src).toContain(
                'https://stream.example.test/live.mp3',
            );
            expect(audio?.src).not.toBe(srcBefore);

            // The stream heals — a real `playing` releases the guard so the
            // next handoff can raise it again.
            fireAudioEvent(events, 'playing');
            expect(playback.getIsReconnecting()).toBe(false);
        }

        // Unreachable failures never drained the retry budget.
        expect(recovery.getRetryCount()).toBe(0);
        // 10 reconnect re-inits (the initial load happened before the spy).
        expect(loadSpy.mock.calls.length).toBe(10);
    });

    it('Scenario 3: Bluetooth TWS Headset Play Button Press on Lockscreen -> Routes playback request through the coordinator', () => {
        const state = makeState();
        const station = makeStation();
        state.station = station;
        state.isPlaying = false;

        const onPlayRequested = vi.fn();
        playerMetadata.updateMediaSession(state, () => null, onPlayRequested);

        const mockSession = (navigator as any).mediaSession;
        const playHandler = mockSession._actionHandlers.get('play');

        expect(playHandler).toBeDefined();

        // User taps button on Bluetooth TWS headset while phone is in pocket
        playHandler();

        expect(onPlayRequested).toHaveBeenCalledTimes(1);
        expect(state.isLoading).toBe(true);
    });
});
