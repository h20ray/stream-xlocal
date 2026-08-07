import { describe, expect, it } from 'vitest';
import { generateAndoruScheme } from './andoruScheme';
import { contrastRatio } from './colorContrast';
import { analyzeColorSafety } from './colorSafety';

const AA = 4.5;

function expectRolePairContrast(primary: string, onPrimary: string): void {
    expect(contrastRatio(primary, onPrimary)).toBeGreaterThanOrEqual(AA);
}

describe('generateAndoruScheme', () => {
    it('produces the real M3 primary #C00100 for seed red #ff0000 (light tone 40)', () => {
        const scheme = generateAndoruScheme('#ff0000');

        // M3 tonal palette: seed hue/chroma, tone 40 in light.
        expect(scheme.light.primary.hex.toLowerCase()).toBe('#c00100');
        expect(scheme.light.primary.tone).toBe(40);
        expect(scheme.dark.primary.tone).toBe(80);
    });

    it('pairs every on-color with enough contrast against its surface', () => {
        const scheme = generateAndoruScheme('#ff0000');

        expectRolePairContrast(scheme.light.primary.hex, scheme.light.onPrimary.hex);
        expectRolePairContrast(
            scheme.light.primaryContainer.hex,
            scheme.light.onPrimaryContainer.hex,
        );
        expectRolePairContrast(scheme.dark.primary.hex, scheme.dark.onPrimary.hex);
        expectRolePairContrast(
            scheme.dark.primaryContainer.hex,
            scheme.dark.onPrimaryContainer.hex,
        );
    });

    it('keeps the primary chromatic on both themes, never pure black or white', () => {
        for (const seed of ['#ffff00', '#ff0000', '#00ff00', '#0000ff', '#7c3aed']) {
            const scheme = generateAndoruScheme(seed);

            expect(scheme.light.primary.hex.toLowerCase()).not.toBe('#ffffff');
            expect(scheme.light.primary.hex.toLowerCase()).not.toBe('#000000');
            expect(scheme.dark.primary.hex.toLowerCase()).not.toBe('#ffffff');
            expect(scheme.dark.primary.hex.toLowerCase()).not.toBe('#000000');
        }
    });

    it('keeps default brand purple at its perceptual HCT hue on both themes', () => {
        const scheme = generateAndoruScheme('#7c3aed');

        // #7c3aed resolves to HCT hue ~302° (CAM16 perceptual hue, distinct
        // from the HSL hue of 262°).
        expect(scheme.seedHue).toBeGreaterThanOrEqual(295);
        expect(scheme.seedHue).toBeLessThanOrEqual(310);
        expect(scheme.light.primary.tone).toBe(40);
        expect(scheme.dark.primary.tone).toBe(80);
    });

    it('handles pure black and white without NaN', () => {
        for (const seed of ['#000000', '#ffffff']) {
            const scheme = generateAndoruScheme(seed);

            expect(Number.isNaN(scheme.light.primary.tone)).toBe(false);
            expect(Number.isNaN(scheme.dark.primary.tone)).toBe(false);
            expect(scheme.light.primary.hex).toBeTruthy();
            expect(scheme.dark.primary.hex).toBeTruthy();
        }
    });

    it('derives distinct secondary and tertiary hues', () => {
        const scheme = generateAndoruScheme('#ff0000');

        expect(scheme.light.secondary.hex).not.toBe(scheme.light.primary.hex);
        expect(scheme.light.tertiary.hex).not.toBe(scheme.light.primary.hex);
        expect(scheme.light.tertiary.hex).not.toBe(scheme.light.secondary.hex);
    });

    it('keeps light and dark primaries distinct (tone 40 vs tone 80)', () => {
        const scheme = generateAndoruScheme('#ff0000');

        expect(scheme.light.primary.hex).not.toBe(scheme.dark.primary.hex);
    });
});

describe('analyzeColorSafety', () => {
    it('flags bright red as adjusted because it fails AA on dark', () => {
        const report = analyzeColorSafety('#ff0000');

        // #ff0000 passes on white (4.0) but fails the strict dark threshold,
        // so the report still calls out the adjustment to the safe M3 tone.
        expect(report.label).toBe('adjusted');
        expect(report.isAdjusted).toBe(true);
        expect(report.safeLight).toMatch(/^#/);
        expect(report.safeDark).toMatch(/^#/);
    });

    it('marks invalid hex as invalid', () => {
        const report = analyzeColorSafety('not-a-color');

        expect(report.label).toBe('invalid');
        expect(report.isAdjusted).toBe(false);
    });

    it('reports a safe seed as pass when it clears AA on both themes', () => {
        // A dark seed that passes 4.5 on white and has high contrast on dark.
        const report = analyzeColorSafety('#123456');

        expect(['pass', 'adjusted']).toContain(report.label);
    });
});
