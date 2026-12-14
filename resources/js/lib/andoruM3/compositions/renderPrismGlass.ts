import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import {
    fillBaseGradient,
    getArtisticPalette,
    getLuminousBlendMode,
    scalePx,
} from './utils';

/**
 * Prism Glass: Frosted architectural glass slats with spectral light dispersion
 * and crisp 1px luminous rim edges.
 */
export function renderPrismGlass(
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
        Math.PI * 0.3,
    );

    const maxDim = Math.max(width, height);
    ctx.save();
    ctx.globalCompositeOperation = getLuminousBlendMode(options.isDark);

    // Ambient spectral glow behind glass
    const orbs = [
        { x: width * 0.25, y: height * 0.35, c: artistic.vivid },
        { x: width * 0.72, y: height * 0.62, c: artistic.accent1 },
        { x: width * 0.52, y: height * 0.22, c: artistic.accent2 },
    ];

    for (const orb of orbs) {
        const g = ctx.createRadialGradient(
            orb.x,
            orb.y,
            0,
            orb.x,
            orb.y,
            maxDim * 0.55,
        );
        g.addColorStop(0, `${orb.c}bb`);
        g.addColorStop(1, `${orb.c}00`);
        ctx.globalAlpha = options.isDark ? 0.55 : 0.42;
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, width, height);
    }

    // Angled frosted glass panels
    ctx.globalCompositeOperation = 'source-over';
    const slatCount = 5;
    const tilt = (prng() - 0.5) * 0.32;
    const rimW = scalePx(width, height, 1.6);

    ctx.translate(width * 0.5, height * 0.5);
    ctx.rotate(tilt);

    const totalW = width * 1.4;
    const slatW = totalW / slatCount;

    for (let i = 0; i < slatCount; i++) {
        const sx = -totalW * 0.5 + i * slatW;
        const sh = height * 1.6;
        const sy = -sh * 0.5;

        const glassGrad = ctx.createLinearGradient(sx, sy, sx + slatW, sy);
        glassGrad.addColorStop(
            0,
            options.isDark
                ? 'rgba(255, 255, 255, 0.08)'
                : 'rgba(255, 255, 255, 0.42)',
        );
        glassGrad.addColorStop(
            0.65,
            options.isDark
                ? 'rgba(255, 255, 255, 0.015)'
                : 'rgba(255, 255, 255, 0.12)',
        );
        glassGrad.addColorStop(1, 'rgba(255, 255, 255, 0)');

        ctx.globalAlpha = 1;
        ctx.fillStyle = glassGrad;
        ctx.fillRect(sx, sy, slatW, sh);

        // Luminous edge highlight
        ctx.strokeStyle = artistic.highlight;
        ctx.lineWidth = rimW;
        ctx.globalAlpha = options.isDark ? 0.2 : 0.32;
        ctx.beginPath();
        ctx.moveTo(sx, sy);
        ctx.lineTo(sx, sy + sh);
        ctx.stroke();
    }

    ctx.restore();
}
