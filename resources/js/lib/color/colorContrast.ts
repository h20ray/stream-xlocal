import { colorToRgb, hslToHex, rgbToHsl } from './colorConverter';

export function relativeLuminance(r: number, g: number, b: number): number {
    const toLinear = (c: number): number => {
        const s = c / 255;

        return s <= 0.04045 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    };

    return 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b);
}

/**
 * Returns the contrast ratio between two hex/HSL/RGB colours (WCAG 2.1).
 */
export function contrastRatio(color1: string, color2: string): number {
    const c1 = colorToRgb(color1);
    const c2 = colorToRgb(color2);

    if (!c1 || !c2) {
        return 1;
    }

    const l1 = relativeLuminance(c1.r, c1.g, c1.b);
    const l2 = relativeLuminance(c2.r, c2.g, c2.b);
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);

    return (lighter + 0.05) / (darker + 0.05);
}

/**
 * Returns '#ffffff' or '#000000' — whichever has better WCAG contrast
 * against the given background colour.
 */
export function wcagForeground(backgroundHex: string): string {
    return contrastRatio(backgroundHex, '#ffffff') >=
        contrastRatio(backgroundHex, '#000000')
        ? '#ffffff'
        : '#000000';
}

/**
 * Adjust a colour's lightness to meet a minimum contrast ratio against
 * a given background. Returns the adjusted hex, or the input unchanged
 * if it already passes.
 */
export function ensureContrast(
    foregroundHex: string,
    backgroundHex: string,
    minRatio = 3.0,
): string {
    const fg = colorToRgb(foregroundHex);

    if (!fg) {
        return foregroundHex;
    }

    const { h, s, l } = rgbToHsl(fg.r, fg.g, fg.b);
    const bg = colorToRgb(backgroundHex);

    if (!bg) {
        return foregroundHex;
    }

    const bgLum = relativeLuminance(bg.r, bg.g, bg.b);
    const isBgDark = bgLum <= 0.5;

    // Check if the foreground is grayscale (low saturation)
    const isGrayscale = s < 0.15;

    if (isGrayscale) {
        return isBgDark ? '#ffffff' : '#000000';
    }

    if (contrastRatio(foregroundHex, backgroundHex) >= minRatio) {
        return foregroundHex;
    }

    const darken = bgLum > 0.5;
    let adjusted = l;

    for (let i = 0; i < 20; i++) {
        adjusted = darken
            ? Math.max(0, adjusted - 0.05)
            : Math.min(1, adjusted + 0.05);

        const candidate = hslToHex(h, s, adjusted);

        if (contrastRatio(candidate, backgroundHex) >= minRatio) {
            return candidate;
        }
    }

    return bgLum > 0.5 ? '#000000' : '#ffffff';
}
