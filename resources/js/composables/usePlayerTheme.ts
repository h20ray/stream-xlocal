import { computed, ref, watch } from 'vue';
import {
    extractPalette,
    pickAccent,
    wcagForeground,
    ensureContrast,
} from '@/lib/colorPalette';
import { useAppearance } from './useAppearance';
import { state } from './useXLocalPlayer';

// ── Module-level reactive state ───────────────────────────────────────────────
// Kept module-level (not inside the composable) so a single extraction runs
// regardless of how many components call usePlayerTheme().
const rawArtworkColor = ref<string | null>(null);
const brandAccent = computed(() => state.station?.primaryColor ?? null);
const brandSecondary = computed(() => state.station?.secondaryColor ?? null);

function readCssVar(name: string): string {
    if (typeof document === 'undefined') {
        return '';
    }

    return getComputedStyle(document.documentElement)
        .getPropertyValue(name)
        .trim();
}

// ── Palette extraction ────────────────────────────────────────────────────────

/**
 * Called by useArtworkTransition's onReady hook — fires after the crossfade
 * has started (COLOR_DELAY_MS after it begins), so the accent colour
 * transition always trails the image rather than leading it.
 *
 * Uses the full bucket-based palette extractor from colorPalette.ts:
 *   32×32 downsample → HSL bucketing (vibrant/muted/dark/light)
 *   → dominant-hue selection per bucket → pickAccent priority order
 *   → ensureContrast against the card background
 *
 * Falls back gracefully to null on CORS failure or canvas unavailability.
 */
export async function notifyArtworkReady(url: string): Promise<void> {
    if (!url) {
        return;
    }

    // Skip cross-origin extraction to prevent CORS console errors. Same-origin
    // storage URLs (the app's own /storage/...) extract cleanly regardless of
    // which hostname serves them, so compare against the live origin instead of
    // a hardcoded domain — a hardcoded host broke staging/CDN setups and leaked
    // into dev builds.
    if (typeof window !== 'undefined') {
        try {
            const parsed = new URL(url, window.location.origin);

            if (parsed.origin !== window.location.origin) {
                rawArtworkColor.value = null;

                return;
            }
        } catch {
            // Malformed URL — nothing to extract.
            rawArtworkColor.value = null;

            return;
        }
    }

    try {
        const palette = await extractPalette(url);
        const accent = pickAccent(palette);

        // Guard: ignore stale extractions that arrived after the artwork changed.
        const isStillCurrent =
            state.metadata.artworkUrl === url || state.station?.logoUrl === url;

        if (!isStillCurrent) {
            return;
        }

        rawArtworkColor.value = accent;
    } catch {
        rawArtworkColor.value = null;
    }
}

// Reset colour when the station changes — new station starts neutral
// so the brand colour shows until the first artwork extraction completes.
watch(
    () => state.station?.id,
    () => {
        rawArtworkColor.value = null;
    },
);

// Clear when artwork is explicitly removed (track goes Offline/Unknown).
watch(
    () => state.metadata.artworkUrl,
    (url) => {
        if (!url) {
            rawArtworkColor.value = null;
        }
    },
);

// Save original theme-color meta tag if present
let originalThemeColor: string | null = null;

if (typeof document !== 'undefined') {
    const meta = document.querySelector('meta[name="theme-color"]');

    if (meta) {
        originalThemeColor = meta.getAttribute('content');
    }
}

// ── Public API ────────────────────────────────────────────────────────────────

export function usePlayerTheme() {
    const { resolvedAppearance } = useAppearance();

    const themeBg = computed((): string => {
        return resolvedAppearance.value === 'dark' ? '#09090b' : '#ffffff';
    });

    /** Priority: palette accent → station brand → system primary CSS var */
    const accentColor = computed((): string => {
        const raw =
            rawArtworkColor.value ??
            brandAccent.value ??
            (readCssVar('--primary') || '#7c3aed');

        return ensureContrast(raw, themeBg.value, 3.0);
    });

    /** High-contrast text accent color for overlay text (must satisfy 4.5 contrast) */
    const textAccentColor = computed((): string => {
        const raw =
            rawArtworkColor.value ??
            brandAccent.value ??
            (readCssVar('--primary') || '#7c3aed');

        return ensureContrast(raw, themeBg.value, 4.5);
    });

    /** Darkened/shifted variant for secondary use (progress fill, hover states) */
    const secondaryColor = computed((): string => {
        const raw =
            rawArtworkColor.value ??
            brandSecondary.value ??
            (readCssVar('--secondary') || '#3b82f6');

        return ensureContrast(raw, themeBg.value, 3.0);
    });

    /**
     * '#ffffff' or '#000000' — whichever has better WCAG contrast against
     * accentColor. Used for text/icons placed on top of accent-coloured surfaces.
     */
    const accentForeground = computed((): string =>
        wcagForeground(accentColor.value),
    );

    watch(
        () => [state.station, accentColor.value] as const,
        ([station, color]) => {
            if (typeof document === 'undefined') {
                return;
            }

            let meta = document.querySelector('meta[name="theme-color"]');

            if (!meta) {
                meta = document.createElement('meta');
                meta.setAttribute('name', 'theme-color');
                document.head.appendChild(meta);
            }

            if (station && color) {
                meta.setAttribute('content', color);
            } else if (originalThemeColor) {
                meta.setAttribute('content', originalThemeColor);
            } else {
                meta.removeAttribute('content');
            }
        },
        { immediate: true },
    );

    return {
        accentColor,
        accentForeground,
        secondaryColor,
        textAccentColor,
    };
}
