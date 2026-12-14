import { describe, expect, it } from 'vitest';
import { contrastRatio } from '@/lib/color/colorContrast';
import { generateAndoruM3Theme } from '../andoruM3Scheme';

describe('andoruM3Scheme', () => {
    it('generates full Material 3 Expressive theme with valid Light and Dark roles', () => {
        const theme = generateAndoruM3Theme('#7c3aed', 'expressive');

        expect(theme.seedHex.toLowerCase()).toBe('#7c3aed');
        expect(theme.variant).toBe('expressive');

        expect(theme.light.primary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.onPrimary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.primaryContainer.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.secondary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.tertiary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.surface.hex).toMatch(/^#[0-9a-f]{6}$/i);

        expect(theme.dark.primary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.onPrimary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.primaryContainer.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.secondary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.tertiary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.surface.hex).toMatch(/^#[0-9a-f]{6}$/i);

        expect(theme.dark.surface.hct.tone).toBeLessThan(30);
        expect(theme.light.surface.hct.tone).toBeGreaterThan(80);
    });

    it('guarantees WCAG AA brandSyncHex against white for bright/pastel seeds', () => {
        const seeds = ['#ffee00', '#a7f3d0', '#f9a8d4', '#7c3aed', '#1e293b'];

        for (const seed of seeds) {
            const theme = generateAndoruM3Theme(seed, 'expressive');
            expect(theme.brandSyncHex).toMatch(/^#[0-9a-f]{6}$/i);
            expect(
                contrastRatio(theme.brandSyncHex, '#ffffff'),
            ).toBeGreaterThanOrEqual(4.5);
        }
    });

    it('uses secondary and tertiary seeds for artistic palettes when provided', () => {
        const single = generateAndoruM3Theme('#7c3aed', 'expressive', 0.0);
        const multi = generateAndoruM3Theme('#7c3aed', 'expressive', 0.0, {
            secondarySeedHex: '#00c853',
            tertiarySeedHex: '#ff6d00',
        });

        expect(multi.artistic.dark.accent1).not.toBe(
            single.artistic.dark.accent1,
        );
        expect(multi.artistic.dark.accent2).not.toBe(
            single.artistic.dark.accent2,
        );
    });

    it('supports contrastLevel scaling (0.0, 0.5, 1.0)', () => {
        const std = generateAndoruM3Theme('#4f46e5', 'expressive', 0.0);
        const high = generateAndoruM3Theme('#4f46e5', 'expressive', 1.0);

        expect(high.contrastLevel).toBe(1.0);
        expect(high.artistic.dark.vivid).not.toBe(std.artistic.dark.vivid);
    });

    it('generates 13-stop tonal palettes for primary, secondary, tertiary, neutral', () => {
        const theme = generateAndoruM3Theme('#4f46e5', 'expressive');

        expect(theme.palettes.primary[40]).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.palettes.primary[80]).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.palettes.secondary[40]).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.palettes.tertiary[40]).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.palettes.neutral[10]).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.palettes.neutral[90]).toMatch(/^#[0-9a-f]{6}$/i);
    });

    it('handles invalid hex gracefully with fallback seed', () => {
        const theme = generateAndoruM3Theme('not-a-color');

        expect(theme.seedHex).toBe('#7c3aed');
        expect(theme.light.primary.hex).toMatch(/^#[0-9a-f]{6}$/i);
    });
});
