import { hexFromArgb, TonalPalette } from '@material/material-color-utilities';
import { contrastRatio, wcagForeground } from './colorContrast';
import { seedToHct } from './tonalPalette';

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

/** Dark app background used for contrast checking. */
const DARK_BG = '#09090b';

/** Hue offset used to derive the tertiary palette (M3 uses ~60°). */
const TERTIARY_HUE_OFFSET = 60;

/** Reduced-chroma multiplier for secondary/tertiary palettes (M3 secondary tone). */
const SECONDARY_CHROMA_FACTOR = 0.5;

function role(hex: string, tone: number): AndoruSchemeRole {
    return { hex, tone };
}

/**
 * Build the on-color role for a surface: foreground is always #ffffff or
 * #000000, and the reported tone must match the actual color (white=100,
 * black=0) — not a fixed 100/20 hardcode.
 */
function onRole(surfaceHex: string): AndoruSchemeRole {
    const hex = wcagForeground(surfaceHex);

    return role(hex, hex === '#ffffff' ? 100 : 0);
}

/**
 * Build the M3 role set from the seed HCT.
 *
 * - light primary: exact seed hex if it meets WCAG AA (>= 4.5:1 against white),
 *   otherwise tone 40 fallback.
 * - dark primary: exact seed hex if it meets WCAG AA on dark, otherwise the minimal
 *   tone stop (between 60 and 80) that passes WCAG AA (vivid brand retention).
 * - onPrimary: contrasting foreground color (white/black) for the primary surface.
 * - containers: tone 90/30 with on-container at 10/90.
 */
export function generateAndoruScheme(seedHex: string): AndoruScheme {
    const seed = seedToHct(seedHex) ?? seedToHct(FALLBACK_SEED);

    // FALLBACK_SEED is a valid constant hex, so seedToHct can never return
    // null here — but narrow the type instead of lying with `as HctSeed`.
    if (!seed) {
        throw new Error('Unable to resolve fallback seed color');
    }

    const primaryPalette = TonalPalette.fromHueAndChroma(seed.hue, seed.chroma);
    const secondaryPalette = TonalPalette.fromHueAndChroma(
        seed.hue,
        Math.max(seed.chroma * SECONDARY_CHROMA_FACTOR, 24),
    );
    const tertiaryPalette = TonalPalette.fromHueAndChroma(
        (seed.hue + TERTIARY_HUE_OFFSET) % 360,
        seed.chroma,
    );

    const tone = (p: TonalPalette, t: number): string => hexFromArgb(p.tone(t));

    // Light primary: use exact seed if it falls within M3 light primary tone range (Tone 35-48) & passes WCAG AA on white, else Tone 40
    const rawRatioLight = contrastRatio(seedHex, '#ffffff');
    const lightPrimaryHex =
        seed.tone >= 35 && seed.tone <= 48 && rawRatioLight >= 4.5
            ? seedHex
            : tone(primaryPalette, 40);
    const lightPrimaryTone =
        seed.tone >= 35 && seed.tone <= 48 && rawRatioLight >= 4.5
            ? Math.round(seed.tone)
            : 40;

    // Dark primary: pick the minimal vivid tone stop (between 55 and 80) that passes WCAG AA (>= 4.5:1)
    // against dark background (#09090b). Preserves rich, saturated brand colors (e.g. vivid red #ff5449)
    // instead of washing out to pale Tone 80 salmon pink (#ffb4ab). Defaults to 80 — the lightest stop —
    // so even very desaturated seeds keep a safe (>= 4.5:1) primary on dark.
    const candidateTones = [55, 60, 65, 70, 75, 80];
    let darkPrimaryTone = 80;
    let darkPrimaryHex = tone(primaryPalette, 80);

    for (const t of candidateTones) {
        const hex = tone(primaryPalette, t);

        if (contrastRatio(hex, DARK_BG) >= 4.5) {
            darkPrimaryTone = t;
            darkPrimaryHex = hex;
            break;
        }
    }

    return {
        seedHue: seed.hue,
        seedChroma: seed.chroma,
        seedTone: seed.tone,
        light: {
            primary: role(lightPrimaryHex, lightPrimaryTone),
            onPrimary: onRole(lightPrimaryHex),
            primaryContainer: role(tone(primaryPalette, 90), 90),
            onPrimaryContainer: onRole(tone(primaryPalette, 90)),
            secondary: role(tone(secondaryPalette, 40), 40),
            onSecondary: onRole(tone(secondaryPalette, 40)),
            secondaryContainer: role(tone(secondaryPalette, 90), 90),
            tertiary: role(tone(tertiaryPalette, 40), 40),
            onTertiary: onRole(tone(tertiaryPalette, 40)),
            tertiaryContainer: role(tone(tertiaryPalette, 90), 90),
        },
        dark: {
            primary: role(darkPrimaryHex, darkPrimaryTone),
            onPrimary: onRole(darkPrimaryHex),
            primaryContainer: role(tone(primaryPalette, 30), 30),
            onPrimaryContainer: onRole(tone(primaryPalette, 30)),
            secondary: role(
                tone(secondaryPalette, darkPrimaryTone),
                darkPrimaryTone,
            ),
            onSecondary: onRole(tone(secondaryPalette, darkPrimaryTone)),
            secondaryContainer: role(tone(secondaryPalette, 30), 30),
            tertiary: role(
                tone(tertiaryPalette, darkPrimaryTone),
                darkPrimaryTone,
            ),
            onTertiary: onRole(tone(tertiaryPalette, darkPrimaryTone)),
            tertiaryContainer: role(tone(tertiaryPalette, 30), 30),
        },
    };
}
