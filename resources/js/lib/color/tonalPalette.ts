import {
    Hct,
    hexFromArgb,
    TonalPalette,
} from '@material/material-color-utilities';

/** The Material-3 tonal palette stops. */
export const TONAL_STOPS = [
    0, 10, 20, 30, 40, 50, 60, 70, 80, 90, 95, 99, 100,
] as const;

export interface HctSeed {
    hue: number;
    chroma: number;
    /** Perceptual tone 0-100 of the seed itself. */
    tone: number;
}

/**
 * Resolve a hex seed into its HCT (hue/chroma/tone) values using Material's
 * reference CAM16 implementation. Returns null for unparseable colors.
 */
export function seedToHct(seedHex: string): HctSeed | null {
    try {
        const hct = Hct.fromInt(parseHexToArgb(seedHex));

        return {
            hue: hct.hue,
            chroma: hct.chroma,
            tone: hct.tone,
        };
    } catch {
        return null;
    }
}

/**
 * Parse a #rrggbb / #rgb hex into an ARGB int (Material argbFromHex semantics).
 * Any other length (4/5-char "#rgba"-style strings, garbage) is invalid and
 * returns NaN so seedToHct's try/catch treats it as unparseable.
 */
export function parseHexToArgb(hex: string): number {
    const clean = hex.trim().replace(/^#/, '');

    if (clean.length === 3) {
        const r = clean[0] ?? '0';
        const g = clean[1] ?? '0';
        const b = clean[2] ?? '0';

        return parseInt(`ff${r}${r}${g}${g}${b}${b}`, 16);
    }

    if (clean.length !== 6 || !/^[0-9a-f]{6}$/i.test(clean)) {
        return Number.NaN;
    }

    return parseInt(`ff${clean}`, 16);
}

/**
 * Generate an M3-style 13-stop tonal palette from a seed hex color using the
 * real HCT/CAM16 tonal-palette algorithm. Every stop keeps the seed hue and
 * chroma; only tone varies.
 */
export function generateTonalPalette(
    seedHex: string,
    opts?: { stops?: readonly number[] },
): Record<number, string> {
    const seed = seedToHct(seedHex);

    if (!seed) {
        return {};
    }

    const palette = TonalPalette.fromHueAndChroma(seed.hue, seed.chroma);
    const stops = opts?.stops ?? TONAL_STOPS;

    return Object.fromEntries(
        stops.map((t) => [t, hexFromArgb(palette.tone(t))]),
    );
}
