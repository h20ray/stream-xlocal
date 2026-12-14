import { describe, expect, it } from 'vitest';
import { contrastRatio } from '@/lib/color/colorContrast';
import {
    adjustSolidToneForWcag,
    computeRequiredScrimAlpha,
    evaluateLogoContrast,
} from '../andoruM3Contrast';

describe('andoruM3Contrast', () => {
    it('evaluates AAA, AA, AA_LARGE, and FAIL levels accurately', () => {
        const aaa = evaluateLogoContrast(0.95, 0.02, true);
        expect(aaa.level).toBe('AAA');
        expect(aaa.passesAA).toBe(true);
        expect(aaa.recommendedIsDark).toBe(true);

        const fail = evaluateLogoContrast(0.02, 0.04, true);
        expect(fail.level).toBe('FAIL');
        expect(fail.passesAA).toBe(false);
        expect(fail.recommendedIsDark).toBe(false);
    });

    it('computes scrim alpha to lift failing contrast to targetRatio', () => {
        const lightLogoOnLightBg = computeRequiredScrimAlpha(0.92, 0.85, 4.5);
        expect(lightLogoOnLightBg.scrimColor).toBe('dark');
        expect(lightLogoOnLightBg.alpha).toBeGreaterThan(0.3);
        expect(lightLogoOnLightBg.alpha).toBeLessThanOrEqual(0.82);

        const alreadyPassing = computeRequiredScrimAlpha(0.95, 0.01, 4.5);
        expect(alreadyPassing.alpha).toBe(0);
    });

    it('adjusts solid color tone to pass WCAG AA against white or dark logo', () => {
        const adjustedForWhiteLogo = adjustSolidToneForWcag(
            '#fde047',
            0.95,
            4.5,
        );
        expect(adjustedForWhiteLogo).toMatch(/^#[0-9a-f]{6}$/i);
        expect(
            contrastRatio(adjustedForWhiteLogo, '#ffffff'),
        ).toBeGreaterThanOrEqual(4.5);

        const adjustedForBlackLogo = adjustSolidToneForWcag(
            '#1e1b4b',
            0.01,
            4.5,
        );
        expect(adjustedForBlackLogo).toMatch(/^#[0-9a-f]{6}$/i);
        expect(
            contrastRatio(adjustedForBlackLogo, '#000000'),
        ).toBeGreaterThanOrEqual(4.5);
    });
});
