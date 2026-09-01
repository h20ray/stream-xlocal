import {
    Hct,
    hexFromArgb,
    QuantizerCelebi,
    Score,
} from '@material/material-color-utilities';
import { loadImage } from './andoruM3ImageLoader';
import {
    emptyAnalysisResult,
    extractPixelsAndTransparency,
} from './andoruM3PixelExtractor';

export interface AndoruM3ExtractedColor {
    hex: string;
    argb: number;
    hct: {
        hue: number;
        chroma: number;
        tone: number;
    };
    population: number;
    isDominant?: boolean;
    isAccent?: boolean;
}

export interface AndoruM3ImageAnalysisResult {
    colors: AndoruM3ExtractedColor[];
    primarySeedHex: string;
    secondarySeedHex?: string;
    tertiarySeedHex?: string;
    hasTransparency: boolean;
    transparentPixelRatio: number;
    width: number;
    height: number;
}

const FALLBACK_SEED = '#7c3aed';

/**
 * Analyzes an image source, extracting dominant & chromatic seed colors using
 * Material Design 3 CAM16/HCT quantization and score ranking.
 */
export async function analyzeAndoruM3Image(
    source: HTMLImageElement | HTMLCanvasElement | string,
    signal?: AbortSignal,
): Promise<AndoruM3ImageAnalysisResult> {
    if (signal?.aborted) {
        throw new DOMException('Image analysis aborted', 'AbortError');
    }

    let imgElement: HTMLImageElement | HTMLCanvasElement;

    if (typeof source === 'string') {
        imgElement = await loadImage(source, signal);
    } else {
        imgElement = source;
    }

    const { pixels, hasTransparency, transparentPixelRatio, width, height } =
        extractPixelsAndTransparency(imgElement);

    if (signal?.aborted) {
        throw new DOMException('Image analysis aborted', 'AbortError');
    }

    if (pixels.length === 0) {
        return {
            ...emptyAnalysisResult(
                hasTransparency,
                transparentPixelRatio,
                width,
                height,
            ),
            secondarySeedHex: undefined,
            tertiarySeedHex: undefined,
        };
    }

    // Use Celebi quantizer from @material/material-color-utilities
    const quantizedMap = QuantizerCelebi.quantize(pixels, 128);

    // Score colors to find the best UI themes
    const scoredArgbs = Score.score(quantizedMap, {
        desired: 8,
        filter: true,
    });

    const colors: AndoruM3ExtractedColor[] = [];
    const seenHexes = new Set<string>();

    for (const argb of scoredArgbs) {
        const hex = hexFromArgb(argb);

        if (seenHexes.has(hex)) {
            continue;
        }

        seenHexes.add(hex);
        const hct = Hct.fromInt(argb);
        const population = quantizedMap.get(argb) ?? 0;

        colors.push({
            hex,
            argb,
            hct: {
                hue: Math.round(hct.hue),
                chroma: Math.round(hct.chroma),
                tone: Math.round(hct.tone),
            },
            population,
        });
    }

    // If scored filtered out everything, extract from top populations in the quantized map
    if (colors.length === 0) {
        const sorted = Array.from(quantizedMap.entries())
            .sort((a, b) => b[1] - a[1])
            .slice(0, 8);

        for (const [argb, population] of sorted) {
            const hex = hexFromArgb(argb);

            if (seenHexes.has(hex)) {
                continue;
            }

            seenHexes.add(hex);
            const hct = Hct.fromInt(argb);

            colors.push({
                hex,
                argb,
                hct: {
                    hue: Math.round(hct.hue),
                    chroma: Math.round(hct.chroma),
                    tone: Math.round(hct.tone),
                },
                population,
            });
        }
    }

    // Mark dominant & accent
    if (colors.length > 0) {
        colors[0].isDominant = true;

        // Find color with highest chroma
        let highestChromaIndex = 0;
        let maxChroma = -1;

        for (let i = 0; i < colors.length; i++) {
            if (colors[i].hct.chroma > maxChroma) {
                maxChroma = colors[i].hct.chroma;
                highestChromaIndex = i;
            }
        }

        colors[highestChromaIndex].isAccent = true;
    }

    const primarySeedHex = colors[0]?.hex ?? FALLBACK_SEED;
    const secondarySeedHex = colors[1]?.hex ?? undefined;
    const tertiarySeedHex = colors[2]?.hex ?? undefined;

    return {
        colors,
        primarySeedHex,
        secondarySeedHex,
        tertiarySeedHex,
        hasTransparency,
        transparentPixelRatio,
        width,
        height,
    };
}
