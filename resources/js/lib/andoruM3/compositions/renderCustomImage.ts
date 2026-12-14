import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { fillBaseGradient, getArtisticPalette } from './utils';

/**
 * Own Background: Smart Cover-Fit (center-crop, never stretched).
 */
export function renderCustomImage(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
): void {
    const artistic = getArtisticPalette(options);
    const img = options.customBackgroundImage;

    if (!img) {
        fillBaseGradient(
            ctx,
            width,
            height,
            artistic.baseStart,
            artistic.baseEnd,
        );

        return;
    }

    const imgW =
        img instanceof HTMLImageElement
            ? img.naturalWidth || img.width
            : img.width;
    const imgH =
        img instanceof HTMLImageElement
            ? img.naturalHeight || img.height
            : img.height;

    if (!imgW || !imgH) {
        fillBaseGradient(
            ctx,
            width,
            height,
            artistic.baseStart,
            artistic.baseEnd,
        );

        return;
    }

    const scale = Math.max(width / imgW, height / imgH);
    const drawW = imgW * scale;
    const drawH = imgH * scale;
    const drawX = (width - drawW) * 0.5;
    const drawY = (height - drawH) * 0.5;

    ctx.fillStyle = artistic.baseStart;
    ctx.fillRect(0, 0, width, height);

    try {
        ctx.drawImage(img, drawX, drawY, drawW, drawH);
    } catch {
        fillBaseGradient(
            ctx,
            width,
            height,
            artistic.baseStart,
            artistic.baseEnd,
        );
    }
}
