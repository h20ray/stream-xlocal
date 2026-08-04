import { rgbToHsl } from './colorConverter';
import type { HSL } from './colorConverter';

export interface Palette {
    vibrant: string | null;
    darkVibrant: string | null;
    lightVibrant: string | null;
    muted: string | null;
    darkMuted: string | null;
    lightMuted: string | null;
}

interface Pixel {
    r: number;
    g: number;
    b: number;
    hsl: HSL;
}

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

function dominantInBucket(pixels: Pixel[]): string | null {
    if (pixels.length === 0) {
        return null;
    }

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

const SAMPLE_SIZE = 32;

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
        }

        const r = data[i];
        const g = data[i + 1];
        const b = data[i + 2];

        pixels.push({ r, g, b, hsl: rgbToHsl(r, g, b) });
    }

    return pixels;
}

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

export function pickAccent(palette: Palette): string | null {
    return (
        palette.vibrant ??
        palette.darkVibrant ??
        palette.lightVibrant ??
        palette.muted ??
        null
    );
}
