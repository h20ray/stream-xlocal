import { getAudioDiagnostics, isStreamProxyDebug } from './streamDiagnostics';
import type { PlayerState, PlayerStation } from './types';
import { setAudioSource, useAudioElement } from './useAudioElement';
import { useAudioSilenceDetector } from './useAudioSilenceDetector';
import { usePlaybackErrorFallback } from './usePlaybackErrorFallback';
import { useStallBudget } from './useStallBudget';
import { useStreamFailure } from './useStreamFailure';
import { useStreamRecovery } from './useStreamRecovery';

/**
 * Monotonic id of the most recent stream failure. A reachability probe started
 * by an earlier failure must not schedule a recovery once a newer failure has
 * taken over (e.g. the guard was released by a self-heal `playing`, then a new
 * waiting-timeout re-raised it) — otherwise both probes fire, double-charging
 * the retry/stall budgets. Each probe only acts if it still owns the latest id.
 */
let failureAttemptId = 0;

/**
 * Set when the initial play() was blocked by browser autoplay policy and the
 * stream started muted as a fallback. Kept off `state.isMuted` so the mute is
 * not persisted to localStorage; cleared once the user takes manual control of
 * volume (toggleMute) or a fresh stream initializes.
 */
let autoplayMuted = false;

/**
 * Tracks which station id already received the direct no-CORS retry for the
 * current session. A direct upstream stream that does not send CORS headers is
 * retried once with `crossOrigin` unset; keying this by station (module scope,
 * not per-initAudio) stops a genuinely-dead direct stream from bouncing between
 * the CORS and no-CORS modes on every backoff retry. Reset on a fresh station
 * session so a later playback of the same station gets another chance.
 */
let corsFallbackStationId: string | null = null;

/**
 * Orchestrates a single HTML5 audio element for the radio player. Wires the
 * element's media events to recovery/retry, stall-budgeting, and liveness
 * callbacks, and exposes the control surface used by useXLocalPlayer.
 *
 * Media-element lifecycle lives in useAudioElement, retry scheduling in
 * useStreamRecovery, the stall budget in useStallBudget, and the failure
 * state machine in useStreamFailure — this module only composes them.
 */
export function useAudioPlayback() {
    const audioElement = useAudioElement();
    const recovery = useStreamRecovery();
    const stallBudget = useStallBudget();
    const streamFailure = useStreamFailure();
    const silenceDetector = useAudioSilenceDetector();
    const fallback = usePlaybackErrorFallback();

    function getAudio(): HTMLAudioElement | null {
        return audioElement.getAudio();
    }

    function getIsReconnecting(): boolean {
        return recovery.getIsReconnecting();
    }

    function clearRetry(
        stopLiveness?: () => void,
        preserveRetryCount = false,
    ): void {
        if (!preserveRetryCount) {
            // A fresh station session starts with a clean CORS-toggle budget so
            // the same station can be retried without CORS again on a later play.
            corsFallbackStationId = null;
        }

        recovery.clearRetry(stopLiveness, preserveRetryCount);
    }

    function destroyAudio(): void {
        silenceDetector.stopMonitoring();
        audioElement.destroyAudio();
    }

    function getRetryTimer(): boolean {
        return recovery.getRetryTimer();
    }

    function getLoadTimeout(): boolean {
        return recovery.getLoadTimeout();
    }

    /**
     * Interrupts any pending backoff retry timer and immediately fires the scheduled
     * recovery attempt if the player is currently reconnecting.
     */
    function triggerInstantRetry(): boolean {
        return recovery.triggerInstantRetry();
    }

    /**
     * Whether the app origin is reachable. Used to tell a dead stream server
     * (reachable app, dead upstream) apart from a dead network (unreachable
     * app — tunnel, dead cell). The probe is best-effort and time-boxed; a
     * failure is treated as unreachable so the stream is not abandoned on a
     * network blip.
     */
    function probeReachability(timeoutMs = 2000): Promise<boolean> {
        if (typeof window === 'undefined' || typeof fetch === 'undefined') {
            return Promise.resolve(true);
        }

        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);

        return fetch(window.location.origin, {
            method: 'HEAD',
            cache: 'no-store',
            signal: controller.signal,
        })
            .then((response) => {
                return response.status >= 200 && response.status < 400;
            })
            .catch(() => false)
            .finally(() => clearTimeout(timer));
    }

    /**
     * Stream failed to keep producing audio. Schedules a recovery attempt via
     * the failure state machine; when it fires, initAudio re-requests the
     * stream with a fresh cache-busting timestamp.
     *
     * Failures are classified by whether the network could still reach the
     * stream server. `navigator.onLine` alone is unreliable (a connected-but-
     * dead radio is common in a car/tunnel), so the app origin is probed:
     * reachable → the server is at fault (drain the budgets, backoff retry);
     * unreachable → network outage (fixed poll, no budget drain, self-heals).
     *
     * Returns true when a recovery was scheduled. The reconnect guard is raised
     * synchronously so a burst of failure events (waiting timeout + load
     * timeout + error) cannot double-schedule while the probe is in flight.
     */
    function handleStreamFailure(
        station: PlayerStation,
        state: PlayerState,
        stopLiveness: () => void,
        startLiveness?: (station: PlayerStation) => void,
    ): boolean {
        // Guard against a failure fired for a station the user has already
        // switched away from, or while a recovery is already in flight.
        if (
            !state.station ||
            state.station.id !== station.id ||
            recovery.getIsReconnecting()
        ) {
            return false;
        }

        // Raise the guard synchronously — the probe below is async, and a
        // second failure event must not schedule a competing recovery.
        recovery.raiseReconnectGuard();

        // Stamp this attempt so a stale in-flight probe cannot schedule a
        // recovery after a newer failure (or a self-heal) has taken over.
        const attemptId = ++failureAttemptId;

        const recover = (): void => {
            initAudio(station, state, stopLiveness, startLiveness);
        };

        // Fast-path: the OS explicitly reports offline — no need to probe.
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            streamFailure.unreachableFailure(state, station, recover);

            return true;
        }

        probeReachability(1500).then((reachable) => {
            // Re-verify state: `playing` may have fired (healthy stream), the
            // user may have stopped/cleared playback while the probe ran, or a
            // newer failure attempt has superseded this one.
            if (
                attemptId !== failureAttemptId ||
                !recovery.getIsReconnecting() ||
                state.station?.id !== station.id
            ) {
                return;
            }

            if (reachable) {
                streamFailure.handledFailure(
                    station,
                    state,
                    stopLiveness,
                    recover,
                    destroyAudio,
                );
            } else {
                streamFailure.unreachableFailure(state, station, recover);
            }
        });

        return true;
    }

    function applyVolume(state: PlayerState): void {
        const audio = audioElement.getAudio();

        if (!audio) {
            return;
        }

        // The transient autoplay-mute is applied via element.muted so the user's
        // persisted mute preference stays untouched. Manual volume control
        // (toggleMute) clears the fallback.
        audio.muted = autoplayMuted && !state.isMuted ? true : state.isMuted;

        audio.volume = state.isMuted
            ? 0
            : state.volume * (state.isDucked ? 0.05 : 1);
    }

    function initAudio(
        station: PlayerStation,
        state: PlayerState,
        stopLiveness: () => void,
        startLiveness?: (station: PlayerStation) => void,
        isReconnect?: boolean,
    ): void {
        // A re-init is either a scheduled recovery (backoff retry / fast
        // reconnect), which must bypass the CDN cache with a fresh `_t=`
        // timestamp, or a genuinely fresh start, which should hit the fast
        // CDN edge-PoP path directly. The reconnect guard is authoritative for
        // the backoff-retry path (raised before initAudio runs), but the
        // fast-reconnect coordinator releases it before re-initing, so the
        // caller passes `isReconnect` explicitly there. A stale error message
        // is never a signal on its own — it can linger between sessions.
        const isReconnecting = isReconnect ?? recovery.getIsReconnecting();

        // A fresh stream starts unmuted; the autoplay fallback (if any) is
        // re-armed by the play() rejection below, not carried across stations.
        autoplayMuted = false;

        // Cancel ongoing retries and load timeouts from previous stream.
        recovery.clearRetry(stopLiveness, true);

        const audio = audioElement.prepareElement();

        let streamUrl = station.streamUrl;

        // Only append cache-busting timestamp when recovering from a dead stream,
        // allowing initial playback to hit fast CDN edge PoPs directly.
        // SHOUTcast / Icecast stream URLs ending in ';' or '/;' reject query params with HTTP 500.
        if (
            isReconnecting &&
            !streamUrl.endsWith(';') &&
            !streamUrl.includes('/;')
        ) {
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

        audio.preload = 'auto';
        setAudioSource(audio, streamUrl);
        applyVolume(state);

        let waitingTimer: ReturnType<typeof setTimeout> | null = null;

        const clearWaitingTimer = (): void => {
            if (waitingTimer !== null) {
                clearTimeout(waitingTimer);
                waitingTimer = null;
            }
        };

        const onLoadTimeout = (): void => {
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
        };

        recovery.startLoadTimeout(onLoadTimeout);

        let initialPlayLogged = false;
        let lastWaitingTimestamp: number | null = null;

        /**
         * A direct (non-proxied) upstream stream that does not send CORS headers
         * fails with a MEDIA_ERR_NETWORK / rejected play() while crossOrigin is
         * anonymous. Retry it once with crossOrigin unset so the browser can
         * play it without CORS, without failing the stream. Returns true when a
         * retry was started; the caller returns early and lets the retry's own
         * events/load-timeout drive recovery.
         */
        const canAttemptCorsFallback = (): boolean =>
            audio !== null &&
            audio.crossOrigin === 'anonymous' &&
            !isProxied &&
            corsFallbackStationId !== String(station.id);

        const attemptCorsFallback = (): boolean => {
            if (!canAttemptCorsFallback()) {
                return false;
            }

            corsFallbackStationId = String(station.id);

            if (isStreamProxyDebug()) {
                console.info(
                    `[StreamProxy Log] Retrying direct stream without CORS...`,
                );
            }

            // Re-arm a full load-timeout budget for the fresh no-CORS load.
            setAudioSource(audio, streamUrl, null);
            recovery.startLoadTimeout(onLoadTimeout);
            audio.play().catch(() => {
                recovery.clearLoadTimeout();
                handleStreamFailure(
                    station,
                    state,
                    stopLiveness,
                    startLiveness,
                );
            });

            return true;
        };

        const onPlaying = (): void => {
            clearWaitingTimer();
            recovery.clearLoadTimeout();
            state.isPlaying = true;
            state.isLoading = false;
            state.error = null;
            recovery.resetRetryCount();
            recovery.releaseReconnect();

            // Autoplay is now unlocked (a user gesture resumed the stream) —
            // drop the transient autoplay-mute so audio can be heard again.
            if (autoplayMuted) {
                autoplayMuted = false;
                applyVolume(state);
            }

            const stallDurationMs = lastWaitingTimestamp
                ? Math.round(performance.now() - lastWaitingTimestamp)
                : null;
            lastWaitingTimestamp = null;

            // Bank the stall that just ended against the station session budget.
            // A stream that keeps stalling on every burst eventually trips the
            // cap below instead of re-requesting forever. Episodes that already
            // ended in a recovery attempt were charged the flat penalty at
            // failure time — don't double-bank them here.
            if (stallDurationMs !== null && stallDurationMs > 0) {
                const penaltyBanked = stallBudget.consumeEpisodePenalty();
                const exhausted = penaltyBanked
                    ? false
                    : stallBudget.bankStall(stallDurationMs);

                if (exhausted) {
                    if (isStreamProxyDebug()) {
                        console.warn(
                            `[StreamProxy Log] Stall budget exhausted (${stallBudget.getTotalStalledMs()}ms ≥ ${stallBudget.MAX_STALL_MS}ms) — treating stream as unplayable.`,
                        );
                    }

                    streamFailure.hardFail(state, stopLiveness, destroyAudio);

                    return;
                }
            }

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

            // The first `playing` event proves the stream produced audio at
            // least once. From here on a `waiting` that outlasts the 4s budget
            // is a genuine mid-stream stall and arms the recovery timer. This
            // is set OUTSIDE the isStreamProxyDebug() block above — the stall
            // timer is the production recovery path, not a debug aid.
            initialPlayLogged = true;

            if (startLiveness && state.station) {
                startLiveness(state.station);
            }

            if (audio && state.station) {
                silenceDetector.startMonitoring(
                    audio,
                    state.station,
                    (deadAirStation) => {
                        fallback.triggerErrorFallback(
                            deadAirStation,
                            'silence',
                        );
                    },
                );
            }
        };

        const onWaiting = (): void => {
            state.isLoading = true;
            lastWaitingTimestamp = performance.now();
            clearWaitingTimer();

            // A new buffering episode begins — the previous one (if any) is over,
            // so clear the episode-penalty flag before the next playing event.
            // EXCEPT when a recovery is in flight: the flat STALL_EPISODE_MS was
            // just banked by handleStreamFailure and the penalty flag must
            // survive until `playing` consumes it. An extra `waiting` fired while
            // the element is still stalled (before the retry re-inits) would
            // otherwise clear the flag, and the next `playing` would bank the
            // measured duration ON TOP of the flat penalty — double-charging the
            // same episode and exhausting the budget prematurely.
            if (!recovery.getIsReconnecting()) {
                stallBudget.resetEpisodePenalty();
            }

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

            // Cap maximum buffer stall duration to 4s before requesting a fresh stream node.
            // ONLY arm this mid-stream stall timer if the stream has already started playing once.
            // Initial stream startup is guarded by recovery.startLoadTimeout (10s), so a slow-connecting
            // remote server (e.g. SHOUTcast/Icecast on custom ports) is never killed prematurely.
            if (initialPlayLogged) {
                waitingTimer = setTimeout(() => {
                    waitingTimer = null;

                    if (
                        state.isPlaying &&
                        state.isLoading &&
                        state.station?.id === station.id
                    ) {
                        handleStreamFailure(
                            station,
                            state,
                            stopLiveness,
                            startLiveness,
                        );
                    }
                }, 4000);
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
            // MEDIA_ERR codes: 1 aborted, 2 network, 3 decode, 4 src-not-supported.
            const error = audio?.error;

            // If audio.error is null or networkState is empty, this is an asynchronous
            // abort/teardown event from the previous src reset — ignore it.
            if (!error || audio.networkState === 0) {
                return;
            }

            const errorCode = error.code;
            const isAborted = errorCode === 1;

            if (isAborted) {
                // The abort belongs to the freshly-initialized load that armed
                // its own load timeout in initAudio. Return before clearing it —
                // otherwise a dead source would hang in `isLoading` with no
                // timeout to trip recovery.
                return;
            }

            // If crossOrigin was anonymous on a direct upstream stream that does not
            // send CORS headers, fallback once to direct un-CORSed playback. The
            // retry's own events/load-timeout drive recovery if it also fails.
            if (attemptCorsFallback()) {
                return;
            }

            recovery.clearLoadTimeout();

            // MEDIA_ERR codes are 1..4; a null code is treated as an unknown
            // network-ish failure so it is never hard-failed on the spot (a
            // recoverable transient). Classify it as a network error rather than
            // a non-network hard fail.
            const isNetworkError = errorCode === 2 || errorCode == null;

            if (isStreamProxyDebug()) {
                console.error(
                    `[StreamProxy Advanced Debug] ❌ Audio playback error:`,
                    {
                        stationId: station.id,
                        stationName: station.name,
                        activeSrc: audio?.src,
                        diagnostics: getAudioDiagnostics(audio),
                        error: {
                            code: error.code,
                            message: error.message,
                        },
                        isNetworkError,
                    },
                );
            }

            if (!isNetworkError) {
                streamFailure.hardFail(state, stopLiveness, destroyAudio);

                return;
            }

            handleStreamFailure(station, state, stopLiveness, startLiveness);
        };

        audio.addEventListener('playing', onPlaying);
        audio.addEventListener('waiting', onWaiting);
        audio.addEventListener('stalled', onStalled);
        audio.addEventListener('suspend', onSuspend);
        audio.addEventListener('error', onError);

        const playerCleanup = (): void => {
            audio.removeEventListener('playing', onPlaying);
            audio.removeEventListener('waiting', onWaiting);
            audio.removeEventListener('stalled', onStalled);
            audio.removeEventListener('suspend', onSuspend);
            audio.removeEventListener('error', onError);

            // A pending waiting timer belongs to the OLD stream. If the
            // element is reused (station switch / recovery re-init) while it is
            // still armed, it would fire handleStreamFailure on the re-initialized
            // stream — a double recovery and a spurious +8s stall charge.
            clearWaitingTimer();

            recovery.clearLoadTimeout();
        };

        let windowNetworkCleanup = (): void => {};

        if (typeof window !== 'undefined') {
            // Network (online/offline) recovery is owned by the liveness
            // coordinator in useXLocalPlayer. Registering a second pair of window
            // listeners per initAudio here would double-schedule re-inits and
            // fight the guarded triggerInstantRetry path. Only the beforeunload
            // cleanup hook belongs on this element.
            const onBeforeUnload = (): void => {
                playerCleanup();
            };

            window.addEventListener('beforeunload', onBeforeUnload);

            windowNetworkCleanup = (): void => {
                window.removeEventListener('beforeunload', onBeforeUnload);
            };
        }

        audioElement.setCleanupHooks(playerCleanup, windowNetworkCleanup);

        audio.play().catch((err: unknown) => {
            // pause()/destroyAudio() abort a still-pending play() → AbortError.
            // That is an intentional stop, not a stream failure; ignore it.
            if (err instanceof DOMException && err.name === 'AbortError') {
                return;
            }

            // A hard failure (e.g. MEDIA_ERR_SRC_NOT_SUPPORTED) already tore the
            // stream down and surfaced the error; its error event also rejects
            // this play() promise. Don't schedule a recovery on top of it — that
            // would restart a source the browser already refused.
            if (state.error && !state.isPlaying) {
                return;
            }

            // If autoplay was blocked by browser policy (NotAllowedError),
            // fallback to muted playback so buffer can load and audio will play.
            // The element is muted WITHOUT persisting `state.isMuted`, so the
            // user's mute preference (and the next session) is unaffected.
            if (err instanceof DOMException && err.name === 'NotAllowedError') {
                if (isStreamProxyDebug()) {
                    console.info(
                        `[StreamProxy Log] Autoplay blocked with sound. Retrying muted...`,
                    );
                }

                autoplayMuted = true;
                applyVolume(state);
                audio.play().catch(() => {
                    // If the muted retry is rejected because the direct stream
                    // lacks CORS headers, give the no-CORS toggle a chance before
                    // scheduling a recovery.
                    if (attemptCorsFallback()) {
                        return;
                    }

                    recovery.clearLoadTimeout();
                    handleStreamFailure(
                        station,
                        state,
                        stopLiveness,
                        startLiveness,
                    );
                });

                return;
            }

            // A direct stream missing CORS headers rejects play() with a network
            // error; retry it once without CORS before scheduling recovery.
            if (attemptCorsFallback()) {
                return;
            }

            if (isStreamProxyDebug()) {
                console.warn(
                    `[StreamProxy Log] ⚠️ audio.play() promise rejected:`,
                    err,
                );
            }

            recovery.clearLoadTimeout();
            handleStreamFailure(station, state, stopLiveness, startLiveness);
        });
    }

    function pausePlayback(
        state: PlayerState,
        stopLiveness?: () => void,
    ): void {
        recovery.clearRetry(stopLiveness);
        destroyAudio();
        state.isPlaying = false;
    }

    function stopPlayback(state: PlayerState, stopLiveness?: () => void): void {
        recovery.clearRetry(stopLiveness);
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
        recovery.clearRetry(stopLiveness);

        const audio = audioElement.getAudio();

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

        // Taking manual control of volume overrides the transient autoplay-mute.
        autoplayMuted = false;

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
        // Route through the wrapper so a full teardown also resets the CORS
        // fallback budget (clearRetry with preserveRetryCount=false).
        clearRetry();
        destroyAudio();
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
        triggerInstantRetry,
    };
}
