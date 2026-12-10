import { ref } from 'vue';
import type { PlayerStation } from './types';

export const SILENCE_LIMIT_SEC = 12;

/**
 * Web Audio graph state is module-level so the detector behaves as a singleton:
 * every player instance shares one AudioContext and one analyser, and the audio
 * element's source node is (re)connected only when the element changes. Keeping
 * it here (rather than inside the composable) means re-inits on the same element
 * never double-connect a `MediaElementAudioSourceNode`, and the graph is torn
 * down only when a different element replaces the current one.
 */
let audioContext: AudioContext | null = null;
let analyserNode: AnalyserNode | null = null;
let sourceNode: MediaElementAudioSourceNode | null = null;
let connectedElement: HTMLAudioElement | null = null;
let isCrossOriginProbe = false;

let checkInterval: ReturnType<typeof setInterval> | null = null;
let consecutiveSilenceSec = 0;
let hasTriggered = false;
let currentStation: PlayerStation | null = null;
let silenceCallback: ((station: PlayerStation) => void) | null = null;

/**
 * A resume() is in flight. Browsers reject a redundant resume() on an already
 * resolving context and some implementations refuse to resume twice while a
 * resume is pending; the interval sampler fires every second, so gate repeated
 * resume calls behind this flag instead of spamming resume() on every tick.
 */
let resumeInFlight = false;

const isMonitoring = ref(false);
const silenceDuration = ref(0);

/**
 * Resume a suspended AudioContext at most once at a time. The analyser reads
 * flat silence while the context is suspended, so a suspended context must be
 * (re)started before dead-air sampling is meaningful — but resume() must not be
 * spammed on every 1s tick while a resume is still settling.
 */
function resumeContextIfNeeded(context: AudioContext | null): void {
    if (!context || context.state !== 'suspended' || resumeInFlight) {
        return;
    }

    resumeInFlight = true;
    context
        .resume()
        .catch(() => {
            // Resume can fail on restricted environments (no user gesture yet,
            // or an already-closing context) — monitoring simply stays suspended.
        })
        .finally(() => {
            resumeInFlight = false;
        });
}

/**
 * Lazy-initialize the Web Audio graph and connect the element to the analyser.
 * The source node is created once per element; when a different element arrives
 * (station switch / re-init after destroyAudio), the previous source is
 * disconnected first so the shared context never accumulates dangling
 * `MediaElementAudioSourceNode`s routed to the destination.
 */
function getOrCreateAudioNodes(audio: HTMLAudioElement): AnalyserNode | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const AudioContextClass =
        window.AudioContext ||
        (window as unknown as { webkitAudioContext?: typeof AudioContext })
            .webkitAudioContext;

    if (!AudioContextClass) {
        return null;
    }

    try {
        if (!audioContext || audioContext.state === 'closed') {
            audioContext = new AudioContextClass();
            analyserNode = null;
            sourceNode = null;
            connectedElement = null;
        }

        resumeContextIfNeeded(audioContext);

        if (!analyserNode) {
            analyserNode = audioContext.createAnalyser();
            analyserNode.fftSize = 64;
            analyserNode.smoothingTimeConstant = 0.2;
            // Analyser feeds the destination once; each source connects to the
            // analyser. This is created exactly once for the whole app.
            analyserNode.connect(audioContext.destination);
        }

        if (sourceNode && connectedElement !== audio) {
            // The graph is bound to a previous element (destroyAudio() created a
            // fresh element). Tear the old source down so the shared context does
            // not keep routing a discarded element to the speakers.
            try {
                sourceNode.disconnect();
            } catch {
                // Ignore disconnect errors
            }

            sourceNode = null;
        }

        const currentOrigin = (() => {
            try {
                const src = audio.currentSrc || audio.src;

                // During re-init the source is briefly reset to '' (setAudioSource
                // detaches the old src before assigning the new one). A stream
                // whose origin we cannot yet observe must not be misjudged as
                // cross-origin — that would silently disarm dead-air detection.
                if (!src) {
                    return window.location.origin;
                }

                return new URL(src, window.location.origin).origin;
            } catch {
                return window.location.origin;
            }
        })();

        // Web Audio deliberately returns a flat all-128 waveform for media that
        // is served cross-origin without CORS headers and outputs CORS console
        // warnings when a MediaElementAudioSourceNode is attached. Direct or
        // redirected cross-origin stream URLs cannot be safely observed via
        // Web Audio, so skip source creation and monitoring gracefully.
        const isSameOrigin = currentOrigin === window.location.origin;
        const isCorsSafe = isSameOrigin || audio.crossOrigin === 'anonymous';

        if (!isCorsSafe) {
            isCrossOriginProbe = true;

            return null;
        }

        isCrossOriginProbe = false;

        if (!sourceNode || connectedElement !== audio) {
            try {
                sourceNode = audioContext.createMediaElementSource(audio);
                sourceNode.connect(analyserNode);
                connectedElement = audio;
            } catch {
                isCrossOriginProbe = true;

                return null;
            }
        }

        return analyserNode;
    } catch {
        // Restricted environment (e.g. a cross-origin stream whose source cannot
        // be created) — monitoring is skipped entirely rather than mis-reporting
        // dead air for a stream we cannot observe.
        return null;
    }
}

/**
 * Calculate the average waveform deviation from 128 (center point in 8-bit
 * unsigned PCM). Values < 1.0 indicate silent or dead air stream.
 */
export function calculateWaveformAmplitude(data: Uint8Array): number {
    if (data.length === 0) {
        return 0;
    }

    let sum = 0;

    for (let i = 0; i < data.length; i++) {
        sum += Math.abs(data[i] - 128);
    }

    return sum / data.length;
}

export function useAudioSilenceDetector() {
    function stopMonitoring(): void {
        if (checkInterval) {
            clearInterval(checkInterval);
            checkInterval = null;
        }

        consecutiveSilenceSec = 0;
        silenceDuration.value = 0;
        hasTriggered = false;
        isMonitoring.value = false;
        isCrossOriginProbe = false;
        currentStation = null;
        silenceCallback = null;
    }

    function startMonitoring(
        audio: HTMLAudioElement,
        station: PlayerStation,
        onSilenceDetected: (station: PlayerStation) => void,
    ): void {
        stopMonitoring();

        currentStation = station;
        silenceCallback = onSilenceDetected;
        isMonitoring.value = true;
        consecutiveSilenceSec = 0;
        silenceDuration.value = 0;
        hasTriggered = false;

        const analyser = getOrCreateAudioNodes(audio);

        if (!analyser) {
            // Cannot observe the waveform (no Web Audio / restricted env) — the
            // detector stays armed but never fires, so no false dead-air reports.
            return;
        }

        resumeContextIfNeeded(audioContext);

        const dataArray = new Uint8Array(analyser.frequencyBinCount);

        checkInterval = setInterval(() => {
            if (!isMonitoring.value || !currentStation) {
                return;
            }

            // A non-CORS cross-origin stream reports flat silence no matter
            // what — disarm the detector so it never mis-reports dead air.
            if (isCrossOriginProbe) {
                consecutiveSilenceSec = 0;
                silenceDuration.value = 0;

                return;
            }

            // Never count user-initiated pause, mute, zero volume, or ducked playback as dead air.
            if (audio.paused || audio.muted || audio.volume <= 0.05) {
                consecutiveSilenceSec = 0;
                silenceDuration.value = 0;

                return;
            }

            resumeContextIfNeeded(audioContext);

            // The AudioContext can stay suspended until a user gesture resumes
            // it; a suspended analyser always reads flat silence, so a suspended
            // context must never be counted as dead air.
            if (!audioContext || audioContext.state !== 'running') {
                consecutiveSilenceSec = 0;
                silenceDuration.value = 0;

                return;
            }

            // A stream that has not started delivering media yet (buffering,
            // currentTime still 0) is owned by the load/waiting timeouts, not
            // by the silence detector.
            if (audio.currentTime <= 0) {
                consecutiveSilenceSec = 0;
                silenceDuration.value = 0;

                return;
            }

            try {
                analyser.getByteTimeDomainData(dataArray);
                const amplitude = calculateWaveformAmplitude(dataArray);

                if (amplitude >= 1.0) {
                    // Audio waveform observed -> stream is verified audible.
                    consecutiveSilenceSec = 0;
                    silenceDuration.value = 0;
                    hasTriggered = false;
                } else {
                    // Only count silence once the stream has started advancing.
                    // A silent-from-start stream (off-air broadcast) is exactly
                    // what this detector exists to catch, so the counter starts
                    // on the first flat sample after currentTime > 0.
                    consecutiveSilenceSec += 1;
                    silenceDuration.value = consecutiveSilenceSec;

                    if (
                        consecutiveSilenceSec >= SILENCE_LIMIT_SEC &&
                        !hasTriggered &&
                        silenceCallback &&
                        currentStation
                    ) {
                        hasTriggered = true;
                        silenceCallback(currentStation);
                    }
                }
            } catch {
                // Ignore sampling errors
            }
        }, 1000);
    }

    function resetAudioNodesForTesting(): void {
        stopMonitoring();
        resumeInFlight = false;

        // Tear the graph down only when the detector is not mid-session. A
        // `MediaElementAudioSourceNode` is permanently bound to its element —
        // once created it can never be recreated on the same element, so this
        // reset must only run between test cases that use fresh elements.
        if (sourceNode) {
            try {
                sourceNode.disconnect();
            } catch {}

            sourceNode = null;
        }

        analyserNode = null;
        audioContext = null;
        connectedElement = null;
        isCrossOriginProbe = false;
    }

    return {
        isMonitoring,
        silenceDuration,
        startMonitoring,
        stopMonitoring,
        calculateWaveformAmplitude,
        resetAudioNodesForTesting,
    };
}
