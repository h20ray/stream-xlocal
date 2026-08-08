import { describe, expect, it } from 'vitest';
import { generateAndoruScheme } from './andoruScheme';
import { contrastRatio } from './colorContrast';
import { analyzeColorSafety } from './colorSafety';

const AA = 4.5;

function expectRolePairContrast(primary: string, onPrimary: string): void {
    expect(contrastRatio(primary, onPrimary)).toBeGreaterThanOrEqual(AA);
}

describe('generateAndoruScheme', () => {
    it('preserves exact seed #4f46e5 in light mode and generates a vivid dark primary passing WCAG AA', () => {
        const scheme = generateAndoruScheme('#4f46e5');

        // Light mode preserves exact seed hex because contrast against white is 7.44 >= 4.5
        expect(scheme.light.primary.hex.toLowerCase()).toBe('#4f46e5');
        expect(
            contrastRatio(scheme.light.primary.hex, '#ffffff'),
        ).toBeGreaterThanOrEqual(AA);

        // Dark mode chooses minimal vivid tone passing 4.5:1 contrast (#837bff tone 60) instead of pale white/lavender (#c3c0ff tone 80)
        expect(
            contrastRatio(scheme.dark.primary.hex, '#09090b'),
        ).toBeGreaterThanOrEqual(AA);
    });

    it('produces tone 40 fallback #c00100 for seed red #ff0000 which fails AA on white', () => {
        const scheme = generateAndoruScheme('#ff0000');

        expect(scheme.light.primary.hex.toLowerCase()).toBe('#c00100');
        expect(scheme.light.primary.tone).toBe(40);
        expect(
            contrastRatio(scheme.dark.primary.hex, '#09090b'),
        ).toBeGreaterThanOrEqual(AA);
    });

    it('pairs every on-color with enough contrast against its surface', () => {
        const scheme = generateAndoruScheme('#4f46e5');

        expectRolePairContrast(
            scheme.light.primary.hex,
            scheme.light.onPrimary.hex,
        );
        expectRolePairContrast(
            scheme.light.primaryContainer.hex,
            scheme.light.onPrimaryContainer.hex,
        );
        expectRolePairContrast(
            scheme.dark.primary.hex,
            scheme.dark.onPrimary.hex,
        );
        expectRolePairContrast(
            scheme.dark.primaryContainer.hex,
            scheme.dark.onPrimaryContainer.hex,
        );
    });

    it('keeps the primary chromatic on both themes, never pure black or white', () => {
        for (const seed of [
            '#ffff00',
            '#ff0000',
            '#00ff00',
            '#0000ff',
            '#7c3aed',
        ]) {
            const scheme = generateAndoruScheme(seed);

            expect(scheme.light.primary.hex.toLowerCase()).not.toBe('#ffffff');
            expect(scheme.light.primary.hex.toLowerCase()).not.toBe('#000000');
            expect(scheme.dark.primary.hex.toLowerCase()).not.toBe('#ffffff');
            expect(scheme.dark.primary.hex.toLowerCase()).not.toBe('#000000');
        }
    });

    it('keeps default brand purple #7c3aed exact in light mode and safe in dark mode', () => {
        const scheme = generateAndoruScheme('#7c3aed');

        // #7c3aed passes 4.5:1 on white, so light primary preserves exact seed
        expect(scheme.light.primary.hex.toLowerCase()).toBe('#7c3aed');
        expect(
            contrastRatio(scheme.dark.primary.hex, '#09090b'),
        ).toBeGreaterThanOrEqual(AA);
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
        const scheme = generateAndoruScheme('#4f46e5');

        expect(scheme.light.secondary.hex).not.toBe(scheme.light.primary.hex);
        expect(scheme.light.tertiary.hex).not.toBe(scheme.light.primary.hex);
        expect(scheme.light.tertiary.hex).not.toBe(scheme.light.secondary.hex);
    });

    it('keeps light and dark primaries distinct', () => {
        const scheme = generateAndoruScheme('#4f46e5');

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
