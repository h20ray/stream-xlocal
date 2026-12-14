import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import {
    fillBaseGradient,
    getArtisticPalette,
    getLuminousBlendMode,
} from './utils';

/**
 * Minimalist Mesh: Calibrated 4-corner multi-hue studio gradient with clean center.
 */
export function renderMinimalistMesh(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const artistic = getArtisticPalette(options);
    const angle = prng() * Math.PI * 2;
    fillBaseGradient(
        ctx,
        width,
        height,
        artistic.baseStart,
        artistic.baseEnd,
        angle,
    );

    const maxDim = Math.max(width, height);
    const corners = [
        {
            x: width * (0.05 + prng() * 0.15),
            y: height * (0.05 + prng() * 0.15),
            color: artistic.vivid,
        },
        {
            x: width * (0.8 + prng() * 0.15),
            y: height * (0.08 + prng() * 0.15),
            color: artistic.accent1,
        },
        {
            x: width * (0.1 + prng() * 0.15),
            y: height * (0.78 + prng() * 0.15),
            color: artistic.accent2,
        },
        {
            x: width * (0.78 + prng() * 0.15),
            y: height * (0.78 + prng() * 0.15),
            color: artistic.mid,
        },
    ];

    ctx.save();
    ctx.globalCompositeOperation = getLuminousBlendMode(options.isDark);

    for (const corner of corners) {
        const r = maxDim * (0.55 + prng() * 0.15);
        const grad = ctx.createRadialGradient(
            corner.x,
            corner.y,
            0,
            corner.x,
            corner.y,
            r,
        );
        grad.addColorStop(0, `${corner.color}aa`);
        grad.addColorStop(0.55, `${corner.color}33`);
        grad.addColorStop(1, `${corner.color}00`);

        ctx.globalAlpha = options.isDark ? 0.56 : 0.42;
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, width, height);
    }

    ctx.restore();
}
