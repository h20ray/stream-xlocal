import { describe, expect, it } from 'vitest';
import { generateAndoruM3Theme } from '../andoruM3Scheme';
import {
    ANDORU_M3_DIMENSIONS,
    renderAndoruM3WallpaperToCanvas,
} from '../andoruM3WallpaperEngine';

describe('andoruM3WallpaperEngine', () => {
    it('provides standard aspect ratio dimensions for banner, logo, and mobile', () => {
        expect(ANDORU_M3_DIMENSIONS.banner.width).toBe(2660);
        expect(ANDORU_M3_DIMENSIONS.banner.height).toBe(1496);
        expect(ANDORU_M3_DIMENSIONS.logo.width).toBe(1200);
        expect(ANDORU_M3_DIMENSIONS.logo.height).toBe(1200);
        expect(ANDORU_M3_DIMENSIONS.mobile.width).toBe(1080);
        expect(ANDORU_M3_DIMENSIONS.mobile.height).toBe(1920);
    });

    it('renders wallpaper to canvas across all 10 curated compositions without error', () => {
        const theme = generateAndoruM3Theme('#7c3aed', 'expressive');
        const customBg = document.createElement('canvas');
        customBg.width = 100;
        customBg.height = 100;

        const compositions = [
            'solid_color',
            'custom_image',
            'silk_aurora',
            'fluid_ribbons',
            'bento_mosaic',
            'topographic_contour',
            'studio_spotlight',
            'editorial_geometric',
            'prism_glass',
            'minimalist_mesh',
        ] as const;

        for (const composition of compositions) {
            const canvas = document.createElement('canvas');
            const result = renderAndoruM3WallpaperToCanvas(canvas, {
                theme,
                composition,
                aspectRatio: 'logo',
                customWidth: 200,
                customHeight: 200,
                grainIntensity: 0.005,
                blurAmount: 4,
                customBackgroundImage: customBg,
                solidColorMode: 'primary_container',
            });

            expect(result).toBe(canvas);
            expect(canvas.width).toBe(200);
            expect(canvas.height).toBe(200);
        }
    });

    it('supports rendering in both dark and light modes with adaptive backdrop', () => {
        const theme = generateAndoruM3Theme('#4f46e5', 'vibrant');
        const canvas = document.createElement('canvas');
        const logoCanvas = document.createElement('canvas');
        logoCanvas.width = 80;
        logoCanvas.height = 80;

        const darkCanvas = renderAndoruM3WallpaperToCanvas(canvas, {
            theme,
            isDark: true,
            composition: 'silk_aurora',
            aspectRatio: 'banner',
            customWidth: 160,
            customHeight: 90,
            grainIntensity: 0.015,
            adaptiveBackdrop: 'on',
            includeLogo: true,
            logoImage: logoCanvas,
        });
        expect(darkCanvas.width).toBe(160);

        const lightCanvas = renderAndoruM3WallpaperToCanvas(canvas, {
            theme,
            isDark: false,
            composition: 'editorial_geometric',
            aspectRatio: 'banner',
            customWidth: 160,
            customHeight: 90,
            grainIntensity: 0.015,
            adaptiveBackdrop: 'auto',
            includeLogo: true,
            logoImage: logoCanvas,
        });
        expect(lightCanvas.width).toBe(160);
    });
});
