import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import {
    fillBaseGradient,
    getArtisticPalette,
    getLuminousBlendMode,
    scalePx,
} from './utils';

/**
 * Fluid Ribbons: Layered organic silk ribbons with specular ridge highlights.
 */
export function renderFluidRibbons(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const artistic = getArtisticPalette(options);
    fillBaseGradient(
        ctx,
        width,
        height,
        artistic.baseStart,
        artistic.baseEnd,
        Math.PI * 0.15,
    );

    const ribbonColors = [
        [artistic.deep, artistic.mid],
        [artistic.accent1, artistic.vivid],
        [artistic.vivid, artistic.accent2],
        [artistic.accent2, artistic.highlight],
        [artistic.mid, artistic.accent1],
    ];

    const ribbonCount = 5;
    const strokeW = scalePx(width, height, 2);

    ctx.save();

    for (let i = 0; i < ribbonCount; i++) {
        const [c1, c2] = ribbonColors[i % ribbonColors.length];
        const yBase = height * (0.18 + i * 0.16 + (prng() - 0.5) * 0.08);
        const yEnd = height * (0.22 + i * 0.15 + (prng() - 0.5) * 0.14);
        const amp1 = height * (0.14 + prng() * 0.16) * (i % 2 === 0 ? 1 : -1);
        const amp2 = height * (0.14 + prng() * 0.16) * (i % 2 === 0 ? -1 : 1);
        const thickness = height * (0.18 + prng() * 0.14);

        const cp1x = width * (0.28 + prng() * 0.12);
        const cp1y = yBase + amp1;
        const cp2x = width * (0.62 + prng() * 0.12);
        const cp2y = yEnd + amp2;

        const grad = ctx.createLinearGradient(0, yBase, width, yEnd);
        grad.addColorStop(0, `${c1}cc`);
        grad.addColorStop(0.5, `${c2}dd`);
        grad.addColorStop(1, `${c1}99`);

        ctx.save();
        ctx.globalCompositeOperation =
            i > 1 ? getLuminousBlendMode(options.isDark) : 'source-over';
        ctx.globalAlpha = options.isDark ? 0.55 : 0.45;
        ctx.fillStyle = grad;

        ctx.beginPath();
        ctx.moveTo(-width * 0.05, yBase);
        ctx.bezierCurveTo(cp1x, cp1y, cp2x, cp2y, width * 1.05, yEnd);
        ctx.lineTo(width * 1.05, yEnd + thickness);
        ctx.bezierCurveTo(
            cp2x,
            cp2y + thickness * 1.15,
            cp1x,
            cp1y + thickness * 0.85,
            -width * 0.05,
            yBase + thickness,
        );
        ctx.closePath();
        ctx.fill();

        // Specular ridge highlight
        ctx.globalCompositeOperation = 'source-over';
        ctx.globalAlpha = options.isDark ? 0.28 : 0.35;
        ctx.strokeStyle = artistic.highlight;
        ctx.lineWidth = strokeW;
        ctx.beginPath();
        ctx.moveTo(-width * 0.05, yBase);
        ctx.bezierCurveTo(cp1x, cp1y, cp2x, cp2y, width * 1.05, yEnd);
        ctx.stroke();
        ctx.restore();
    }

    ctx.restore();
}
