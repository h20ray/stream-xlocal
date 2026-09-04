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

    it('renders wallpaper to canvas across all 14 compositions without error', () => {
        const theme = generateAndoruM3Theme('#7c3aed', 'expressive');
        const compositions = [
            'fluid_blobs',
            'aura_glow',
            'expressive_waves',
            'bento_mosaic',
            'minimalist_mesh',
            'geometric_shapes',
            'cosmic_nebula',
            'prismatic_caustics',
            'topographic_contour',
            'radial_sunburst',
            'cyber_grid',
            'abstract_collage',
            'liquid_ripple',
            'glass_orbs',
        ] as const;

        for (const composition of compositions) {
            const canvas = document.createElement('canvas');
            const result = renderAndoruM3WallpaperToCanvas(canvas, {
                theme,
                composition,
                aspectRatio: 'logo',
                customWidth: 200,
                customHeight: 200,
                grainIntensity: 0.25,
            });

            expect(result).toBe(canvas);
            expect(canvas.width).toBe(200);
            expect(canvas.height).toBe(200);
        }
    });

    it('supports rendering in both dark and light modes with high grain intensity', () => {
        const theme = generateAndoruM3Theme('#4f46e5', 'vibrant');
        const canvas = document.createElement('canvas');

        const darkCanvas = renderAndoruM3WallpaperToCanvas(canvas, {
            theme,
            isDark: true,
            composition: 'cosmic_nebula',
            aspectRatio: 'banner',
            customWidth: 160,
            customHeight: 90,
            grainIntensity: 0.35,
        });
        expect(darkCanvas.width).toBe(160);

        const lightCanvas = renderAndoruM3WallpaperToCanvas(canvas, {
            theme,
            isDark: false,
            composition: 'geometric_shapes',
            aspectRatio: 'banner',
            customWidth: 160,
            customHeight: 90,
            grainIntensity: 0.35,
        });
        expect(lightCanvas.width).toBe(160);
    });

    it('renders logo overlay onto wallpaper when includeLogo is true', () => {
        const theme = generateAndoruM3Theme('#7c3aed', 'expressive');
        const canvas = document.createElement('canvas');

        const logoCanvas = document.createElement('canvas');
        logoCanvas.width = 100;
        logoCanvas.height = 100;

        const result = renderAndoruM3WallpaperToCanvas(canvas, {
            theme,
            composition: 'fluid_blobs',
            aspectRatio: 'banner',
            customWidth: 320,
            customHeight: 180,
            includeLogo: true,
            logoImage: logoCanvas,
            logoScale: 0.5,
            logoElevation: 3,
        });

        expect(result).toBe(canvas);
        expect(canvas.width).toBe(320);
        expect(canvas.height).toBe(180);
    });
});
