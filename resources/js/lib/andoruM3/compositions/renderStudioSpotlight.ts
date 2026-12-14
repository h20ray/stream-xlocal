import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import {
    fillBaseGradient,
    getArtisticPalette,
    getLuminousBlendMode,
    scalePx,
} from './utils';

/**
 * Studio Spotlight: High-clarity editorial backdrop with directional key light,
 * opposite rim light, and subtle architectural arcs (WCAG AAA-friendly).
 */
export function renderStudioSpotlight(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const artistic = getArtisticPalette(options);
    const leftKey = prng() > 0.5;

    fillBaseGradient(
        ctx,
        width,
        height,
        artistic.baseStart,
        artistic.baseEnd,
        leftKey ? Math.PI * 0.2 : Math.PI * 0.8,
    );

    const maxDim = Math.max(width, height);
    const keyX = leftKey ? width * 0.18 : width * 0.82;
    const keyY = height * (0.15 + prng() * 0.2);
    const rimX = leftKey ? width * 0.88 : width * 0.12;
    const rimY = height * (0.78 + prng() * 0.15);

    ctx.save();
    ctx.globalCompositeOperation = getLuminousBlendMode(options.isDark);

    // Key light
    const keyGrad = ctx.createRadialGradient(
        keyX,
        keyY,
        0,
        keyX,
        keyY,
        maxDim * 0.72,
    );
    keyGrad.addColorStop(0, `${artistic.vivid}aa`);
    keyGrad.addColorStop(0.45, `${artistic.mid}44`);
    keyGrad.addColorStop(1, `${artistic.baseStart}00`);
    ctx.globalAlpha = options.isDark ? 0.58 : 0.42;
    ctx.fillStyle = keyGrad;
    ctx.fillRect(0, 0, width, height);

    // Counter rim light
    const rimGrad = ctx.createRadialGradient(
        rimX,
        rimY,
        0,
        rimX,
        rimY,
        maxDim * 0.55,
    );
    rimGrad.addColorStop(0, `${artistic.accent1}99`);
    rimGrad.addColorStop(0.55, `${artistic.accent2}33`);
    rimGrad.addColorStop(1, `${artistic.baseEnd}00`);
    ctx.globalAlpha = options.isDark ? 0.52 : 0.36;
    ctx.fillStyle = rimGrad;
    ctx.fillRect(0, 0, width, height);

    // Subtle architectural arcs
    ctx.globalCompositeOperation = 'source-over';
    ctx.strokeStyle = artistic.line;
    ctx.lineWidth = scalePx(width, height, 1.8);
    ctx.globalAlpha = options.isDark ? 0.16 : 0.22;

    for (let i = 0; i < 2; i++) {
        ctx.beginPath();
        ctx.arc(keyX, keyY, maxDim * (0.36 + i * 0.18), 0, Math.PI * 2);
        ctx.stroke();
    }

    ctx.restore();
}
