import type { AndoruM3WallpaperOptions } from './andoruM3WallpaperEngine';

export interface LogoRect {
    drawX: number;
    drawY: number;
    drawW: number;
    drawH: number;
}

export interface LogoBackdropConfig {
    active: boolean;
    scrimColor: 'dark' | 'light';
    alpha: number;
}

export function computeLogoRect(
    width: number,
    height: number,
    img: HTMLImageElement | HTMLCanvasElement,
    logoScale = 0.6,
): LogoRect | null {
    let imgW =
        img instanceof HTMLImageElement
            ? img.naturalWidth || img.width
            : img.width;
    let imgH =
        img instanceof HTMLImageElement
            ? img.naturalHeight || img.height
            : img.height;

    if (
        (!imgW || !imgH) &&
        img instanceof HTMLImageElement &&
        img.complete &&
        (img.naturalWidth > 0 ||
            img.naturalHeight > 0 ||
            img.width > 0 ||
            img.height > 0)
    ) {
        if (!imgW) {
            imgW = 512;
        }

        if (!imgH) {
            imgH = 512;
        }
    }

    if (!imgW || !imgH) {
        return null;
    }

    const scale = Math.max(0.2, Math.min(0.9, logoScale));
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

    return {
        drawX: (width - drawW) * 0.5,
        drawY: (height - drawH) * 0.5,
        drawW,
        drawH,
    };
}

/**
 * Composite the Logo on Top Layer with optional WCAG safe-zone backdrop and proportional shadow.
 */
export function renderLogoOverlay(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    backdrop?: LogoBackdropConfig,
): void {
    if (!options.includeLogo || !options.logoImage) {
        return;
    }

    const rect = computeLogoRect(
        width,
        height,
        options.logoImage,
        options.logoScale ?? 0.6,
    );

    if (!rect) {
        return;
    }

    const { drawX, drawY, drawW, drawH } = rect;
    const cx = drawX + drawW * 0.5;
    const cy = drawY + drawH * 0.5;

    ctx.save();

    if (backdrop?.active && backdrop.alpha > 0) {
        const radius = Math.max(drawW, drawH) * 0.92;
        const rgb =
            backdrop.scrimColor === 'dark' ? '6, 8, 16' : '250, 251, 255';
        const scrimGrad = ctx.createRadialGradient(
            cx,
            cy,
            radius * 0.12,
            cx,
            cy,
            radius,
        );
        scrimGrad.addColorStop(0, `rgba(${rgb}, ${backdrop.alpha})`);
        scrimGrad.addColorStop(
            0.55,
            `rgba(${rgb}, ${(backdrop.alpha * 0.68).toFixed(2)})`,
        );
        scrimGrad.addColorStop(1, `rgba(${rgb}, 0)`);

        ctx.fillStyle = scrimGrad;
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.fill();
    }

    const elevation = options.logoElevation ?? 2;

    if (elevation > 0) {
        const resScale = Math.max(0.25, Math.min(width, height) / 1080);
        ctx.shadowColor = options.isDark
            ? 'rgba(0, 0, 0, 0.75)'
            : 'rgba(0, 0, 0, 0.28)';
        ctx.shadowBlur = elevation * 12 * resScale;
        ctx.shadowOffsetX = 0;
        ctx.shadowOffsetY = elevation * 6 * resScale;
    }

    try {
        ctx.drawImage(options.logoImage, drawX, drawY, drawW, drawH);
    } catch {
        // Suppress drawing error if image element is broken or invalid
    }

    ctx.restore();
}
