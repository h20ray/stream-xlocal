import type { AndoruM3WallpaperOptions } from './andoruM3WallpaperEngine';

/**
 * Composite the Logo on Top Layer with scale and elevation drop-shadow
 */
export function renderLogoOverlay(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
): void {
    if (!options.includeLogo || !options.logoImage) {
        return;
    }

    const img = options.logoImage;
    const imgW =
        img instanceof HTMLImageElement
            ? img.naturalWidth || img.width
            : img.width;
    const imgH =
        img instanceof HTMLImageElement
            ? img.naturalHeight || img.height
            : img.height;

    if (!imgW || !imgH) {
        return;
    }

    const scale = Math.max(0.2, Math.min(0.9, options.logoScale ?? 0.6));
    const targetMax = Math.min(width, height) * scale;
    const imgRatio = imgW / imgH;

    let drawW: number;
    let drawH: number;

    if (imgRatio >= 1) {
        drawW = targetMax;
        drawH = targetMax / imgRatio;
    } else {
        drawH = targetMax;
        drawW = targetMax * imgRatio;
    }

    const drawX = (width - drawW) / 2;
    const drawY = (height - drawH) / 2;

    const elevation = options.logoElevation ?? 2;

    ctx.save();

    if (elevation > 0) {
        const shadowBlur = elevation * 12;
        const shadowOffsetY = elevation * 6;
        const shadowColor = options.isDark
            ? 'rgba(0, 0, 0, 0.75)'
            : 'rgba(0, 0, 0, 0.3)';

        ctx.shadowColor = shadowColor;
        ctx.shadowBlur = shadowBlur;
        ctx.shadowOffsetX = 0;
        ctx.shadowOffsetY = shadowOffsetY;
    }

    ctx.drawImage(img, drawX, drawY, drawW, drawH);
    ctx.restore();
}
