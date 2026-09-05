import type { AndoruM3ImageAnalysisResult } from './andoruM3ColorExtractor';

const SAMPLE_MAX_DIMENSION = 128;

export interface PixelExtractionResult {
    pixels: number[];
    hasTransparency: boolean;
    transparentPixelRatio: number;
    width: number;
    height: number;
}

/**
 * Convert an HTMLImageElement or HTMLCanvasElement into an array of ARGB 32-bit integers,
 * ignoring transparent pixels and measuring the transparency ratio.
 */
export function extractPixelsAndTransparency(
    source: HTMLImageElement | HTMLCanvasElement,
): PixelExtractionResult {
    if (typeof document === 'undefined') {
        return {
            pixels: [],
            hasTransparency: false,
            transparentPixelRatio: 0,
            width: 0,
            height: 0,
        };
    }

    let naturalWidth =
        source instanceof HTMLImageElement
            ? source.naturalWidth || source.width
            : source.width;
    let naturalHeight =
        source instanceof HTMLImageElement
            ? source.naturalHeight || source.height
            : source.height;

    if (
        (!naturalWidth || !naturalHeight) &&
        source instanceof HTMLImageElement &&
        source.complete &&
        (source.naturalWidth > 0 ||
            source.naturalHeight > 0 ||
            source.width > 0 ||
            source.height > 0)
    ) {
        // Default only the missing axis instead of copying the known one,
        // which would fabricate a square and skew the sampling ratio.
        if (!naturalWidth) {
            naturalWidth = 512;
        }

        if (!naturalHeight) {
            naturalHeight = 512;
        }
    }

    if (!naturalWidth || !naturalHeight) {
        return {
            pixels: [],
            hasTransparency: false,
            transparentPixelRatio: 0,
            width: 0,
            height: 0,
        };
    }

    const scale = Math.min(
        1,
        SAMPLE_MAX_DIMENSION / Math.max(naturalWidth, naturalHeight),
    );
    const canvasWidth = Math.max(1, Math.round(naturalWidth * scale));
    const canvasHeight = Math.max(1, Math.round(naturalHeight * scale));

    const canvas = document.createElement('canvas');
    canvas.width = canvasWidth;
    canvas.height = canvasHeight;

    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    if (!ctx) {
        return {
            pixels: [],
            hasTransparency: false,
            transparentPixelRatio: 0,
            width: naturalWidth,
            height: naturalHeight,
        };
    }

    try {
        ctx.drawImage(source, 0, 0, canvasWidth, canvasHeight);
    } catch {
        return {
            pixels: [],
            hasTransparency: false,
            transparentPixelRatio: 0,
            width: naturalWidth,
            height: naturalHeight,
        };
    }

    let imageData: ImageData;

    try {
        imageData = ctx.getImageData(0, 0, canvasWidth, canvasHeight);
    } catch {
        // Tainted canvas (e.g. failed cross-origin fallback).
        return {
            pixels: [],
            hasTransparency: false,
            transparentPixelRatio: 0,
            width: naturalWidth,
            height: naturalHeight,
        };
    }

    const data = imageData.data;
    const totalPixels = canvasWidth * canvasHeight;
    let transparentCount = 0;
    const pixels: number[] = [];

    for (let i = 0; i < data.length; i += 4) {
        const r = data[i];
        const g = data[i + 1];
        const b = data[i + 2];
        const a = data[i + 3];

        if (a < 50) {
            transparentCount++;
            continue;
        }

        // Convert RGB to 32-bit ARGB (opaque alpha 0xFF)
        const argb = ((255 << 24) | (r << 16) | (g << 8) | b) >>> 0;
        pixels.push(argb);
    }

    const transparentRatio =
        totalPixels > 0 ? transparentCount / totalPixels : 0;
    const hasTransparency = transparentCount > 0 && transparentRatio > 0.02;

    return {
        pixels,
        hasTransparency,
        transparentPixelRatio: transparentRatio,
        width: naturalWidth,
        height: naturalHeight,
    };
}

/**
 * Convenience helper that matches the fallback fields expected by the analyzer.
 */
export function emptyAnalysisResult(
    hasTransparency: boolean,
    transparentPixelRatio: number,
    width: number,
    height: number,
): Pick<
    AndoruM3ImageAnalysisResult,
    | 'colors'
    | 'primarySeedHex'
    | 'hasTransparency'
    | 'transparentPixelRatio'
    | 'width'
    | 'height'
> {
    return {
        colors: [],
        primarySeedHex: '#7c3aed',
        hasTransparency,
        transparentPixelRatio,
        width,
        height,
    };
}
