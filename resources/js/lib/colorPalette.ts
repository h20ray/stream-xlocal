/**
 * Artwork colour palette extractor.
 *
 * Extracts a structured palette from an image URL using a canvas-based
 * median-cut inspired approach:
 *
 *   1. Downsample the image to a small grid (32×32) — fast, representative.
 *   2. Collect all opaque pixels, convert each to HSL.
 *   3. Bucket pixels into: vibrant, darkVibrant, lightVibrant, muted,
 *      darkMuted, lightMuted — using HSL thresholds.
 *   4. Pick the dominant colour per bucket by frequency.
 *   5. Fall through to a weighted-average fallback if a bucket is empty.
 *
 * All functions are pure (no Vue reactivity) and can be used outside
 * composables. The main entry point is `extractPalette(url)`.
 *
 * CORS note: the image must be same-origin or have CORS headers. The
 * backend ArtworkStorageService ensures all stored artwork is served from
 * the same origin, which is why Phase 3 must run before Phase 4.
 */

export interface Palette {
    vibrant: string | null;
    darkVibrant: string | null;
    lightVibrant: string | null;
    muted: string | null;
    darkMuted: string | null;
    lightMuted: string | null;
}

interface HSL {
    h: number;
    s: number;
    l: number;
}
interface Pixel {
    r: number;
    g: number;
    b: number;
    hsl: HSL;
}

// ── HSL conversion ────────────────────────────────────────────────────────────

function rgbToHsl(r: number, g: number, b: number): HSL {
    const rn = r / 255;
    const gn = g / 255;
    const bn = b / 255;
    const max = Math.max(rn, gn, bn);
    const min = Math.min(rn, gn, bn);
    const l = (max + min) / 2;

    if (max === min) {
        return { h: 0, s: 0, l };
    }

    const d = max - min;
    const s = l > 0.5 ? d / (2 - max - min) : d / (max + min);

    let h = 0;

    switch (max) {
        case rn:
            h = ((gn - bn) / d + (gn < bn ? 6 : 0)) / 6;
            break;
        case gn:
            h = ((bn - rn) / d + 2) / 6;
            break;
        case bn:
            h = ((rn - gn) / d + 4) / 6;
            break;
    }

    return { h, s, l };
}

export function hslToHex(h: number, s: number, l: number): string {
    const a = s * Math.min(l, 1 - l);
    const f = (n: number): string => {
        const k = (n + h * 12) % 12;
        const c = l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1));

        return Math.round(255 * c)
            .toString(16)
            .padStart(2, '0');
    };

    return `#${f(0)}${f(8)}${f(4)}`;
}

export function hexToRgb(
    hex: string,
): { r: number; g: number; b: number } | null {
    const m = hex.match(/^#([0-9a-f]{3,8})$/i)?.[1];

    if (!m) {
        return null;
    }

    const full =
        m.length === 3
            ? m
                  .split('')
                  .map((c) => c + c)
                  .join('')
            : m.padEnd(6, '0');

    return {
        r: parseInt(full.slice(0, 2), 16),
        g: parseInt(full.slice(2, 4), 16),
        b: parseInt(full.slice(4, 6), 16),
    };
}

export function colorToRgb(
    colorStr: string,
): { r: number; g: number; b: number } | null {
    if (!colorStr) {
        return null;
    }

    const cleanStr = colorStr.trim();

    if (cleanStr.toLowerCase().startsWith('rgb')) {
        const match = cleanStr.match(
            /rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)/i,
        );

        if (match) {
            return {
                r: Math.min(255, Math.max(0, Math.round(parseFloat(match[1])))),
                g: Math.min(255, Math.max(0, Math.round(parseFloat(match[2])))),
                b: Math.min(255, Math.max(0, Math.round(parseFloat(match[3])))),
            };
        }
    }

    const hslMatch = cleanStr.match(
        /^(?:hsla?\(\s*)?([\d.]+)[,\s]+([\d.]+)%?[,\s]+([\d.]+)%?\)?$/i,
    );

    if (
        hslMatch &&
        (cleanStr.toLowerCase().startsWith('hsl') || cleanStr.includes('%'))
    ) {
        const h = parseFloat(hslMatch[1]) / 360;
        const s = parseFloat(hslMatch[2]) / 100;
        const l = parseFloat(hslMatch[3]) / 100;

        const a = s * Math.min(l, 1 - l);
        const f = (n: number): number => {
            const k = (n + h * 12) % 12;
            const c = l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1));

            return Math.round(255 * c);
        };

        return { r: f(0), g: f(8), b: f(4) };
    }

    return hexToRgb(cleanStr);
}

// ── Bucket thresholds ─────────────────────────────────────────────────────────
// Each bucket is defined by [saturation_min, lightness_min, lightness_max].
// Vibrant buckets require high saturation; muted allow lower saturation.

const BUCKETS = {
    vibrant: { sMin: 0.35, lMin: 0.3, lMax: 0.7 },
    darkVibrant: { sMin: 0.35, lMin: 0.0, lMax: 0.3 },
    lightVibrant: { sMin: 0.35, lMin: 0.7, lMax: 1.0 },
    muted: { sMin: 0.1, lMin: 0.3, lMax: 0.7 },
    darkMuted: { sMin: 0.1, lMin: 0.0, lMax: 0.3 },
    lightMuted: { sMin: 0.1, lMin: 0.7, lMax: 1.0 },
} as const;

type BucketKey = keyof typeof BUCKETS;

function bucketFor(hsl: HSL): BucketKey | null {
    for (const [key, t] of Object.entries(BUCKETS) as [
        BucketKey,
        (typeof BUCKETS)[BucketKey],
    ][]) {
        if (hsl.s >= t.sMin && hsl.l >= t.lMin && hsl.l < t.lMax) {
            return key;
        }
    }

    return null;
}

// ── Dominant colour per bucket ────────────────────────────────────────────────
// We quantise hue to 36 bins (10° each) and pick the bin with the most pixels.

function dominantInBucket(pixels: Pixel[]): string | null {
    if (pixels.length === 0) {
        return null;
    }

    // Quantise hue to 36 bins
    const bins = new Array<{
        sumR: number;
        sumG: number;
        sumB: number;
        count: number;
    }>(36)
        .fill(null as any)
        .map(() => ({ sumR: 0, sumG: 0, sumB: 0, count: 0 }));

    for (const p of pixels) {
        const bin = Math.floor(p.hsl.h * 36) % 36;
        bins[bin].sumR += p.r;
        bins[bin].sumG += p.g;
        bins[bin].sumB += p.b;
        bins[bin].count++;
    }

    // Find the bin with the most pixels
    let best = -1;
    let bestCount = 0;

    for (let i = 0; i < 36; i++) {
        if (bins[i].count > bestCount) {
            bestCount = bins[i].count;
            best = i;
        }
    }

    if (best < 0 || bestCount === 0) {
        return null;
    }

    const b = bins[best];
    const r = Math.round(b.sumR / b.count);
    const g = Math.round(b.sumG / b.count);
    const bb = Math.round(b.sumB / b.count);

    return `#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${bb.toString(16).padStart(2, '0')}`;
}

// ── Canvas sampling ───────────────────────────────────────────────────────────

const SAMPLE_SIZE = 32; // downsample to 32×32 grid

function samplePixels(img: HTMLImageElement): Pixel[] {
    const canvas = document.createElement('canvas');
    canvas.width = SAMPLE_SIZE;
    canvas.height = SAMPLE_SIZE;
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        return [];
    }

    ctx.drawImage(img, 0, 0, SAMPLE_SIZE, SAMPLE_SIZE);
    const { data } = ctx.getImageData(0, 0, SAMPLE_SIZE, SAMPLE_SIZE);

    const pixels: Pixel[] = [];

    for (let i = 0; i < data.length; i += 4) {
        const a = data[i + 3];

        if (a < 128) {
            continue;
        } // skip transparent/semi-transparent

        const r = data[i];
        const g = data[i + 1];
        const b = data[i + 2];

        pixels.push({ r, g, b, hsl: rgbToHsl(r, g, b) });
    }

    return pixels;
}

// ── Fallback: weighted average of all pixels by saturation ───────────────────

function weightedAverageColor(pixels: Pixel[]): string | null {
    if (pixels.length === 0) {
        return null;
    }

    let sumR = 0,
        sumG = 0,
        sumB = 0,
        totalWeight = 0;

    for (const p of pixels) {
        const weight = p.hsl.s * (1 - Math.abs(2 * p.hsl.l - 1));
        sumR += p.r * weight;
        sumG += p.g * weight;
        sumB += p.b * weight;
        totalWeight += weight;
    }

    if (totalWeight === 0) {
        return null;
    }

    const r = Math.round(sumR / totalWeight);
    const g = Math.round(sumG / totalWeight);
    const b = Math.round(sumB / totalWeight);

    return `#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${b.toString(16).padStart(2, '0')}`;
}

// ── Public API ────────────────────────────────────────────────────────────────

/**
 * Extract a colour palette from an image URL.
 *
 * The image must already be loaded (or loadable) from the same origin.
 * Returns all-null values if canvas is unavailable or the image fails.
 *
 * @param url  Same-origin image URL. Pass a proxied local URL for cross-origin images.
 */
export function extractPalette(url: string): Promise<Palette> {
    const empty: Palette = {
        vibrant: null,
        darkVibrant: null,
        lightVibrant: null,
        muted: null,
        darkMuted: null,
        lightMuted: null,
    };

    return new Promise((resolve) => {
        if (typeof document === 'undefined') {
            resolve(empty);

            return;
        }

        const img = new Image();
        img.crossOrigin = 'anonymous';

        img.onload = () => {
            try {
                const pixels = samplePixels(img);

                if (pixels.length === 0) {
                    resolve(empty);

                    return;
                }

                // Sort pixels into buckets
                const bucketPixels: Record<BucketKey, Pixel[]> = {
                    vibrant: [],
                    darkVibrant: [],
                    lightVibrant: [],
                    muted: [],
                    darkMuted: [],
                    lightMuted: [],
                };

                for (const p of pixels) {
                    const key = bucketFor(p.hsl);

                    if (key) {
                        bucketPixels[key].push(p);
                    }
                }

                const palette: Palette = {
                    vibrant: dominantInBucket(bucketPixels.vibrant),
                    darkVibrant: dominantInBucket(bucketPixels.darkVibrant),
                    lightVibrant: dominantInBucket(bucketPixels.lightVibrant),
                    muted: dominantInBucket(bucketPixels.muted),
                    darkMuted: dominantInBucket(bucketPixels.darkMuted),
                    lightMuted: dominantInBucket(bucketPixels.lightMuted),
                };

                // If all vibrant buckets are empty, fall back to weighted average
                if (
                    !palette.vibrant &&
                    !palette.darkVibrant &&
                    !palette.lightVibrant
                ) {
                    palette.vibrant = weightedAverageColor(pixels);
                }

                resolve(palette);
            } catch {
                resolve(empty);
            }
        };

        img.onerror = () => resolve(empty);
        img.src = url;
    });
}

/**
 * Pick the best single accent colour from a palette.
 *
 * Priority: vibrant → darkVibrant → lightVibrant → muted → null
 */
export function pickAccent(palette: Palette): string | null {
    return (
        palette.vibrant ??
        palette.darkVibrant ??
        palette.lightVibrant ??
        palette.muted ??
        null
    );
}

// ── WCAG contrast utilities ───────────────────────────────────────────────────

function relativeLuminance(r: number, g: number, b: number): number {
    const toLinear = (c: number): number => {
        const s = c / 255;

        return s <= 0.04045 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    };

    return 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b);
}

/**
 * Returns the contrast ratio between two hex/HSL/RGB colours (WCAG 2.1).
 */
export function contrastRatio(color1: string, color2: string): number {
    const c1 = colorToRgb(color1);
    const c2 = colorToRgb(color2);

    if (!c1 || !c2) {
        return 1;
    }

    const l1 = relativeLuminance(c1.r, c1.g, c1.b);
    const l2 = relativeLuminance(c2.r, c2.g, c2.b);
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);

    return (lighter + 0.05) / (darker + 0.05);
}

/**
 * Returns '#ffffff' or '#000000' — whichever has better WCAG contrast
 * against the given background colour.
 */
export function wcagForeground(backgroundHex: string): string {
    return contrastRatio(backgroundHex, '#ffffff') >=
        contrastRatio(backgroundHex, '#000000')
        ? '#ffffff'
        : '#000000';
}

/**
 * Adjust a colour's lightness to meet a minimum contrast ratio against
 * a given background. Returns the adjusted hex, or the input unchanged
 * if it already passes.
 *
 * Used to ensure the accent colour is readable as a button/progress-bar
 * colour against the card background.
 */
export function ensureContrast(
    foregroundHex: string,
    backgroundHex: string,
    minRatio = 3.0,
): string {
    const fg = colorToRgb(foregroundHex);

    if (!fg) {
        return foregroundHex;
    }

    const { h, s, l } = rgbToHsl(fg.r, fg.g, fg.b);
    const bg = colorToRgb(backgroundHex);

    if (!bg) {
        return foregroundHex;
    }

    const bgLum = relativeLuminance(bg.r, bg.g, bg.b);
    const isBgDark = bgLum <= 0.5;

    // Check if the foreground is grayscale (low saturation)
    const isGrayscale = s < 0.15;

    if (isGrayscale) {
        // For black & white / grayscale art:
        // In dark mode, make it white. In light mode, make it black.
        return isBgDark ? '#ffffff' : '#000000';
    }

    if (contrastRatio(foregroundHex, backgroundHex) >= minRatio) {
        return foregroundHex;
    }

    // Decide direction: darken if bg is light, lighten if bg is dark
    const darken = bgLum > 0.5;

    // Step lightness in the chosen direction until ratio is met (max 20 steps)
    let adjusted = l;

    for (let i = 0; i < 20; i++) {
        adjusted = darken
            ? Math.max(0, adjusted - 0.05)
            : Math.min(1, adjusted + 0.05);

        const candidate = hslToHex(h, s, adjusted);

        if (contrastRatio(candidate, backgroundHex) >= minRatio) {
            return candidate;
        }
    }

    // Fallback to pure black or white if nothing worked
    return bgLum > 0.5 ? '#000000' : '#ffffff';
}
