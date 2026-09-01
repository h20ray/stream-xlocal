import { Hct, hexFromArgb } from '@material/material-color-utilities';
import { parseHexToArgb } from '@/lib/color/tonalPalette';
import { paletteToTones } from './andoruM3Palettes';
import { extractRoles } from './andoruM3Roles';
import { createDynamicScheme } from './andoruM3VariantSchemes';

export type AndoruM3Variant =
    'expressive' | 'vibrant' | 'fruit_salad' | 'rainbow' | 'tonal_spot';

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
    variant: AndoruM3Variant;
    contrastLevel: number;
    seedHct: {
        hue: number;
        chroma: number;
        tone: number;
    };
    light: AndoruM3SchemeRoles;
    dark: AndoruM3SchemeRoles;
    palettes: AndoruM3TonalPalettes;
}

const FALLBACK_SEED = '#7c3aed';

/**
 * Generate Material Design 3 Expressive (or selected variant) Theme & Palettes from a seed color.
 */
export function generateAndoruM3Theme(
    seedHex: string,
    variant: AndoruM3Variant = 'expressive',
    contrastLevel: number = 0.0,
): AndoruM3Theme {
    let argb = parseHexToArgb(seedHex);

    if (Number.isNaN(argb)) {
        argb = parseHexToArgb(FALLBACK_SEED);
    }

    const hct = Hct.fromInt(argb);

    const lightScheme = createDynamicScheme(hct, variant, false, contrastLevel);
    const darkScheme = createDynamicScheme(hct, variant, true, contrastLevel);

    const lightRoles = extractRoles(lightScheme);
    const darkRoles = extractRoles(darkScheme);

    const palettes: AndoruM3TonalPalettes = {
        primary: paletteToTones(lightScheme.primaryPalette),
        secondary: paletteToTones(lightScheme.secondaryPalette),
        tertiary: paletteToTones(lightScheme.tertiaryPalette),
        neutral: paletteToTones(lightScheme.neutralPalette),
        neutralVariant: paletteToTones(lightScheme.neutralVariantPalette),
        error: paletteToTones(lightScheme.errorPalette),
    };

    return {
        seedHex: hexFromArgb(argb),
        variant,
        contrastLevel,
        seedHct: {
            hue: Math.round(hct.hue),
            chroma: Math.round(hct.chroma),
            tone: Math.round(hct.tone),
        },
        light: lightRoles,
        dark: darkRoles,
        palettes,
    };
}
