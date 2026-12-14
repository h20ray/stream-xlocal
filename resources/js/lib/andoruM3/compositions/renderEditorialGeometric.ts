import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { drawRoundedRect, fillBaseGradient, getArtisticPalette } from './utils';

/**
 * Editorial Geometric: Swiss/Bauhaus rule-of-thirds composition with
 * randomized layout variants and balanced negative space.
 */
export function renderEditorialGeometric(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const artistic = getArtisticPalette(options);
    fillBaseGradient(ctx, width, height, artistic.baseStart, artistic.baseEnd);

    const minDim = Math.min(width, height);
    const flipX = prng() > 0.5;
    const flipY = prng() > 0.5;
    const px = (x: number) => (flipX ? width - x : x);
    const py = (y: number) => (flipY ? height - y : y);

    ctx.save();

    // 1. Oversized background arch anchored to outer third
    const archW = width * (0.32 + prng() * 0.1);
    const archH = height * (0.72 + prng() * 0.18);
    const archX = flipX ? width * 0.08 : width - archW - width * 0.08;
    const archY = flipY ? 0 : height - archH;

    ctx.fillStyle = artistic.deep;
    ctx.globalAlpha = 0.72;
    ctx.beginPath();

    if (typeof ctx.roundRect === 'function') {
        ctx.roundRect(
            archX,
            archY,
            archW,
            archH,
            flipY
                ? [0, 0, archW * 0.5, archW * 0.5]
                : [archW * 0.5, archW * 0.5, 0, 0],
        );
    } else {
        drawRoundedRect(ctx, archX, archY, archW, archH, archW * 0.35);
    }

    ctx.fill();

    // 2. Large primary circle on golden-ratio anchor
    const circleR = minDim * (0.28 + prng() * 0.08);
    ctx.fillStyle = artistic.vivid;
    ctx.globalCompositeOperation = options.isDark ? 'screen' : 'multiply';
    ctx.globalAlpha = options.isDark ? 0.42 : 0.28;
    ctx.beginPath();
    ctx.arc(px(width * 0.24), py(height * 0.32), circleR, 0, Math.PI * 2);
    ctx.fill();

    // 3. Accent rotated pill
    const pillW = minDim * (0.58 + prng() * 0.16);
    const pillH = minDim * (0.17 + prng() * 0.05);
    const pillAngle = (flipX ? -1 : 1) * (0.35 + prng() * 0.35);

    ctx.save();
    ctx.translate(px(width * 0.78), py(height * 0.26));
    ctx.rotate(pillAngle);
    ctx.globalCompositeOperation = 'source-over';
    ctx.fillStyle = artistic.accent1;
    ctx.globalAlpha = 0.55;
    ctx.beginPath();
    drawRoundedRect(ctx, -pillW * 0.5, -pillH * 0.5, pillW, pillH, pillH * 0.5);
    ctx.fill();
    ctx.restore();

    // 4. Secondary accent quarter disk at corner
    ctx.globalCompositeOperation = 'source-over';
    ctx.fillStyle = artistic.accent2;
    ctx.globalAlpha = 0.48;
    ctx.beginPath();
    ctx.arc(
        flipX ? width : 0,
        flipY ? 0 : height,
        minDim * (0.32 + prng() * 0.1),
        0,
        Math.PI * 2,
    );
    ctx.fill();

    ctx.restore();
}
