import {
    Hct,
    hexFromArgb,
    TonalPalette,
} from '@material/material-color-utilities';
import { contrastRatio } from '@/lib/color/colorContrast';
import { parseHexToArgb } from '@/lib/color/tonalPalette';
import { paletteToTones } from './andoruM3Palettes';
import { extractRoles } from './andoruM3Roles';
import { createDynamicScheme } from './andoruM3VariantSchemes';

export type AndoruM3Variant =
    'expressive' | 'vibrant' | 'fruit_salad' | 'rainbow' | 'tonal_spot';

export type AndoruM3ContrastLevel = 0.0 | 0.5 | 1.0;

export interface AndoruM3ArtisticPalette {
    baseStart: string;
    baseEnd: string;
    deep: string;
    mid: string;
    vivid: string;
    accent1: string;
    accent2: string;
    highlight: string;
    line: string;
}

export interface AndoruM3SchemeOptions {
    secondarySeedHex?: string | null;
    tertiarySeedHex?: string | null;
}

export interface AndoruM3ColorRole {
    hex: string;
    argb: number;
    hct: {
        hue: number;
        chroma: number;
        tone: number;
    };
}

export interface AndoruM3SchemeRoles {
    primary: AndoruM3ColorRole;
    onPrimary: AndoruM3ColorRole;
    primaryContainer: AndoruM3ColorRole;
    onPrimaryContainer: AndoruM3ColorRole;

    secondary: AndoruM3ColorRole;
    onSecondary: AndoruM3ColorRole;
    secondaryContainer: AndoruM3ColorRole;
    onSecondaryContainer: AndoruM3ColorRole;

    tertiary: AndoruM3ColorRole;
    onTertiary: AndoruM3ColorRole;
    tertiaryContainer: AndoruM3ColorRole;
    onTertiaryContainer: AndoruM3ColorRole;

    background: AndoruM3ColorRole;
    onBackground: AndoruM3ColorRole;

    surface: AndoruM3ColorRole;
    surfaceDim: AndoruM3ColorRole;
    surfaceBright: AndoruM3ColorRole;
    surfaceContainerLowest: AndoruM3ColorRole;
    surfaceContainerLow: AndoruM3ColorRole;
    surfaceContainer: AndoruM3ColorRole;
    surfaceContainerHigh: AndoruM3ColorRole;
    surfaceContainerHighest: AndoruM3ColorRole;
    onSurface: AndoruM3ColorRole;
    onSurfaceVariant: AndoruM3ColorRole;

    outline: AndoruM3ColorRole;
    outlineVariant: AndoruM3ColorRole;
    shadow: AndoruM3ColorRole;
    scrim: AndoruM3ColorRole;
}

export interface AndoruM3TonalPalettes {
    primary: Record<number, string>;
    secondary: Record<number, string>;
    tertiary: Record<number, string>;
    neutral: Record<number, string>;
    neutralVariant: Record<number, string>;
    error: Record<number, string>;
}

export interface AndoruM3Theme {
    seedHex: string;
    brandSyncHex: string;
    variant: AndoruM3Variant;
    contrastLevel: number;
    seedHct: {
        hue: number;
        chroma: number;
        tone: number;
    };
    light: AndoruM3SchemeRoles;
    dark: AndoruM3SchemeRoles;
    artistic: {
        light: AndoruM3ArtisticPalette;
        dark: AndoruM3ArtisticPalette;
    };
    palettes: AndoruM3TonalPalettes;
}

const FALLBACK_SEED = '#7c3aed';

function hueDistance(hueA: number, hueB: number): number {
    const diff = Math.abs(hueA - hueB) % 360;

    return diff > 180 ? 360 - diff : diff;
}

function resolveMultiSeedPalette(
    seedHex: string | null | undefined,
    primaryHue: number,
    fallbackPalette: TonalPalette,
    minChroma: number,
    avoidHue?: number,
): TonalPalette {
    if (seedHex) {
        const argb = parseHexToArgb(seedHex);

        if (!Number.isNaN(argb)) {
            const candidateHct = Hct.fromInt(argb);
            const farFromPrimary =
                hueDistance(candidateHct.hue, primaryHue) >= 20;
            const farFromAvoid =
                avoidHue === undefined ||
                hueDistance(candidateHct.hue, avoidHue) >= 20;

            if (farFromPrimary && farFromAvoid && candidateHct.chroma >= 12) {
                return TonalPalette.fromHueAndChroma(
                    candidateHct.hue,
                    Math.max(candidateHct.chroma, minChroma),
                );
            }
        }
    }

    return TonalPalette.fromHueAndChroma(
        fallbackPalette.hue,
        Math.max(fallbackPalette.chroma, minChroma),
    );
}

function computeBrandSyncHex(seedHex: string, hct: Hct): string {
    if (
        hct.tone >= 32 &&
        hct.tone <= 52 &&
        contrastRatio(seedHex, '#ffffff') >= 4.5
    ) {
        return seedHex;
    }

    const brandPalette = TonalPalette.fromHueAndChroma(
        hct.hue,
        Math.max(hct.chroma, 36),
    );
    const candidateTones = [46, 42, 38, 34, 30, 26, 22];

    for (const tone of candidateTones) {
        const candidateHex = hexFromArgb(brandPalette.tone(tone));

        if (contrastRatio(candidateHex, '#ffffff') >= 4.5) {
            return candidateHex;
        }
    }

    return hexFromArgb(brandPalette.tone(25));
}

function buildArtisticPalettes(
    primaryPalette: TonalPalette,
    accent1Palette: TonalPalette,
    accent2Palette: TonalPalette,
    neutralPalette: TonalPalette,
    contrastLevel: number,
): { light: AndoruM3ArtisticPalette; dark: AndoruM3ArtisticPalette } {
    const toneBoost = Math.round(contrastLevel * 6);
    const vividPrimary = TonalPalette.fromHueAndChroma(
        primaryPalette.hue,
        Math.max(primaryPalette.chroma, 48),
    );

    const tone = (palette: TonalPalette, t: number): string =>
        hexFromArgb(palette.tone(Math.max(0, Math.min(100, t))));

    return {
        dark: {
            baseStart: tone(neutralPalette, 6 - Math.round(toneBoost * 0.5)),
            baseEnd: tone(vividPrimary, 12 - Math.round(toneBoost * 0.5)),
            deep: tone(vividPrimary, 20),
            mid: tone(vividPrimary, 44 + toneBoost),
            vivid: tone(vividPrimary, 60 + toneBoost),
            accent1: tone(accent1Palette, 62 + toneBoost),
            accent2: tone(accent2Palette, 66 + toneBoost),
            highlight: tone(vividPrimary, 80 + toneBoost),
            line: tone(accent1Palette, 74 + toneBoost),
        },
        light: {
            baseStart: tone(neutralPalette, 99),
            baseEnd: tone(vividPrimary, 94 - Math.round(toneBoost * 0.5)),
            deep: tone(vividPrimary, 82 - toneBoost),
            mid: tone(vividPrimary, 66 - toneBoost),
            vivid: tone(vividPrimary, 48 - toneBoost),
            accent1: tone(accent1Palette, 52 - toneBoost),
            accent2: tone(accent2Palette, 56 - toneBoost),
            highlight: tone(vividPrimary, 38 - toneBoost),
            line: tone(accent1Palette, 44 - toneBoost),
        },
    };
}

/**
 * Generate Material Design 3 Expressive (or selected variant) Theme & Palettes from a seed color.
 */
export function generateAndoruM3Theme(
    seedHex: string,
    variant: AndoruM3Variant = 'expressive',
    contrastLevel: AndoruM3ContrastLevel = 0.0,
    options?: AndoruM3SchemeOptions,
): AndoruM3Theme {
    let argb = parseHexToArgb(seedHex);

    if (Number.isNaN(argb)) {
        argb = parseHexToArgb(FALLBACK_SEED);
    }

    const normalizedSeedHex = hexFromArgb(argb);
    const hct = Hct.fromInt(argb);

    const lightScheme = createDynamicScheme(hct, variant, false, contrastLevel);
    const darkScheme = createDynamicScheme(hct, variant, true, contrastLevel);

    const lightRoles = extractRoles(lightScheme);
    const darkRoles = extractRoles(darkScheme);

    const accent1Palette = resolveMultiSeedPalette(
        options?.secondarySeedHex,
        hct.hue,
        lightScheme.secondaryPalette,
        42,
    );
    const accent2Palette = resolveMultiSeedPalette(
        options?.tertiarySeedHex,
        hct.hue,
        lightScheme.tertiaryPalette,
        44,
        accent1Palette.hue,
    );

    const artistic = buildArtisticPalettes(
        lightScheme.primaryPalette,
        accent1Palette,
        accent2Palette,
        lightScheme.neutralPalette,
        contrastLevel,
    );

    const palettes: AndoruM3TonalPalettes = {
        primary: paletteToTones(lightScheme.primaryPalette),
        secondary: paletteToTones(lightScheme.secondaryPalette),
        tertiary: paletteToTones(lightScheme.tertiaryPalette),
        neutral: paletteToTones(lightScheme.neutralPalette),
        neutralVariant: paletteToTones(lightScheme.neutralVariantPalette),
        error: paletteToTones(lightScheme.errorPalette),
    };

    return {
        seedHex: normalizedSeedHex,
        brandSyncHex: computeBrandSyncHex(normalizedSeedHex, hct),
        variant,
        contrastLevel,
        seedHct: {
            hue: Math.round(hct.hue),
            chroma: Math.round(hct.chroma),
            tone: Math.round(hct.tone),
        },
        light: lightRoles,
        dark: darkRoles,
        artistic,
        palettes,
    };
}
