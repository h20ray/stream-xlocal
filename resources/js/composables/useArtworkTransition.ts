import { onUnmounted, readonly, ref, watch } from 'vue';
import type { Ref } from 'vue';

export interface ArtworkTransitionState {
    /** URL currently shown (fully loaded, never broken). */
    displayUrl: string | null;
    /** URL of the incoming image while it is preloading. */
    pendingUrl: string | null;
    /** True during the CSS crossfade window. */
    isTransitioning: boolean;
    /** True while the incoming image is being downloaded. */
    isLoading: boolean;
}

/**
 * Duration constants (ms).
 *
 * CROSS_FADE_MS   – opacity transition time in CSS (keep in sync with
 *                   the `duration-[Xms]` Tailwind class in the template).
 * COLOR_DELAY_MS  – how long to wait after crossfade starts before
 *                   signalling the theme system to extract a new colour,
 *                   so the accent never leads the image.
 */
export const CROSS_FADE_MS = 300;
export const LOGO_TO_ART_MS = 400; // first real art after logo, feels weightier
export const COLOR_DELAY_MS = 100;

export interface UseArtworkTransitionOptions {
    /** Fallback shown when the resolved URL is null or fails to load. */
    fallbackUrl?: Ref<string | null> | (() => string | null);
}

/**
 * Manages artwork transitions with preload-gate crossfade.
 *
 * - New image is loaded in the background before it is ever shown.
 * - Race conditions handled via an incrementing requestId token.
 * - Broken images fall back silently to `fallbackUrl`, then to null.
 * - Emits `onReady` callback when the crossfade is about to start —
 *   used by `usePlayerTheme` to delay colour extraction.
 */
export function useArtworkTransition(
    sourceUrl: Ref<string | null>,
    options: UseArtworkTransitionOptions = {},
) {
    const { fallbackUrl } = options;

    // ── State ────────────────────────────────────────────────────────────────

    /** What is currently rendered on-screen (layer A). */
    const layerA = ref<string | null>(null);
    /** What is fading in (layer B). */
    const layerB = ref<string | null>(null);
    /** Which layer is "active" (on top, opacity 1). */
    const activeLayer = ref<'a' | 'b'>('a');

    const isTransitioning = ref(false);
    const isLoading = ref(false);

    /** Resolved URL currently on display (convenience for templates). */
    const displayUrl = ref<string | null>(null);

    // ── Cancellation token ───────────────────────────────────────────────────

    let requestId = 0;
    let delayTimer: ReturnType<typeof setTimeout> | null = null;
    let transitionTimer: ReturnType<typeof setTimeout> | null = null;
    let colorDelayTimer: ReturnType<typeof setTimeout> | null = null;

    /** Callbacks that fire when a new image has crossfaded in. */
    const readyCallbacks = new Set<(url: string) => void>();

    function onReady(cb: (url: string) => void): () => void {
        readyCallbacks.add(cb);

        return () => readyCallbacks.delete(cb);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    function getFallback(): string | null {
        if (!fallbackUrl) {
            return null;
        }

        return typeof fallbackUrl === 'function'
            ? fallbackUrl()
            : fallbackUrl.value;
    }

    function clearTimers(): void {
        if (delayTimer !== null) {
            clearTimeout(delayTimer);
            delayTimer = null;
        }

        if (transitionTimer !== null) {
            clearTimeout(transitionTimer);
            transitionTimer = null;
        }

        if (colorDelayTimer !== null) {
            clearTimeout(colorDelayTimer);
            colorDelayTimer = null;
        }
    }

    /**
     * Determine the transition duration.
     * The first real album art (replacing a logo / null) gets a slightly
     * longer crossfade so the swap feels intentional, not abrupt.
     */
    function duration(incomingUrl: string | null): number {
        const wasNull =
            displayUrl.value === null || displayUrl.value === getFallback();

        return wasNull && incomingUrl !== null ? LOGO_TO_ART_MS : CROSS_FADE_MS;
    }

    // ── Core transition logic ────────────────────────────────────────────────

    function commitTransition(url: string | null, ms: number): void {
        isTransitioning.value = true;

        // Write the incoming URL into the inactive layer.
        if (activeLayer.value === 'a') {
            layerB.value = url;
        } else {
            layerA.value = url;
        }

        // Wait a small delay so the browser registers the element in the DOM at opacity 0
        delayTimer = setTimeout(() => {
            delayTimer = null;

            // Flip the active layer to trigger the CSS transition
            activeLayer.value = activeLayer.value === 'a' ? 'b' : 'a';

            // After the transition completes, update displayUrl, stop transitioning, and clean up the inactive layer
            transitionTimer = setTimeout(() => {
                displayUrl.value = url;
                isTransitioning.value = false;

                // Clear the inactive layer to prune the DOM
                if (activeLayer.value === 'a') {
                    layerB.value = null;
                } else {
                    layerA.value = null;
                }

                transitionTimer = null;

                if (url) {
                    colorDelayTimer = setTimeout(() => {
                        readyCallbacks.forEach((cb) => cb(url));
                        colorDelayTimer = null;
                    }, COLOR_DELAY_MS);
                }
            }, ms);
        }, 30);
    }

    function loadAndTransition(url: string | null): void {
        const id = ++requestId;
        clearTimers();

        if (!url) {
            const fb = getFallback();
            commitTransition(fb, CROSS_FADE_MS);
            isLoading.value = false;

            return;
        }

        isLoading.value = true;

        const img = new Image();

        img.onload = () => {
            if (id !== requestId) {
                return;
            }

            isLoading.value = false;
            const ms = duration(url);
            commitTransition(url, ms);
        };

        img.onerror = () => {
            if (id !== requestId) {
                return;
            }

            isLoading.value = false;
            const fb = getFallback();

            if (fb && fb !== url && fb !== displayUrl.value) {
                const fbImg = new Image();
                fbImg.onload = () => {
                    if (id === requestId) {
                        commitTransition(fb, CROSS_FADE_MS);
                    }
                };
                fbImg.onerror = () => {
                    if (id === requestId) {
                        commitTransition(null, CROSS_FADE_MS);
                    }
                };
                fbImg.src = fb;
            } else {
                commitTransition(null, CROSS_FADE_MS);
            }
        };

        img.src = url;
    }

    function reset(): void {
        requestId = ++requestId;
        clearTimers();
        isLoading.value = false;
        isTransitioning.value = false;
        displayUrl.value = null;
        const fb = getFallback();
        layerA.value = fb;
        layerB.value = null;
        activeLayer.value = 'a';

        if (fb) {
            displayUrl.value = fb;
        }

        const currentSource = sourceUrl.value;

        if (currentSource && currentSource !== fb) {
            loadAndTransition(currentSource);
        }
    }

    /**
     * Invalidate the currently displayed layer when its <img> fails to decode
     * (broken URL that passed the preload gate). Clears the visible layer and
     * advances requestId so any in-flight load cannot re-show the broken art.
     */
    function invalidate(): void {
        requestId = ++requestId;
        clearTimers();
        isLoading.value = false;
        isTransitioning.value = false;
        displayUrl.value = null;
        layerA.value = null;
        layerB.value = null;
        activeLayer.value = 'a';
    }

    // ── Watcher ──────────────────────────────────────────────────────────────

    watch(
        sourceUrl,
        (url) => {
            // Skip if the URL is identical to what is already displayed.
            if (url === displayUrl.value) {
                return;
            }

            loadAndTransition(url);
        },
        { immediate: true },
    );

    // Sync fallback into layer A on first mount if the watcher's immediate
    // call didn't already set it (sourceUrl was null and fallback exists).
    if (layerA.value === null && displayUrl.value === null) {
        const fb = getFallback();

        if (fb) {
            layerA.value = fb;
            displayUrl.value = fb;
        }
    }

    // ── Cleanup ───────────────────────────────────────────────────────────────

    onUnmounted(() => {
        requestId = Number.MAX_SAFE_INTEGER; // invalidate any pending loads
        clearTimers();
        readyCallbacks.clear();
    });

    // ── Public API ───────────────────────────────────────────────────────────

    return {
        /** URL for the "bottom" layer (always rendered). */
        layerA: readonly(layerA),
        /** URL for the "top" layer (always rendered, opacity controlled). */
        layerB: readonly(layerB),
        /** Which layer should have opacity 1 at rest. */
        activeLayer: readonly(activeLayer),
        /** Convenience — the URL currently on screen. */
        displayUrl: readonly(displayUrl),
        isTransitioning: readonly(isTransitioning),
        isLoading: readonly(isLoading),
        /** Register a callback fired after each successful crossfade. */
        onReady,
        /**
         * Hard-reset layer state for a new play session.
         * Call this before a new station starts so stale displayUrl from
         * the previous session doesn't cause a backward crossfade.
         */
        reset,
        invalidate,
    };
}
