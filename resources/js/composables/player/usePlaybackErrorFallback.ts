import { usePage } from '@inertiajs/vue3';
import { getCurrentInstance, ref, watch } from 'vue';
import { translate } from '@/lib/i18n';
import { fallbackCandidates as fallbackCandidatesRoute } from '@/routes/radio';
import { stationToPlayerStation } from './stationToPlayerStation';
import type { StationLike } from './stationToPlayerStation';
import type { PlayerStation } from './types';

export type FallbackReason = 'error' | 'silence';

export interface FallbackModalState {
    isOpen: boolean;
    failedStation: PlayerStation | null;
    candidatePool: PlayerStation[];
    verifiedStation: PlayerStation | null;
    isVerifying: boolean;
    countdown: number;
    fallbackReason: FallbackReason;
}

const FALLBACK_COUNTDOWN_SEC = 30;

const isModalOpen = ref(false);
const failedStation = ref<PlayerStation | null>(null);
const candidatePool = ref<PlayerStation[]>([]);
const verifiedStation = ref<PlayerStation | null>(null);
const isVerifying = ref(false);
const countdown = ref(FALLBACK_COUNTDOWN_SEC);
const fallbackReason = ref<FallbackReason>('error');

let countdownTimer: ReturnType<typeof setInterval> | null = null;
let activeFetchController: AbortController | null = null;
let autoPlayCallback: ((station: PlayerStation) => void) | null = null;

/**
 * Cached Inertia page reference captured when usePlaybackErrorFallback() is
 * invoked inside a component's setup(). Avoids calling usePage() at module top
 * level (outside Vue setup), which causes inject() warnings and stale props.
 */
let capturedPage: ReturnType<typeof usePage> | null = null;

/**
 * Test-only seam to inject the WhatsApp support number without an Inertia page
 * (unit tests run outside the app). Mirrors the composable's other test seams.
 */
let whatsappNumberTestOverride: string | null = null;

/**
 * Perform a lightweight, muted in-memory audio probe on a candidate station
 * stream. Resolves true as soon as audio data can be played; resolves false on
 * error or timeout. Each probe owns its own `<audio>` element and cleans it up
 * before resolving, so concurrent/serial probes cannot clobber each other.
 */
export function probeCandidate(
    station: PlayerStation,
    timeoutMs = 4000,
): Promise<boolean> {
    if (typeof window === 'undefined' || typeof Audio === 'undefined') {
        return Promise.resolve(true);
    }

    return new Promise((resolve) => {
        let settled = false;
        const audio = new Audio();
        const timeout = window.setTimeout(() => {
            if (settled) {
                return;
            }

            settled = true;
            cleanup();
            resolve(false);
        }, timeoutMs);

        audio.preload = 'auto';
        audio.muted = true;
        audio.volume = 0;

        function cleanup(): void {
            window.clearTimeout(timeout);
            audio.removeEventListener('canplay', onReady);
            audio.removeEventListener('loadeddata', onReady);
            audio.removeEventListener('playing', onReady);
            audio.removeEventListener('error', onError);
            audio.pause();

            if (typeof audio.removeAttribute === 'function') {
                audio.removeAttribute('src');
            } else {
                audio.src = '';
            }

            if (typeof audio.load === 'function') {
                audio.load();
            }
        }

        function onReady(): void {
            if (settled) {
                return;
            }

            // A cached empty-source "canplay" (zero-length) is not a healthy
            // stream — require the media pipeline to have actual data.
            if (audio.readyState < 2) {
                return;
            }

            settled = true;
            cleanup();
            resolve(true);
        }

        function onError(): void {
            if (settled) {
                return;
            }

            settled = true;
            cleanup();
            resolve(false);
        }

        audio.addEventListener('canplay', onReady, { once: true });
        audio.addEventListener('loadeddata', onReady, { once: true });
        audio.addEventListener('playing', onReady, { once: true });
        audio.addEventListener('error', onError, { once: true });

        try {
            audio.src = station.streamUrl;
            const playPromise = audio.play();

            if (playPromise !== undefined) {
                playPromise.catch(() => {
                    // Ignore autoplay restrictions during muted background probe
                });
            }
        } catch {
            onError();
        }
    });
}

/**
 * Sequentially probe candidate stations until a healthy, playable station is
 * found. Aborts (returns null) if the modal was dismissed mid-sequence.
 */
async function probeCandidateSequence(
    candidates: PlayerStation[],
): Promise<PlayerStation | null> {
    for (const candidate of candidates) {
        if (!isModalOpen.value) {
            return null;
        }

        const isPlayable = await probeCandidate(candidate, 3500);

        if (isPlayable && isModalOpen.value) {
            return candidate;
        }
    }

    // If all candidates fail probing, fallback to the first candidate if
    // available.
    return candidates.length > 0 ? candidates[0] : null;
}

// The fallback modal's `isModalOpen` is a global singleton shared by the player,
// the layout, and the modal component. The user can close the Dialog (ESC / click
// outside) which flips `isModalOpen` directly without going through dismiss();
// that path must reset the probe/timer state. The watch is registered once, at
// module scope, and is idempotent (state is already cleared by dismiss()). It is
// guarded to the client so SSR never installs a watcher with no component.
if (typeof window !== 'undefined') {
    watch(isModalOpen, (open) => {
        if (!open) {
            if (activeFetchController) {
                activeFetchController.abort();
                activeFetchController = null;
            }

            if (countdownTimer) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }

            failedStation.value = null;
            verifiedStation.value = null;
            candidatePool.value = [];
            isVerifying.value = false;
            countdown.value = FALLBACK_COUNTDOWN_SEC;
        }
    });
}

export function usePlaybackErrorFallback() {
    if (getCurrentInstance()) {
        try {
            capturedPage = usePage();
        } catch {
            // Outside Inertia provider
        }
    }

    function stopCountdown(): void {
        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    }

    function dismiss(): void {
        if (activeFetchController) {
            activeFetchController.abort();
            activeFetchController = null;
        }

        stopCountdown();
        isModalOpen.value = false;
        failedStation.value = null;
        verifiedStation.value = null;
        candidatePool.value = [];
        isVerifying.value = false;
        countdown.value = FALLBACK_COUNTDOWN_SEC;
    }

    async function fetchCandidates(
        excludeId: number,
    ): Promise<PlayerStation[]> {
        if (activeFetchController) {
            activeFetchController.abort();
        }

        const controller = new AbortController();
        activeFetchController = controller;

        try {
            const response = await fetch(
                fallbackCandidatesRoute.url({
                    query: { exclude_id: excludeId, limit: 6 },
                }),
                {
                    signal: controller.signal,
                    headers: {
                        Accept: 'application/json',
                    },
                },
            );

            if (!response.ok) {
                return [];
            }

            const data = await response.json();
            const rawStations: StationLike[] = data.stations ?? [];

            return rawStations.map((st) => stationToPlayerStation(st));
        } catch {
            return [];
        } finally {
            // Only release the shared ref if it still points at this request; a
            // newer fetch may have replaced it while this one was in flight.
            if (activeFetchController === controller) {
                activeFetchController = null;
            }
        }
    }

    function executeAutoPlay(): void {
        if (!isModalOpen.value) {
            return;
        }

        const target = verifiedStation.value ?? candidatePool.value[0] ?? null;

        if (target && autoPlayCallback) {
            autoPlayCallback(target);
        }

        dismiss();
    }

    async function verifyAndPrepare(station: PlayerStation): Promise<void> {
        isVerifying.value = true;
        verifiedStation.value = null;

        const candidates = await fetchCandidates(station.id);
        candidatePool.value = candidates;

        if (!isModalOpen.value) {
            return;
        }

        if (candidates.length === 0) {
            isVerifying.value = false;

            if (countdown.value <= 0 && isModalOpen.value) {
                executeAutoPlay();
            }

            return;
        }

        const healthy = await probeCandidateSequence(candidates);

        if (isModalOpen.value) {
            verifiedStation.value = healthy ?? candidates[0] ?? null;
            isVerifying.value = false;

            // If countdown has already reached 0 while probe was finalizing,
            // auto-play now.
            if (countdown.value <= 0 && isModalOpen.value) {
                executeAutoPlay();
            }
        }
    }

    function triggerErrorFallback(
        station: PlayerStation,
        reason: FallbackReason = 'error',
        onAutoPlay?: (station: PlayerStation) => void,
    ): void {
        const isSameFailedStation =
            isModalOpen.value && failedStation.value?.id === station.id;

        // A new failure for the same station while the modal is already open
        // must not stack another countdown/probe cycle — but it must still
        // refresh the reason (a silence that later turns into a hard error).
        if (isSameFailedStation) {
            if (fallbackReason.value !== reason) {
                fallbackReason.value = reason;
            }

            return;
        }

        stopCountdown();

        failedStation.value = station;
        fallbackReason.value = reason;
        isModalOpen.value = true;
        countdown.value = FALLBACK_COUNTDOWN_SEC;
        verifiedStation.value = null;
        isVerifying.value = true;

        if (onAutoPlay) {
            autoPlayCallback = onAutoPlay;
        }

        verifyAndPrepare(station);

        countdownTimer = setInterval(() => {
            if (!isModalOpen.value) {
                stopCountdown();

                return;
            }

            if (countdown.value > 0) {
                countdown.value -= 1;
            }

            if (countdown.value <= 0) {
                stopCountdown();
                executeAutoPlay();
            }
        }, 1000);
    }

    function registerAutoPlayHandler(
        fn: ((station: PlayerStation) => void) | null,
    ): void {
        autoPlayCallback = fn;
    }

    function playVerifiedNow(playFn?: (station: PlayerStation) => void): void {
        const targetFn = playFn ?? autoPlayCallback;

        if (verifiedStation.value && targetFn) {
            const target = verifiedStation.value;
            targetFn(target);
            dismiss();
        } else if (candidatePool.value.length > 0 && targetFn) {
            // If user explicitly clicks while still verifying, take the first
            // candidate immediately.
            const target = candidatePool.value[0];
            targetFn(target);
            dismiss();
        }
    }

    function getWhatsAppSupportNumber(): string {
        if (whatsappNumberTestOverride) {
            return whatsappNumberTestOverride;
        }

        let currentPage = capturedPage;

        if (!currentPage && getCurrentInstance()) {
            try {
                currentPage = usePage();
                capturedPage = currentPage;
            } catch {
                currentPage = null;
            }
        }

        const raw = (
            currentPage?.props as
                | {
                      siteSettings?: { radio_cs_whatsapp_number?: string };
                  }
                | undefined
        )?.siteSettings?.radio_cs_whatsapp_number;

        if (raw && typeof raw === 'string') {
            const digits = raw.replace(/\D/g, '').replace(/^0/, '62');

            if (digits) {
                return digits;
            }
        }

        return '6289615297777';
    }

    function setWhatsAppNumberForTesting(value: string | null): void {
        whatsappNumberTestOverride = value;
    }

    function contactCS(): void {
        // The support message is a fixed template (no per-station interpolation),
        // so the message is fetched without params.
        const rawMessage = translate('player.contact_cs_message');
        const encoded = encodeURIComponent(rawMessage);
        const phone = getWhatsAppSupportNumber();
        const url = `https://wa.me/${phone}?text=${encoded}`;

        if (typeof window !== 'undefined') {
            window.open(url, '_blank', 'noopener,noreferrer');
        }

        dismiss();
    }

    return {
        isModalOpen,
        failedStation,
        fallbackReason,
        candidatePool,
        verifiedStation,
        isVerifying,
        countdown,
        triggerErrorFallback,
        registerAutoPlayHandler,
        playVerifiedNow,
        contactCS,
        dismiss,
        // For testing/mocking
        probeCandidate,
        probeCandidateSequence,
        setWhatsAppNumberForTesting,
    };
}
