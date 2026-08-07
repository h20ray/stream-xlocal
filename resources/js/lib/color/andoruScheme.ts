import { hexFromArgb, TonalPalette } from '@material/material-color-utilities';
import { seedToHct } from './tonalPalette';
import type { HctSeed } from './tonalPalette';

export interface AndoruSchemeRole {
    hex: string;
    tone: number;
}

export interface SchemeRoles {
    primary: AndoruSchemeRole;
    onPrimary: AndoruSchemeRole;
    primaryContainer: AndoruSchemeRole;
    onPrimaryContainer: AndoruSchemeRole;
    secondary: AndoruSchemeRole;
    onSecondary: AndoruSchemeRole;
    secondaryContainer: AndoruSchemeRole;
    tertiary: AndoruSchemeRole;
    onTertiary: AndoruSchemeRole;
    tertiaryContainer: AndoruSchemeRole;
}

export interface AndoruScheme {
    seedHue: number;
    seedChroma: number;
    seedTone: number;
    light: SchemeRoles;
    dark: SchemeRoles;
}

/** Default brand seed used when the provided color is unparseable. */
const FALLBACK_SEED = '#7c3aed';

/** Hue offset used to derive the tertiary palette (M3 uses ~60°). */
const TERTIARY_HUE_OFFSET = 60;

/** Reduced-chroma multiplier for secondary/tertiary palettes (M3 secondary tone). */
const SECONDARY_CHROMA_FACTOR = 0.5;

function role(hex: string, tone: number): AndoruSchemeRole {
    return { hex, tone };
}

/**
 * Build the M3 role set from the seed HCT.
 *
 * - primary: seed hue/chroma at tone 40 (light) / 80 (dark)
 * - onPrimary: opposite extreme tone (100 / 20)
 * - containers: tone 90/30 with on-container at 10/90
 * - secondary: same hue, reduced chroma
 * - tertiary: hue rotated ~60°, full chroma
 *
 * Tone pairing mirrors Material Design 3, so every on-color contrasts its
 * paired surface by construction (no guesswork).
 */
export function generateAndoruScheme(seedHex: string): AndoruScheme {
    const seed = seedToHct(seedHex) ?? seedToHct(FALLBACK_SEED) as HctSeed;

    const primaryPalette = TonalPalette.fromHueAndChroma(seed.hue, seed.chroma);
    const secondaryPalette = TonalPalette.fromHueAndChroma(
        seed.hue,
        Math.max(seed.chroma * SECONDARY_CHROMA_FACTOR, 24),
    );
    const tertiaryPalette = TonalPalette.fromHueAndChroma(
        (seed.hue + TERTIARY_HUE_OFFSET) % 360,
        seed.chroma,
    );

    const tone = (p: TonalPalette, t: number): string =>
        hexFromArgb(p.tone(t));

    return {
        seedHue: seed.hue,
        seedChroma: seed.chroma,
        seedTone: seed.tone,
        light: {
            primary: role(tone(primaryPalette, 40), 40),
            onPrimary: role(tone(primaryPalette, 100), 100),
            primaryContainer: role(tone(primaryPalette, 90), 90),
            onPrimaryContainer: role(tone(primaryPalette, 10), 10),
            secondary: role(tone(secondaryPalette, 40), 40),
            onSecondary: role(tone(secondaryPalette, 100), 100),
            secondaryContainer: role(tone(secondaryPalette, 90), 90),
            tertiary: role(tone(tertiaryPalette, 40), 40),
            onTertiary: role(tone(tertiaryPalette, 100), 100),
            tertiaryContainer: role(tone(tertiaryPalette, 90), 90),
        },
        dark: {
            primary: role(tone(primaryPalette, 80), 80),
            onPrimary: role(tone(primaryPalette, 20), 20),
            primaryContainer: role(tone(primaryPalette, 30), 30),
            onPrimaryContainer: role(tone(primaryPalette, 90), 90),
            secondary: role(tone(secondaryPalette, 80), 80),
            onSecondary: role(tone(secondaryPalette, 20), 20),
            secondaryContainer: role(tone(secondaryPalette, 30), 30),
            tertiary: role(tone(tertiaryPalette, 80), 80),
            onTertiary: role(tone(tertiaryPalette, 20), 20),
            tertiaryContainer: role(tone(tertiaryPalette, 30), 30),
        },
    };
}
