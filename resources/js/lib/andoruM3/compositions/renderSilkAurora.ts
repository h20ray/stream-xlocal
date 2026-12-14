import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import {
    fillBaseGradient,
    getArtisticPalette,
    getLuminousBlendMode,
} from './utils';

/**
 * Silk Aurora: Rotated elliptical light curtains with calibrated blend modes
 * and clean center breathing room for logos.
 */
export function renderSilkAurora(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const artistic = getArtisticPalette(options);
    const baseAngle = prng() * Math.PI * 2;
    fillBaseGradient(
        ctx,
        width,
        height,
        artistic.baseStart,
        artistic.baseEnd,
        baseAngle,
    );

    const curtains = [
        { color: artistic.vivid, sx: 2.2, sy: 0.65, edgeBias: 0.22 },
        { color: artistic.accent1, sx: 2.5, sy: 0.55, edgeBias: 0.78 },
        { color: artistic.accent2, sx: 1.9, sy: 0.72, edgeBias: 0.3 },
        { color: artistic.highlight, sx: 2.3, sy: 0.48, edgeBias: 0.7 },
        { color: artistic.mid, sx: 1.7, sy: 0.8, edgeBias: 0.5 },
    ];

    const maxDim = Math.max(width, height);
    ctx.save();
    ctx.globalCompositeOperation = getLuminousBlendMode(options.isDark);

    for (let i = 0; i < curtains.length; i++) {
        const c = curtains[i];
        const cx = width * (0.15 + 0.7 * prng());
        const cy = height * (c.edgeBias + (prng() - 0.5) * 0.25);
        const radius = maxDim * (0.34 + 0.18 * prng());
        const angle = (prng() - 0.5) * Math.PI * 0.8;

        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(angle);
        ctx.scale(c.sx, c.sy);

        const grad = ctx.createRadialGradient(
            0,
            0,
            radius * 0.04,
            0,
            0,
            radius,
        );
        grad.addColorStop(0, `${c.color}cc`);
        grad.addColorStop(0.45, `${c.color}66`);
        grad.addColorStop(0.8, `${c.color}18`);
        grad.addColorStop(1, `${c.color}00`);

        ctx.globalAlpha = options.isDark ? 0.62 : 0.48;
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(0, 0, radius, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
    }

    ctx.restore();
}
