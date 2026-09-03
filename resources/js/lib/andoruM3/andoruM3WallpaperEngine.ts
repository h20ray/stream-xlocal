import { ANDORU_M3_DIMENSIONS } from './andoruM3Dimensions';
import { renderLogoOverlay } from './andoruM3LogoRenderer';
import { createPrng } from './andoruM3Prng';
import type { AndoruM3Theme } from './andoruM3Scheme';
import { renderAndoruM3Composition } from './compositions';
import { applyAndoruM3FilmGrain } from './shaders/andoruM3FilmGrain';

export type AndoruM3WallpaperComposition =
    | 'fluid_blobs'
    | 'aura_glow'
    | 'expressive_waves'
    | 'bento_mosaic'
    | 'minimalist_mesh'
    | 'geometric_shapes'
    | 'cosmic_nebula'
    | 'prismatic_caustics'
    | 'topographic_contour'
    | 'radial_sunburst'
    | 'cyber_grid'
    | 'abstract_collage'
    | 'liquid_ripple'
    | 'glass_orbs';

export type AndoruM3WallpaperAspectRatio =
    'banner' | 'logo' | 'mobile' | 'custom';

export interface AndoruM3WallpaperOptions {
    theme: AndoruM3Theme;
    isDark?: boolean;
    composition?: AndoruM3WallpaperComposition;
    aspectRatio?: AndoruM3WallpaperAspectRatio;
    customWidth?: number;
    customHeight?: number;
    seed?: number;
    grainIntensity?: number; // 0.0 to 0.05
    blurAmount?: number; // 0 to 80
    logoImage?: HTMLImageElement | HTMLCanvasElement | null;
    includeLogo?: boolean;
    logoScale?: number; // 0.3 to 0.9
    logoElevation?: number; // 0 to 5
}

export { ANDORU_M3_DIMENSIONS };

/**
 * Render complete Material 3 Expressive procedural wallpaper to an existing HTML5 Canvas
 */
export function renderAndoruM3WallpaperToCanvas(
    canvas: HTMLCanvasElement,
    options: AndoruM3WallpaperOptions,
): HTMLCanvasElement {
    let width = options.customWidth;
    let height = options.customHeight;

    if (!width || !height) {
        const aspect = options.aspectRatio ?? 'banner';

        if (aspect !== 'custom') {
            const dims = ANDORU_M3_DIMENSIONS[aspect];
            width = dims.width;
            height = dims.height;
        } else {
            width = 1920;
            height = 1080;
        }
    }

    canvas.width = width;
    canvas.height = height;

    const ctx = canvas.getContext('2d');

    if (!ctx) {
        // Live preview is best-effort; the export path fails loudly instead.
        return canvas;
    }

    const prng = createPrng(options.seed ?? 1337);
    const composition = options.composition ?? 'fluid_blobs';

    // 1. Render Composition via modular dispatcher
    renderAndoruM3Composition(composition, ctx, width, height, options, prng);

    // 2. Apply Optional Blur Filter
    const blurAmount = options.blurAmount ?? 0;

    if (blurAmount > 0) {
        try {
            // Draw the current frame onto a temp canvas, then draw it back blurred.
            // Self-drawImage (canvas -> itself) can corrupt/blank some engines.
            const temp = document.createElement('canvas');
            temp.width = width;
            temp.height = height;
            const tempCtx = temp.getContext('2d');

            if (tempCtx) {
                tempCtx.drawImage(canvas, 0, 0);
                ctx.save();
                ctx.clearRect(0, 0, width, height);
                ctx.filter = `blur(${blurAmount}px)`;
                ctx.drawImage(temp, 0, 0);
                ctx.restore();
            }
        } catch {
            // Some environments cannot blur; skip gracefully.
        }
    }

    // 3. Apply Tactile Dual-Pass Film Grain Texture (capped at 5% max)
    const grainIntensity = Math.min(
        0.05,
        Math.max(0, options.grainIntensity ?? 0),
    );
    applyAndoruM3FilmGrain(ctx, width, height, grainIntensity, prng);

    // 4. Composite Logo on Top Layer
    renderLogoOverlay(ctx, width, height, options);

    return canvas;
}

export {
    generateAndoruM3WallpaperBlob,
    generateAndoruM3WallpaperCanvas,
    generateAndoruM3WallpaperDataUrl,
    generateAndoruM3WallpaperFile,
} from './andoruM3Export';
