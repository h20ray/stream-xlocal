import { generateAndoruScheme } from './andoruScheme';
import { contrastRatio } from './colorContrast';

export type ColorSafetyLabel = 'pass' | 'adjusted' | 'invalid';

export interface ColorSafetyReport {
    raw: string;
    safeLight: string;
    safeDark: string;
    ratioLight: number;
    ratioDark: number;
    isAdjusted: boolean;
    label: ColorSafetyLabel;
}

/** WCAG AA minimum for normal text. */
const AA_RATIO = 4.5;

/** Dark app background used across the player UI. */
const DARK_BG = '#09090b';

/**
 * Analyze whether a raw brand hex is contrast-safe on both light and dark
 * themes, and report the adjusted safe render colors (the scheme's primary
 * tones) alongside the raw ratios.
 */
export function analyzeColorSafety(
    rawHex: string | null | undefined,
): ColorSafetyReport {
    const raw = (rawHex ?? '').trim();

    if (!/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(raw)) {
        return {
            raw,
            safeLight: raw,
            safeDark: raw,
            ratioLight: 0,
            ratioDark: 0,
            isAdjusted: false,
            label: 'invalid',
        };
    }

    const scheme = generateAndoruScheme(raw);

    const ratioLight = contrastRatio(raw, '#ffffff');
    const ratioDark = contrastRatio(raw, DARK_BG);
    const isAdjusted = ratioLight < AA_RATIO || ratioDark < AA_RATIO;

    return {
        raw,
        safeLight: scheme.light.primary.hex,
        safeDark: scheme.dark.primary.hex,
        ratioLight,
        ratioDark,
        isAdjusted,
        label: isAdjusted ? 'adjusted' : 'pass',
    };
}
