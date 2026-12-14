import {
    computeRequiredScrimAlpha,
    evaluateLogoContrast,
    measureCanvasRegionStats,
    measureLogoLuminance,
} from './andoruM3Contrast';
import type { AndoruM3WcagReport } from './andoruM3Contrast';
import { ANDORU_M3_DIMENSIONS } from './andoruM3Dimensions';
import type { AndoruM3WallpaperAspectRatio } from './andoruM3Dimensions';
import { computeLogoRect, renderLogoOverlay } from './andoruM3LogoRenderer';
import type { LogoBackdropConfig } from './andoruM3LogoRenderer';
import { createPrng } from './andoruM3Prng';
import type { AndoruM3Theme } from './andoruM3Scheme';
import { renderAndoruM3Composition } from './compositions';
import { scalePx } from './compositions/utils';
import { applyAndoruM3FilmGrain } from './shaders/andoruM3FilmGrain';

export type AndoruM3WallpaperComposition =
    | 'solid_color'
    | 'custom_image'
    | 'silk_aurora'
    | 'fluid_ribbons'
    | 'bento_mosaic'
    | 'topographic_contour'
    | 'studio_spotlight'
    | 'editorial_geometric'
    | 'prism_glass'
    | 'minimalist_mesh';

export type AndoruM3SolidColorMode =
    'surface' | 'primary_container' | 'primary' | 'deep' | 'custom';

export type AndoruM3AdaptiveBackdropMode = 'auto' | 'on' | 'off';

export type { AndoruM3WallpaperAspectRatio };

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
    solidColorMode?: AndoruM3SolidColorMode;
    customSolidHex?: string | null;
    customBackgroundImage?: HTMLImageElement | HTMLCanvasElement | null;
    customBgOverlayOpacity?: number | null;
    adaptiveBackdrop?: AndoruM3AdaptiveBackdropMode;
    logoLuminance?: number | null;
    logoImage?: HTMLImageElement | HTMLCanvasElement | null;
    includeLogo?: boolean;
    logoScale?: number; // 0.3 to 0.9
    logoElevation?: number; // 0 to 5
    onMetrics?: (report: AndoruM3WcagReport | null) => void;
}

export { ANDORU_M3_DIMENSIONS };

function applyBleedSafeBlur(
    ctx: CanvasRenderingContext2D,
    canvas: HTMLCanvasElement,
    width: number,
    height: number,
    blurAmount: number,
    fallbackColor: string,
): void {
    try {
        const pad = Math.ceil(blurAmount * 2);
        const temp = document.createElement('canvas');
        temp.width = width + pad * 2;
        temp.height = height + pad * 2;
        const tempCtx = temp.getContext('2d');

        if (!tempCtx) {
            return;
        }

        tempCtx.fillStyle = fallbackColor;
        tempCtx.fillRect(0, 0, temp.width, temp.height);
        // Stretch slightly first so edge pixels bleed outward, then draw sharp center
        tempCtx.drawImage(
            canvas,
            0,
            0,
            width,
            height,
            0,
            0,
            temp.width,
            temp.height,
        );
        tempCtx.drawImage(canvas, pad, pad);

        ctx.save();
        ctx.clearRect(0, 0, width, height);
        ctx.filter = `blur(${blurAmount}px)`;
        ctx.drawImage(temp, -pad, -pad);
        ctx.restore();
    } catch {
        // Some environments cannot blur; skip gracefully.
    }
}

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

    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    if (!ctx) {
        options.onMetrics?.(null);

        return canvas;
    }

    const prng = createPrng(options.seed ?? 1337);
    const composition = options.composition ?? 'silk_aurora';
    const roles = options.isDark ? options.theme.dark : options.theme.light;
    const adaptiveMode = options.adaptiveBackdrop ?? 'auto';

    // 1. Render Composition
    renderAndoruM3Composition(composition, ctx, width, height, options, prng);

    // 2. Smart Busyness Auto-Blur for Own Background when blurAmount is 0
    let effectiveBlur = options.blurAmount ?? 0;
    let autoBlurApplied: number | undefined;

    if (
        composition === 'custom_image' &&
        options.customBackgroundImage &&
        effectiveBlur === 0 &&
        adaptiveMode !== 'off'
    ) {
        const centerStats = measureCanvasRegionStats(
            ctx,
            width * 0.25,
            height * 0.25,
            width * 0.5,
            height * 0.5,
        );

        if (centerStats && centerStats.stdDev > 0.18) {
            effectiveBlur = Math.min(
                18,
                Math.max(6, Math.round(scalePx(width, height, 12))),
            );
            autoBlurApplied = effectiveBlur;
        }
    }

    // 3. Apply Bleed-Safe Blur Filter
    if (effectiveBlur > 0) {
        applyBleedSafeBlur(
            ctx,
            canvas,
            width,
            height,
            effectiveBlur,
            roles.surface.hex,
        );
    }

    // 4. Auto Contrast Veil for Own Background (or manual overlay dimming)
    if (composition === 'custom_image' && options.customBackgroundImage) {
        const manualOpacity = options.customBgOverlayOpacity;

        if (manualOpacity != null) {
            if (manualOpacity > 0) {
                const rgb = options.isDark ? '6, 8, 16' : '250, 251, 255';
                ctx.fillStyle = `rgba(${rgb}, ${Math.min(0.85, Math.max(0, manualOpacity))})`;
                ctx.fillRect(0, 0, width, height);
            }
        } else if (adaptiveMode !== 'off') {
            const logoLum =
                options.logoLuminance ??
                (options.logoImage
                    ? measureLogoLuminance(options.logoImage)
                    : null);
            const targetRatio = options.theme.contrastLevel >= 1.0 ? 7.0 : 4.5;
            const regionStats = measureCanvasRegionStats(
                ctx,
                width * 0.25,
                height * 0.25,
                width * 0.5,
                height * 0.5,
            );

            if (logoLum != null && regionStats) {
                const veil = computeRequiredScrimAlpha(
                    logoLum,
                    regionStats.avgLuminance,
                    targetRatio,
                );

                if (veil.alpha > 0) {
                    const rgb =
                        veil.scrimColor === 'dark'
                            ? '6, 8, 16'
                            : '250, 251, 255';
                    ctx.fillStyle = `rgba(${rgb}, ${veil.alpha})`;
                    ctx.fillRect(0, 0, width, height);
                }
            }
        }
    }

    // 5. Apply Tactile Dual-Pass Film Grain Texture (capped at 5% max)
    const grainIntensity = Math.min(
        0.05,
        Math.max(0, options.grainIntensity ?? 0),
    );
    applyAndoruM3FilmGrain(ctx, width, height, grainIntensity, prng);

    // 6. WCAG Evaluation & Adaptive Safe-Zone Backdrop behind Logo
    let backdropConfig: LogoBackdropConfig | undefined;

    if (options.includeLogo && options.logoImage) {
        const rect = computeLogoRect(
            width,
            height,
            options.logoImage,
            options.logoScale ?? 0.6,
        );
        const logoLum =
            options.logoLuminance ?? measureLogoLuminance(options.logoImage);
        const regionStats = rect
            ? measureCanvasRegionStats(
                  ctx,
                  rect.drawX,
                  rect.drawY,
                  rect.drawW,
                  rect.drawH,
              )
            : null;

        if (logoLum != null && regionStats) {
            const targetRatio = options.theme.contrastLevel >= 1.0 ? 7.0 : 4.5;
            const initialReport = evaluateLogoContrast(
                logoLum,
                regionStats.avgLuminance,
                Boolean(options.isDark),
                regionStats.stdDev,
                false,
                autoBlurApplied,
            );

            const shouldBackdrop =
                adaptiveMode === 'on' ||
                (adaptiveMode === 'auto' && !initialReport.passesAA);

            if (shouldBackdrop) {
                const scrim = computeRequiredScrimAlpha(
                    logoLum,
                    regionStats.avgLuminance,
                    targetRatio,
                );
                const alpha =
                    scrim.alpha > 0
                        ? scrim.alpha
                        : adaptiveMode === 'on'
                          ? 0.45
                          : 0;

                if (alpha > 0) {
                    backdropConfig = {
                        active: true,
                        scrimColor: scrim.scrimColor,
                        alpha,
                    };
                    const scrimLum = scrim.scrimColor === 'dark' ? 0.015 : 0.96;
                    const blendedBgLum =
                        regionStats.avgLuminance * (1 - alpha) +
                        scrimLum * alpha;
                    options.onMetrics?.(
                        evaluateLogoContrast(
                            logoLum,
                            blendedBgLum,
                            Boolean(options.isDark),
                            regionStats.stdDev,
                            true,
                            autoBlurApplied,
                        ),
                    );
                } else {
                    options.onMetrics?.(initialReport);
                }
            } else {
                options.onMetrics?.(initialReport);
            }
        } else {
            options.onMetrics?.(null);
        }
    } else {
        options.onMetrics?.(null);
    }

    // 7. Composite Logo on Top Layer
    renderLogoOverlay(ctx, width, height, options, backdropConfig);

    return canvas;
}

export {
    generateAndoruM3WallpaperBlob,
    generateAndoruM3WallpaperCanvas,
    generateAndoruM3WallpaperDataUrl,
    generateAndoruM3WallpaperFile,
} from './andoruM3Export';
