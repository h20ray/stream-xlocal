import { describe, expect, it } from 'vitest';
import { generateAndoruM3Theme } from '../andoruM3Scheme';

describe('andoruM3Scheme', () => {
    it('generates full Material 3 Expressive theme with valid Light and Dark roles', () => {
        const theme = generateAndoruM3Theme('#7c3aed', 'expressive');

        expect(theme.seedHex.toLowerCase()).toBe('#7c3aed');
        expect(theme.variant).toBe('expressive');

        // Light roles
        expect(theme.light.primary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.onPrimary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.primaryContainer.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.secondary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.tertiary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.light.surface.hex).toMatch(/^#[0-9a-f]{6}$/i);

        // Dark roles
        expect(theme.dark.primary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.onPrimary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.primaryContainer.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.secondary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.tertiary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(theme.dark.surface.hex).toMatch(/^#[0-9a-f]{6}$/i);

        // Dark surface should have low tone (< 30) and Light surface should have high tone (> 80)
        expect(theme.dark.surface.hct.tone).toBeLessThan(30);
        expect(theme.light.surface.hct.tone).toBeGreaterThan(80);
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

    it('supports multiple M3 variants like vibrant, fruit_salad, rainbow, and tonal_spot', () => {
        const seed = '#00c853';

        const expressive = generateAndoruM3Theme(seed, 'expressive');
        const vibrant = generateAndoruM3Theme(seed, 'vibrant');
        const fruitSalad = generateAndoruM3Theme(seed, 'fruit_salad');
        const tonalSpot = generateAndoruM3Theme(seed, 'tonal_spot');

        expect(expressive.variant).toBe('expressive');
        expect(vibrant.variant).toBe('vibrant');
        expect(fruitSalad.variant).toBe('fruit_salad');
        expect(tonalSpot.variant).toBe('tonal_spot');

        // All should produce valid hexes
        expect(vibrant.light.primary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(fruitSalad.light.secondary.hex).toMatch(/^#[0-9a-f]{6}$/i);
        expect(tonalSpot.dark.tertiary.hex).toMatch(/^#[0-9a-f]{6}$/i);
    });

    it('handles invalid hex gracefully with fallback seed', () => {
        const theme = generateAndoruM3Theme('not-a-color');

        expect(theme.seedHex).toBe('#7c3aed');
        expect(theme.light.primary.hex).toMatch(/^#[0-9a-f]{6}$/i);
    });
});
