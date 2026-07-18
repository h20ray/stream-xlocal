import { computed, ref, watch } from 'vue';
import { extractPalette, pickAccent, wcagForeground, ensureContrast } from '@/lib/colorPalette';
import { useAppearance } from './useAppearance';
import { state } from './usePlayerStore';

// ── Module-level reactive state ───────────────────────────────────────────────
// Kept module-level (not inside the composable) so a single extraction runs
// regardless of how many components call usePlayerTheme().
const rawArtworkColor = ref<string | null>(null);
const brandAccent  = computed(() => state.station?.primaryColor  ?? null);
const brandSecondary = computed(() => state.station?.secondaryColor ?? null);

function readCssVar(name: string): string {
    if (typeof document === 'undefined') {
return '';
}

    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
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
    const palette = await extractPalette(url);
    const accent  = pickAccent(palette);

    // Guard: ignore stale extractions that arrived after the artwork changed.
    const isStillCurrent =
        state.metadata.artworkUrl === url ||
        state.station?.logoUrl    === url;

    if (!isStillCurrent) {
return;
}

    rawArtworkColor.value = accent;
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

// ── Public API ────────────────────────────────────────────────────────────────

export function usePlayerTheme() {
    const { resolvedAppearance } = useAppearance();

    const artworkColor = computed((): string | null => {
        const raw = rawArtworkColor.value;

        if (!raw) {
return null;
}

        const theme = resolvedAppearance.value;
        const fallbackBg = theme === 'dark' ? '#1f2937' : '#ffffff';
        const bg = readCssVar('--card') || fallbackBg;

        return ensureContrast(raw, bg, 3.0);
    });

    /** Priority: palette accent → station brand → system primary CSS var */
    const accentColor = computed((): string =>
        artworkColor.value
        ?? brandAccent.value
        ?? (readCssVar('--primary') || '#7c3aed'),
    );

    /** Darkened/shifted variant for secondary use (progress fill, hover states) */
    const secondaryColor = computed((): string =>
        artworkColor.value
        ?? brandSecondary.value
        ?? (readCssVar('--secondary') || '#3b82f6'),
    );

    /**
     * '#ffffff' or '#000000' — whichever has better WCAG contrast against
     * accentColor. Used for text/icons placed on top of accent-coloured surfaces.
     */
    const accentForeground = computed((): string =>
        wcagForeground(accentColor.value),
    );

    return {
        accentColor,
        accentForeground,
        secondaryColor,
    };
}
