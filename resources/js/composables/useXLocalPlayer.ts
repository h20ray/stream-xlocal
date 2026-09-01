import { EffectScope } from 'vue';
import { translate } from '@/lib/i18n';
import { state, toRelativeUrl } from './player/types';
import type {
    PlayerMetadata,
    PlayerStation,
    PlayerState,
} from './player/types';
import { useAudioLiveness } from './player/useAudioLiveness';
import { useAudioPlayback } from './player/useAudioPlayback';
import { useCrossTabSync } from './player/useCrossTabSync';
import { useListeningSession } from './player/useListeningSession';
import { usePlaybackErrorFallback } from './player/usePlaybackErrorFallback';
import { usePlayerMetadata } from './player/usePlayerMetadata';

export { state, toRelativeUrl };
export type { PlayerStation, PlayerMetadata, PlayerState };

const playback = useAudioPlayback();
const liveness = useAudioLiveness();
const crossTab = useCrossTabSync();
const metadata = usePlayerMetadata();
const listeningSession = useListeningSession();
const fallback = usePlaybackErrorFallback();

let lyricsEffectScope: EffectScope | null = null;

/**
 * Guards against a burst of fast-reconnect signals (mobile wake fires
 * `visibilitychange` then `focus`; a reconnection fires `online` then
 * `connection.change`). Each signal would otherwise trigger a full stream
 * re-init, firing two competing audio loads within milliseconds. Signals
 * arriving within a short window of a prior re-init are collapsed into a
 * single delayed re-init instead of being dropped outright — a second signal
 * that arrives after the first re-init already failed must still be able to
 * trigger recovery.
 */
const REINIT_DEBOUNCE_MS = 1000;
// Negative infinity so the first ever reconnect signal is never treated as a
// burst (a real `Date.now()` will always be far greater than -Infinity).
let lastReinitAt = Number.NEGATIVE_INFINITY;
let coalescedReinitTimer: ReturnType<typeof setTimeout> | null = null;

function watchLyricsScoped(): void {
    stopLyricsWatcher();

    lyricsEffectScope = new EffectScope();
    lyricsEffectScope.run(() => {
        metadata.watchLyrics(state);
    });
}

function stopLyricsWatcher(): void {
    lyricsEffectScope?.stop();
    lyricsEffectScope = null;
}

function clearCoalescedReinit(): void {
    if (coalescedReinitTimer !== null) {
        clearTimeout(coalescedReinitTimer);
        coalescedReinitTimer = null;
    }
}

/**
 * Performs one full stream re-init in response to a reconnect signal. Mirrors
 * the original fast-reconnect logic: a pending backoff retry is fired
 * instantly; otherwise the stream is restarted from scratch (fresh load
 * timeout, reconnect guard released so `playing` can fire).
 */
function reinitStream(): void {
    if (!state.station) {
        return;
    }

    // Only re-init while the stream is meant to be playing. A hard fail or a
    // pause leaves `state.error` set with `state.isPlaying` false; without this
    // gate, any focus/visibilitychange/online event would silently restart a
    // stream the budgets already gave up on (or the user explicitly paused).
    if (state.isPlaying && (state.error || playback.getIsReconnecting())) {
        // A retry is already scheduled (pending backoff) — fire it immediately
        // instead of waiting out the delay. This also covers the connectivity
        // poll: an unreachable network schedules a 5s retry, and the first
        // reconnect signal (unlock / visibilitychange / online) fires it
        // instantly so the stream re-inits the moment the user returns.
        if (playback.triggerInstantRetry()) {
            lastReinitAt = Date.now();

            return;
        }

        // No pending retry (it already fired or was cleared) — restart the
        // stream from scratch. initAudio starts a fresh 10s load timeout, and
        // clearRetry releases the reconnect guard so `playing` can fire. The
        // re-init is a recovery, so the cache buster must be applied even
        // though the guard is down by the time initAudio runs.
        lastReinitAt = Date.now();
        playback.clearRetry(() => liveness.stopLivenessCheck());
        playback.initAudio(
            state.station,
            state,
            () => liveness.stopLivenessCheck(),
            makeStartLivenessCallback(false),
            true,
        );

        return;
    }

    // On mobile Chrome / PWA wake up, if audio was silently paused by OS while
    // state.isPlaying is true, initiate stream recovery immediately.
    if (state.isPlaying) {
        const audio = playback.getAudio();

        if (audio && (audio.paused || audio.readyState < 2)) {
            lastReinitAt = Date.now();
            playback.handleStreamFailure(
                state.station,
                state,
                () => liveness.stopLivenessCheck(),
                makeStartLivenessCallback(false),
            );
        }
    }
}

/**
 * Collapses a burst of reconnect signals into a single delayed re-init. A
 * signal that arrives within the debounce window is not dropped when the first
 * recovery already completed or failed (no pending retry, guard released) —
 * instead it is coalesced onto one short-delay timer, so the last signal of a
 * burst still triggers recovery without firing multiple competing audio loads.
 */
function scheduleCoalescedReinit(): void {
    if (coalescedReinitTimer !== null) {
        return;
    }

    coalescedReinitTimer = setTimeout(() => {
        coalescedReinitTimer = null;
        reinitStream();
    }, REINIT_DEBOUNCE_MS);
}

const handleFastReconnectSignal = (): void => {
    if (!state.station) {
        return;
    }

    const now = Date.now();

    // A burst of events (mobile wake fires `visibilitychange` then `focus`; a
    // reconnection fires `online` then `connection.change`) would each re-init
    // the stream. Collapse them into a single recovery attempt.
    if (now - lastReinitAt < REINIT_DEBOUNCE_MS) {
        // A recovery is already in flight (pending retry / reconnect guard /
        // stream still loading) — the burst is handled by that attempt, nothing
        // to add. Otherwise the first re-init already completed (or failed
        // without producing `playing`, which would clear isLoading); coalesce
        // this late signal onto one timer instead of dropping it, so recovery
        // is retried when the previous attempt did not heal the stream.
        if (
            playback.getIsReconnecting() ||
            playback.getRetryTimer() ||
            state.isLoading
        ) {
            return;
        }

        scheduleCoalescedReinit();

        return;
    }

    reinitStream();
};

liveness.setupNetworkListeners(
    handleFastReconnectSignal,
    () => {
        if (state.station && state.isPlaying) {
            state.isLoading = true;
            state.error = translate('player.offline');

            const audio = playback.getAudio();

            if (audio) {
                try {
                    audio.pause();
                } catch {
                    // Ignore pause errors
                }
            }
        }
    },
    handleFastReconnectSignal,
);

/**
 * Builds the liveness-restart callback threaded through initAudio /
 * handleStreamFailure. When `withMetadata` is true it also (re)starts the
 * metadata tracker, which is needed after resume (pause stopped it).
 */
function makeStartLivenessCallback(withMetadata: boolean) {
    const startLivenessCallback = (st: PlayerStation): void => {
        if (withMetadata) {
            metadata.startMetadata(st, state, playback.getAudio);
        }

        liveness.startLivenessCheck(
            st,
            playback.getAudio,
            () => state.isPlaying,
            (failedSt) =>
                playback.handleStreamFailure(
                    failedSt,
                    state,
                    () => liveness.stopLivenessCheck(),
                    startLivenessCallback,
                ),
        );
    };

    return startLivenessCallback;
}

function normalizeStation(station: PlayerStation): PlayerStation {
    return {
        ...station,
        isPremium: station.isPremium ?? station.is_premium ?? false,
        is_premium: station.is_premium ?? station.isPremium ?? false,
        settings_json: station.settings_json ?? {},
        logoUrl: toRelativeUrl(station.logoUrl),
        coverUrl: toRelativeUrl(station.coverUrl),
        cachedArtworkUrl: toRelativeUrl(station.cachedArtworkUrl),
        supportsRequests: station.supportsRequests ?? false,
        lyricsEnabled: station.lyricsEnabled ?? false,
        requestLocationRestrictionEnabled:
            station.requestLocationRestrictionEnabled ?? false,
        latitude: station.latitude ?? null,
        longitude: station.longitude ?? null,
        radiusMeters: station.radiusMeters ?? null,
    };
}

export function useXLocalPlayer() {
    crossTab.registerHandler(() => {
        if (state.isPlaying) {
            pause();
        }
    });

    function play(station: PlayerStation): void {
        fallback.dismiss();
        crossTab.postStopPlayback();

        const isSameStation = state.station?.id === station.id;
        const oldMetadata = { ...state.metadata };

        stop();

        const normalized = normalizeStation(station);

        state.station = normalized;
        state.isLoading = true;
        state.error = null;

        const initTitle = station.initialTitle ?? '';
        const initArtist = station.initialArtist ?? '';

        state.metadata =
            isSameStation && oldMetadata.title
                ? oldMetadata
                : {
                      title: initTitle,
                      artist: initArtist,
                      artworkUrl:
                          normalized.cachedArtworkUrl ??
                          normalized.coverUrl ??
                          normalized.logoUrl,
                      listeners: station.listeners ?? 0,
                      playedAt: null,
                      duration: null,
                      lyrics: null,
                  };

        watchLyricsScoped();

        listeningSession.startSession(normalized.id);

        const startLivenessCallback = makeStartLivenessCallback(false);

        playback.initAudio(
            normalized,
            state,
            () => liveness.stopLivenessCheck(),
            startLivenessCallback,
        );

        metadata.startMetadata(normalized, state, playback.getAudio, () => {
            if (state.station) {
                playback.handleStreamFailure(
                    state.station,
                    state,
                    () => liveness.stopLivenessCheck(),
                    startLivenessCallback,
                );
            }
        });
    }

    function pause(): void {
        fallback.dismiss();
        listeningSession.pauseSession();
        playback.pausePlayback(state, () => liveness.stopLivenessCheck());
        metadata.stopMetadata();
    }

    function resume(): void {
        if (!state.station) {
            return;
        }

        crossTab.postStopPlayback();
        listeningSession.startSession(state.station.id);

        playback.resumePlayback(
            state,
            () => liveness.stopLivenessCheck(),
            makeStartLivenessCallback(true),
            (st) => play(st),
        );
    }

    function stop(): void {
        fallback.dismiss();
        listeningSession.stopSession();
        liveness.stopLivenessCheck();
        metadata.stopMetadata();
        stopLyricsWatcher();
        clearCoalescedReinit();
        // A user-initiated stop ends the burst window — the next play starts a
        // fresh session, so the first reconnect signal must not be treated as
        // a burst of a prior re-init.
        lastReinitAt = Number.NEGATIVE_INFINITY;
        playback.stopPlayback(state, () => liveness.stopLivenessCheck());

        state.isDucked = false;
        state.lyricsLoading = false;
        state.isFullscreen = false;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        };
        state.station = null;
    }

    function toggleMute(): void {
        playback.toggleMute(state);
    }

    function setVolume(volume: number): void {
        playback.setVolume(volume, state);
    }

    function toggleExpanded(): void {
        state.isExpanded = !state.isExpanded;

        if (!state.isExpanded) {
            state.isFullscreen = false;
        }
    }

    function retryLyrics(): void {
        metadata.retryLyrics(state);
    }

    function duck(): void {
        playback.duck(state);
    }

    function unDuck(): void {
        playback.unDuck(state);
    }

    function load(station: PlayerStation): void {
        fallback.dismiss();

        if (state.station?.id === station.id) {
            // The same station is already loaded. Re-assert live metadata
            // tracking so a paused or re-entered player does not stay frozen;
            // startMetadata is a no-op when tracking is already active.
            if (!state.isPlaying) {
                metadata.startMetadata(
                    normalizeStation(station),
                    state,
                    playback.getAudio,
                    () => {
                        if (state.station) {
                            playback.handleStreamFailure(
                                state.station,
                                state,
                                () => liveness.stopLivenessCheck(),
                            );
                        }
                    },
                );
            }

            return;
        }

        // Load the station as the current selection without autoplaying or
        // tearing down a stream that may already be playing another station.
        // Autoplay is handled by the caller via play() (user gesture).
        playback.clearRetry(() => liveness.stopLivenessCheck());
        metadata.stopMetadata();

        const normalized = normalizeStation(station);

        state.station = normalized;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;

        state.metadata = {
            title: station.initialTitle ?? '',
            artist: station.initialArtist ?? '',
            artworkUrl:
                normalized.cachedArtworkUrl ??
                normalized.coverUrl ??
                normalized.logoUrl,
            listeners: station.listeners ?? 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        };

        watchLyricsScoped();
        metadata.startMetadata(normalized, state, playback.getAudio, () => {
            if (state.station) {
                playback.handleStreamFailure(state.station, state, () =>
                    liveness.stopLivenessCheck(),
                );
            }
        });
    }

    function isStationPlaying(stationId: number | string): boolean {
        return state.isPlaying && state.station?.id === stationId;
    }

    function isStationLoading(stationId: number | string): boolean {
        return state.isLoading && state.station?.id === stationId;
    }

    return {
        state,
        play,
        pause,
        resume,
        stop,
        toggleMute,
        setVolume,
        toggleExpanded,
        retryLyrics,
        duck,
        unDuck,
        load,
        isStationPlaying,
        isStationLoading,
    };
}

export function useXlocalPlayer() {
    return useXLocalPlayer();
}
