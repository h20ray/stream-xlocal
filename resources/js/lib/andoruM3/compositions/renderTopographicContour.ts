import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import {
    createValueNoise2D,
    fillBaseGradient,
    getArtisticPalette,
    scalePx,
} from './utils';

/**
 * Topographic Contour: Smooth 2D value-noise elevation curves with quadratic smoothing.
 */
export function renderTopographicContour(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const artistic = getArtisticPalette(options);
    fillBaseGradient(ctx, width, height, artistic.baseStart, artistic.baseEnd);

    const noise = createValueNoise2D(prng);
    const peakX = width * (0.25 + prng() * 0.5);
    const peakY = height * (0.25 + prng() * 0.5);
    const maxR = Math.hypot(width, height) * 0.65;

    // Subtle ambient peak glow
    const glow = ctx.createRadialGradient(peakX, peakY, 0, peakX, peakY, maxR);
    glow.addColorStop(0, `${artistic.vivid}33`);
    glow.addColorStop(0.6, `${artistic.accent1}18`);
    glow.addColorStop(1, `${artistic.baseStart}00`);
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, width, height);

    const rings = 18;
    const steps = 96;
    const majorW = scalePx(width, height, 2.4);
    const minorW = scalePx(width, height, 1.2);
    const strokeColors = [
        artistic.line,
        artistic.vivid,
        artistic.accent2,
        artistic.highlight,
    ];

    ctx.save();

    for (let r = 1; r <= rings; r++) {
        const baseRadius = (r / rings) * maxR;
        const pts: { x: number; y: number }[] = [];

        for (let s = 0; s < steps; s++) {
            const theta = (s / steps) * Math.PI * 2;
            const nx = Math.cos(theta) * 1.4 + r * 0.14;
            const ny = Math.sin(theta) * 1.4 + r * 0.14;
            const nVal = noise(nx + 4, ny + 4);
            const distortion = 0.78 + nVal * 0.48;
            pts.push({
                x: peakX + Math.cos(theta) * baseRadius * distortion,
                y: peakY + Math.sin(theta) * baseRadius * distortion,
            });
        }

        const isMajor = r % 4 === 0;
        ctx.strokeStyle = strokeColors[r % strokeColors.length];
        ctx.lineWidth = isMajor ? majorW : minorW;
        ctx.globalAlpha = isMajor ? 0.52 : 0.22 + 0.18 * (1 - r / rings);

        ctx.beginPath();
        const firstMidX = (pts[pts.length - 1].x + pts[0].x) * 0.5;
        const firstMidY = (pts[pts.length - 1].y + pts[0].y) * 0.5;
        ctx.moveTo(firstMidX, firstMidY);

        for (let i = 0; i < pts.length; i++) {
            const curr = pts[i];
            const next = pts[(i + 1) % pts.length];
            const midX = (curr.x + next.x) * 0.5;
            const midY = (curr.y + next.y) * 0.5;
            ctx.quadraticCurveTo(curr.x, curr.y, midX, midY);
        }

        ctx.closePath();
        ctx.stroke();
    }

    ctx.restore();
}
