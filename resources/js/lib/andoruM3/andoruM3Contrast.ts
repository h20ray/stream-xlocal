import { Hct, hexFromArgb } from '@material/material-color-utilities';
import { relativeLuminance } from '@/lib/color/colorContrast';
import { parseHexToArgb } from '@/lib/color/tonalPalette';

export type AndoruM3WcagLevel = 'AAA' | 'AA' | 'AA_LARGE' | 'FAIL';

export interface AndoruM3WcagReport {
    ratio: number;
    level: AndoruM3WcagLevel;
    passesAA: boolean;
    recommendedIsDark: boolean;
    backdropApplied: boolean;
    regionStdDev: number;
    autoBlurApplied?: number;
}

export interface AndoruM3RegionStats {
    avgLuminance: number;
    stdDev: number;
}

export function contrastFromLuminance(l1: number, l2: number): number {
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);

    return (lighter + 0.05) / (darker + 0.05);
}

/**
 * Sample average relative luminance across opaque pixels of a logo image/canvas.
 */
export function measureLogoLuminance(
    source: HTMLImageElement | HTMLCanvasElement,
): number | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const size = 64;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    if (!ctx) {
        return null;
    }

    try {
        ctx.drawImage(source, 0, 0, size, size);
        const imageData = ctx.getImageData(0, 0, size, size);
        const data = imageData.data;

        let lumSum = 0;
        let opaqueCount = 0;

        for (let i = 0; i < data.length; i += 4) {
            if (data[i + 3] < 50) {
                continue;
            }

            lumSum += relativeLuminance(data[i], data[i + 1], data[i + 2]);
            opaqueCount++;
        }

        if (opaqueCount === 0) {
            return null;
        }

        return lumSum / opaqueCount;
    } catch {
        return null;
    }
}

/**
 * Measure average luminance and standard deviation of a rectangular canvas region.
 */
export function measureCanvasRegionStats(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    w: number,
    h: number,
): AndoruM3RegionStats | null {
    const canvasW = ctx.canvas?.width ?? 0;
    const canvasH = ctx.canvas?.height ?? 0;

    if (!canvasW || !canvasH) {
        return null;
    }

    const sx = Math.max(0, Math.floor(x));
    const sy = Math.max(0, Math.floor(y));
    const sw = Math.min(canvasW - sx, Math.max(1, Math.ceil(w)));
    const sh = Math.min(canvasH - sy, Math.max(1, Math.ceil(h)));

    if (sw <= 0 || sh <= 0) {
        return null;
    }

    try {
        const imageData = ctx.getImageData(sx, sy, sw, sh);
        const data = imageData.data;
        const totalPixels = sw * sh;
        const step = Math.max(1, Math.floor(totalPixels / 1600));

        let sum = 0;
        let sumSq = 0;
        let count = 0;

        for (let p = 0; p < totalPixels; p += step) {
            const idx = p * 4;
            const lum = relativeLuminance(
                data[idx],
                data[idx + 1],
                data[idx + 2],
            );
            sum += lum;
            sumSq += lum * lum;
            count++;
        }

        if (count === 0) {
            return null;
        }

        const mean = sum / count;
        const variance = Math.max(0, sumSq / count - mean * mean);

        return {
            avgLuminance: mean,
            stdDev: Math.sqrt(variance),
        };
    } catch {
        return null;
    }
}

export function evaluateLogoContrast(
    logoLum: number,
    bgLum: number,
    currentIsDark: boolean,
    regionStdDev = 0,
    backdropApplied = false,
    autoBlurApplied?: number,
): AndoruM3WcagReport {
    const ratio = Number(contrastFromLuminance(logoLum, bgLum).toFixed(2));
    let level: AndoruM3WcagLevel = 'FAIL';

    if (ratio >= 7.0) {
        level = 'AAA';
    } else if (ratio >= 4.5) {
        level = 'AA';
    } else if (ratio >= 3.0) {
        level = 'AA_LARGE';
    }

    return {
        ratio,
        level,
        passesAA: ratio >= 4.5,
        recommendedIsDark: logoLum > 0.35,
        backdropApplied,
        regionStdDev: Number(regionStdDev.toFixed(3)),
        autoBlurApplied,
    };
}

/**
 * Compute minimal tonal scrim alpha needed to reach targetRatio against logoLum.
 */
export function computeRequiredScrimAlpha(
    logoLum: number,
    bgLum: number,
    targetRatio = 4.5,
): { scrimColor: 'dark' | 'light'; alpha: number } {
    const scrimColor: 'dark' | 'light' = logoLum > 0.35 ? 'dark' : 'light';
    const scrimLum = scrimColor === 'dark' ? 0.015 : 0.96;

    if (contrastFromLuminance(logoLum, bgLum) >= targetRatio) {
        return { scrimColor, alpha: 0 };
    }

    let low = 0.12;
    let high = 0.82;
    let bestAlpha = high;

    for (let i = 0; i < 14; i++) {
        const mid = (low + high) * 0.5;
        const blendedLum = bgLum * (1 - mid) + scrimLum * mid;

        if (contrastFromLuminance(logoLum, blendedLum) >= targetRatio) {
            bestAlpha = mid;
            high = mid;
        } else {
            low = mid;
        }
    }

    return {
        scrimColor,
        alpha: Number(bestAlpha.toFixed(2)),
    };
}

/**
 * Shift only the HCT tone of a solid color hex until it meets targetRatio against logoLum.
 */
export function adjustSolidToneForWcag(
    hex: string,
    logoLum: number,
    targetRatio = 4.5,
): string {
    const argb = parseHexToArgb(hex);

    if (Number.isNaN(argb)) {
        return logoLum > 0.35 ? '#0f172a' : '#f8fafc';
    }

    const r = (argb >> 16) & 0xff;
    const g = (argb >> 8) & 0xff;
    const b = argb & 0xff;
    const currentLum = relativeLuminance(r, g, b);

    if (contrastFromLuminance(logoLum, currentLum) >= targetRatio) {
        return hexFromArgb(argb);
    }

    const hct = Hct.fromInt(argb);
    const goDark = logoLum > 0.35;
    let tone = Math.round(hct.tone);

    for (let step = 0; step < 50; step++) {
        tone = goDark ? Math.max(4, tone - 2) : Math.min(98, tone + 2);
        const candidateArgb = Hct.from(hct.hue, hct.chroma, tone).toInt();
        const cr = (candidateArgb >> 16) & 0xff;
        const cg = (candidateArgb >> 8) & 0xff;
        const cb = candidateArgb & 0xff;

        if (
            contrastFromLuminance(logoLum, relativeLuminance(cr, cg, cb)) >=
            targetRatio
        ) {
            return hexFromArgb(candidateArgb);
        }

        if ((goDark && tone <= 4) || (!goDark && tone >= 98)) {
            break;
        }
    }

    return goDark ? '#0b0f17' : '#f8fafc';
}
