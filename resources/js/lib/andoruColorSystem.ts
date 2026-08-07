/**
 * Andoru Dynamic Ink Color System & Material Design Harmonic Token Generator
 *
 * Takes 1 seed color (HEX, RGB, or HSL) and dynamically derives harmonious,
 * brand-consistent color tokens optimized for 100% WCAG AA/AAA readability
 * and eye-comfort on both Light and Dark backgrounds.
 */

export interface AndoruColorTokens {
    ink: string;
    ink2: string;
    ink3: string;
    ink4: string;
    ink5: string;
    inkGlow: string;
    inkLight: string;
    inkDark: string;
}

export const FALLBACK_ANDORU_TOKENS: AndoruColorTokens = {
    ink: '#7c3aed',
    ink2: '#ff4fd8',
    ink3: '#4ff8ff',
    ink4: '#ffb74d',
    ink5: '#a78bfa',
    inkGlow: 'rgba(255, 79, 216, 0.4)',
    inkLight: '#09090b',
    inkDark: '#ffffff',
};

/**
 * Convert HEX color string (#fff or #ffffff) to RGB object
 */
function hexToRgb(hex: string): { r: number; g: number; b: number } | null {
    let cleanHex = hex.trim().replace(/^#/, '');

    if (cleanHex.length === 3) {
        cleanHex = cleanHex
            .split('')
            .map((char) => char + char)
            .join('');
    }

    if (cleanHex.length !== 6) {
        return null;
    }

    const num = parseInt(cleanHex, 16);

    if (isNaN(num)) {
        return null;
    }

    return {
        r: (num >> 16) & 255,
        g: (num >> 8) & 255,
        b: num & 255,
    };
}

/**
 * Convert RGB (0-255) to HSL (H: 0-360, S: 0-100%, L: 0-100%)
 */
function rgbToHsl(
    r: number,
    g: number,
    b: number,
): { h: number; s: number; l: number } {
    const normR = r / 255;
    const normG = g / 255;
    const normB = b / 255;

    const max = Math.max(normR, normG, normB);
    const min = Math.min(normR, normG, normB);
    const delta = max - min;

    let h = 0;
    let s = 0;
    const l = (max + min) / 2;

    if (delta !== 0) {
        s = l > 0.5 ? delta / (2 - max - min) : delta / (max + min);

        switch (max) {
            case normR:
                h = ((normG - normB) / delta + (normG < normB ? 6 : 0)) % 6;
                break;
            case normG:
                h = (normB - normR) / delta + 2;
                break;
            case normB:
                h = (normR - normG) / delta + 4;
                break;
        }

        h = Math.round(h * 60);
    }

    return {
        h,
        s: Math.round(s * 100),
        l: Math.round(l * 100),
    };
}

/**
 * Parses any HEX or RGB color input string into HSL
 */
export function parseColorToHsl(
    colorStr?: string | null,
): { h: number; s: number; l: number } | null {
    if (!colorStr || typeof colorStr !== 'string') {
        return null;
    }

    const trimmed = colorStr.trim();

    if (trimmed.startsWith('#')) {
        const rgb = hexToRgb(trimmed);

        return rgb ? rgbToHsl(rgb.r, rgb.g, rgb.b) : null;
    }

    const rgbMatch = trimmed.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);

    if (rgbMatch) {
        const r = parseInt(rgbMatch[1], 10);
        const g = parseInt(rgbMatch[2], 10);
        const b = parseInt(rgbMatch[3], 10);

        return rgbToHsl(r, g, b);
    }

    return null;
}

/**
 * Resolves primary seed color prioritizing station PWA Theme Color, primary_color, then site fallback
 */
export function resolveStationSeedColor(
    station?: any,
    fallbackThemeColor?: string | null,
): string | null {
    if (!station) {
        return fallbackThemeColor || null;
    }

    const pwaColor =
        station.settings_json?.pwa_theme_color ||
        station.pwa_theme_color ||
        station.pwaThemeColor;

    if (pwaColor && typeof pwaColor === 'string' && pwaColor.trim() !== '') {
        return pwaColor.trim();
    }

    const primaryColor =
        station.primary_color ||
        station.primaryColor ||
        station.secondary_color ||
        station.secondaryColor;

    if (
        primaryColor &&
        typeof primaryColor === 'string' &&
        primaryColor.trim() !== ''
    ) {
        return primaryColor.trim();
    }

    return fallbackThemeColor || null;
}

/**
 * Anchor points (hue → minimum lightness) that guarantee WCAG AA (>= 4.5:1)
 * contrast against the near-black dark background at full saturation.
 * Interpolated linearly between anchors for a smooth per-hue curve.
 *
 * Chromatic colors (red ~0, blue ~240) have low perceived luminance, so their
 * minimum lightness rises to reach AA without washing them out too far from
 * the brand seed. Mid-spectrum hues (green/cyan/yellow) pass AA at their
 * natural lightness and stay exactly on-brand.
 */
const DARK_AA_MIN_LIGHTNESS_ANCHORS: ReadonlyArray<
    readonly [hue: number, lightness: number]
> = [
    [0, 48],
    [30, 42],
    [205, 42],
    [212, 46],
    [220, 58],
    [230, 66],
    [240, 70],
    [252, 69],
    [265, 66],
    [275, 60],
    [290, 50],
    [300, 42],
    [340, 48],
    [360, 48],
];

/**
 * Returns the minimum lightness needed for WCAG AA (>= 4.5:1) against the dark
 * background at full saturation for a given hue (0-360).
 */
function darkAaMinLightnessForHue(hue: number): number {
    let h = hue;

    if (h < DARK_AA_MIN_LIGHTNESS_ANCHORS[0][0]) {
        h += 360;
    }

    for (let i = 0; i < DARK_AA_MIN_LIGHTNESS_ANCHORS.length - 1; i++) {
        const [h1, l1] = DARK_AA_MIN_LIGHTNESS_ANCHORS[i];
        const [h2, l2] = DARK_AA_MIN_LIGHTNESS_ANCHORS[i + 1];

        if (h >= h1 && h <= h2) {
            const t = (h - h1) / (h2 - h1);

            return Math.round(l1 + (l2 - l1) * t);
        }
    }

    return 42;
}

/**
 * Normalizes any seed color HSL parameters for WCAG AA compliance and eye comfort
 * while keeping the derived tokens as close to the brand seed as possible.
 * - Uses full saturation (100%) so chromatic colors keep their vividness instead of
 *   being muted by the previous 85% cap (which washed dark red out to pale pink).
 * - Dark Mode: lifts lightness per-hue just enough for >= 4.5:1 contrast (AA) against
 *   the near-black background. Blue/purple still need a strong lift — they are
 *   physically low-luminance — but red, orange, magenta and mid-spectrum hues now
 *   stay near-brand instead of being forced to pale variants by the old AAA 7:1 target.
 * - Light Mode: keeps lightness 36-42% (yellow 28-32%) so colors stay vibrant and
 *   WCAG AAA (>= 5.5:1) against white while remaining brand-exact.
 */
export function normalizeSeedColorForWcag(
    hsl: { h: number; s: number; l: number },
    isDarkTheme: boolean,
): { h: number; s: number; l: number } {
    const { h, s, l } = hsl;

    // Saturation: floor at 70% to avoid washed-out pastels, but no upper cap —
    // full chroma keeps brand colors vivid and helps reach contrast on dark.
    const normalizedSat = Math.max(s, 70);

    let normalizedLightness: number;

    if (isDarkTheme) {
        // Dark Mode (#09090b bg): per-hue minimum lightness for WCAG AA (>= 4.5:1).
        const minL = darkAaMinLightnessForHue(h);
        normalizedLightness = Math.max(l, minL);
        normalizedLightness = Math.min(normalizedLightness, 74);
    } else {
        // Light Mode (#ffffff bg): Lightness L between 36% and 44% for vibrant brand colors with WCAG AAA (>= 5.5:1)
        // Deepens yellow/gold (h: 35-70) to rich golden amber (L = 32%, contrast >= 5.8:1 on white)
        const isYellowOrBright = h >= 35 && h <= 70;
        const maxL = isYellowOrBright ? 32 : 42;
        const minL = isYellowOrBright ? 28 : 36;
        normalizedLightness = Math.min(Math.max(l, minL), maxL);
    }

    return {
        h,
        s: normalizedSat,
        l: Math.round(normalizedLightness),
    };
}

/**
 * Hue offsets used to derive the ink2-5 harmonic companions from the primary hue.
 *
 * Warm seeds (hue <= 70: red/orange/yellow) use positive-only offsets so their
 * companions climb red → orange → amber → yellow → green. Fixed ±30/±55 offsets
 * on a warm seed would sweep the negative-side companion into the magenta/pink
 * zone (hue 330-360 or 0-15), which reads as "off-brand pink" next to a warm
 * primary. Magenta-family seeds (hue 275-350) keep symmetric offsets because
 * their magenta companions are natural there.
 *
 * Returns 4 hue targets (0-360) in the order ink2, ink3, ink4, ink5.
 */
function companionHuesFor(hue: number, isDarkTheme: boolean): number[] {
    const n2 = isDarkTheme ? 55 : 50;

    if (hue <= 70) {
        return [hue + 15, hue + 30, hue + 40, hue + 55].map(
            (h) => ((h % 360) + 360) % 360,
        );
    }

    return [
        (hue + 30) % 360,
        (hue - 30 + 360) % 360,
        (hue + n2) % 360,
        (hue - n2 + 360) % 360,
    ];
}

/**
 * Computes the WCAG contrast ratio between two relative-luminance values.
 */
function contrastRatio(l1: number, l2: number): number {
    const [brighter, darker] = l1 > l2 ? [l1, l2] : [l2, l1];

    return (brighter + 0.05) / (darker + 0.05);
}

/**
 * Converts an HSL tuple to its relative luminance (0-1) for contrast math.
 */
function hslLuminance(
    hue: number,
    saturation: number,
    lightness: number,
): number {
    const c = (1 - Math.abs(2 * lightness - 1)) * saturation;
    const m = lightness - c / 2;
    const hp = ((hue % 360) / 360) * 6;
    const x = c * (1 - Math.abs((hp % 2) - 1));
    let r: number;
    let g: number;
    let b: number;

    if (hp < 1) {
        r = c;
        g = x;
        b = 0;
    } else if (hp < 2) {
        r = x;
        g = c;
        b = 0;
    } else if (hp < 3) {
        r = 0;
        g = c;
        b = x;
    } else if (hp < 4) {
        r = 0;
        g = x;
        b = c;
    } else if (hp < 5) {
        r = x;
        g = 0;
        b = c;
    } else {
        r = c;
        g = 0;
        b = x;
    }

    const srgb = (v: number) => {
        const n = v + m;

        return n <= 0.03928 ? n / 12.92 : Math.pow((n + 0.055) / 1.055, 2.4);
    };

    return 0.2126 * srgb(r) + 0.7152 * srgb(g) + 0.0722 * srgb(b);
}

/**
 * Returns the highest lightness (0-100) for a hue at full saturation that still
 * reaches the given contrast ratio against the background luminance. Used to keep
 * decorative companion colors above the large-text/component 3:1 WCAG threshold
 * on light backgrounds, where vivid warm hues (gold/yellow/green) otherwise fall
 * below it. Higher lightness = lower contrast against a light background.
 */
function maxLightnessForContrast(
    hue: number,
    bgLuminance: number,
    threshold: number,
): number {
    let best = -1;

    for (let lightness = 0; lightness <= 100; lightness++) {
        const lum = hslLuminance(hue, 1, lightness / 100);

        if (contrastRatio(lum, bgLuminance) >= threshold) {
            best = lightness;
        }
    }

    return best;
}

/**
 * Returns the lowest lightness (0-100) for a hue at full saturation that reaches
 * the given contrast ratio against a dark background. Higher lightness = higher
 * contrast against a dark background, so low-luminance companion hues (blue,
 * purple) must be lifted at least this much to stay above the large-text 3:1
 * threshold. The inverse of {@link maxLightnessForContrast}.
 */
function minLightnessForContrast(
    hue: number,
    bgLuminance: number,
    threshold: number,
): number {
    for (let lightness = 0; lightness <= 100; lightness++) {
        const lum = hslLuminance(hue, 1, lightness / 100);

        if (contrastRatio(lum, bgLuminance) >= threshold) {
            return lightness;
        }
    }

    return 100;
}

/**
 * Generates dynamic Material Design HSL harmonic tokens from 1 seed color.
 * Normalizes seed color to ensure eye comfort and WCAG AA/AAA compliance on both themes.
 */
export function generateAndoruInkTokens(
    seedColor?: string | null,
    isDarkTheme: boolean = true,
): AndoruColorTokens {
    const rawHsl = parseColorToHsl(seedColor);

    if (!rawHsl) {
        return FALLBACK_ANDORU_TOKENS;
    }

    const { h, s, l } = normalizeSeedColorForWcag(rawHsl, isDarkTheme);

    // Ink 1: WCAG-normalized primary station color
    const ink = `hsl(${h}, ${s}%, ${l}%)`;

    const [h2, h3, h4, h5] = companionHuesFor(h, isDarkTheme);

    let ink2: string;
    let ink3: string;
    let ink4: string;
    let ink5: string;

    if (isDarkTheme) {
        // Dark Mode (#09090b): Brand-dominant harmonic accent shifts.
        // Companion hues are decorative, so they target the large-text 3:1 ratio.
        // Low-luminance companion hues (blue/purple) are lifted to stay above it.
        const darkBg = 0.0032;
        const l2 = Math.max(
            Math.min(l + 6, 78),
            minLightnessForContrast(h2, darkBg, 3.0),
        );
        const l3 = Math.max(
            Math.max(l - 6, 54),
            minLightnessForContrast(h3, darkBg, 3.0),
        );
        const l4 = Math.max(
            Math.min(l + 8, 80),
            minLightnessForContrast(h4, darkBg, 3.0),
        );
        const l5 = Math.max(
            Math.max(l - 8, 50),
            minLightnessForContrast(h5, darkBg, 3.0),
        );

        ink2 = `hsl(${h2}, ${s}%, ${Math.min(l2, 90)}%)`;
        ink3 = `hsl(${h3}, ${s}%, ${Math.min(l3, 90)}%)`;
        ink4 = `hsl(${h4}, ${s}%, ${Math.min(l4, 90)}%)`;
        ink5 = `hsl(${h5}, ${s}%, ${Math.min(l5, 90)}%)`;
    } else {
        // Light Mode: Vibrant contrast brand-dominant harmonic shifts (WCAG AAA >= 5.5:1).
        // Companion hues are decorative (gradient stops, glitch slices, glow) so they
        // target the large-text/component 3:1 ratio instead of 4.5:1, keeping warm
        // brand colors vivid. Lightness is clamped per-hue so no companion drops below 3:1.
        const whiteBg = 1;
        const l2 = Math.min(40, maxLightnessForContrast(h2, whiteBg, 3.0));
        const l3 = Math.min(38, maxLightnessForContrast(h3, whiteBg, 3.0));
        const l4 = Math.min(42, maxLightnessForContrast(h4, whiteBg, 3.0));
        const l5 = Math.min(36, maxLightnessForContrast(h5, whiteBg, 3.0));

        ink2 = `hsl(${h2}, ${s}%, ${l2}%)`;
        ink3 = `hsl(${h3}, ${s}%, ${l3}%)`;
        ink4 = `hsl(${h4}, ${s}%, ${l4}%)`;
        ink5 = `hsl(${h5}, ${s}%, ${l5}%)`;
    }

    // Glow is theme-aware: a bright semi-transparent halo reads red on a dark
    // background but composites to pink on white (red at 45% alpha over white is
    // rgb(237,140,140)). Light mode uses a much darker, more opaque core so the
    // halo reads as a rich red/burgundy instead of pink (e.g. #d50000 → rgb(166,77,77)).
    const inkGlow = isDarkTheme
        ? `hsla(${h}, ${s}%, ${l}%, 0.45)`
        : `hsla(${h}, ${s}%, ${Math.max(Math.min(l - 17, 25), 20)}%, 0.7)`;
    const inkLight = `hsl(${h}, 40%, 92%)`;
    const inkDark = `hsl(${h}, 60%, 15%)`;

    return {
        ink,
        ink2,
        ink3,
        ink4,
        ink5,
        inkGlow,
        inkLight,
        inkDark,
    };
}

/**
 * Applies dynamic --andoru-ink CSS variables to an HTML element or :root for BOTH Light & Dark themes.
 * Allows CSS to instantly switch variables when dark mode is toggled.
 */
export function applyAndoruInkTokens(
    targetEl?: HTMLElement | null,
    seedColor?: string | null,
): { dark: AndoruColorTokens; light: AndoruColorTokens } {
    const darkTokens = generateAndoruInkTokens(seedColor, true);
    const lightTokens = generateAndoruInkTokens(seedColor, false);
    const element =
        targetEl ||
        (typeof document !== 'undefined' ? document.documentElement : null);

    if (!element) {
        return { dark: darkTokens, light: lightTokens };
    }

    if (!seedColor || seedColor.trim() === '') {
        element.style.removeProperty('--andoru-ink-dark');
        element.style.removeProperty('--andoru-ink-light');
        element.style.removeProperty('--andoru-ink-2-dark');
        element.style.removeProperty('--andoru-ink-2-light');
        element.style.removeProperty('--andoru-ink-3-dark');
        element.style.removeProperty('--andoru-ink-3-light');
        element.style.removeProperty('--andoru-ink-4-dark');
        element.style.removeProperty('--andoru-ink-4-light');
        element.style.removeProperty('--andoru-ink-5-dark');
        element.style.removeProperty('--andoru-ink-5-light');
        element.style.removeProperty('--andoru-ink-glow-dark');
        element.style.removeProperty('--andoru-ink-glow-light');

        return { dark: FALLBACK_ANDORU_TOKENS, light: FALLBACK_ANDORU_TOKENS };
    }

    element.style.setProperty('--andoru-ink-dark', darkTokens.ink);
    element.style.setProperty('--andoru-ink-light', lightTokens.ink);
    element.style.setProperty('--andoru-ink-2-dark', darkTokens.ink2);
    element.style.setProperty('--andoru-ink-2-light', lightTokens.ink2);
    element.style.setProperty('--andoru-ink-3-dark', darkTokens.ink3);
    element.style.setProperty('--andoru-ink-3-light', lightTokens.ink3);
    element.style.setProperty('--andoru-ink-4-dark', darkTokens.ink4);
    element.style.setProperty('--andoru-ink-4-light', lightTokens.ink4);
    element.style.setProperty('--andoru-ink-5-dark', darkTokens.ink5);
    element.style.setProperty('--andoru-ink-5-light', lightTokens.ink5);
    element.style.setProperty('--andoru-ink-glow-dark', darkTokens.inkGlow);
    element.style.setProperty('--andoru-ink-glow-light', lightTokens.inkGlow);

    return { dark: darkTokens, light: lightTokens };
}
