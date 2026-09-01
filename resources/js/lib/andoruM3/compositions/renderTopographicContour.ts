import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 9. Topographic Contours (Isoline curves, altitude elevation lines)
 */
export function renderTopographicContour(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surface.hex;
    ctx.fillRect(0, 0, width, height);

    const lineColors = [
        roles.primary.hex,
        roles.secondary.hex,
        roles.tertiary.hex,
        roles.primaryContainer.hex,
    ];

    const rings = 14;
    const centerX = width * (0.4 + 0.2 * (prng() - 0.5));
    const centerY = height * (0.5 + 0.2 * (prng() - 0.5));
    const maxRadius = Math.max(width, height) * 0.85;

    ctx.save();
    ctx.lineWidth = 3;

    for (let r = 1; r <= rings; r++) {
        const radius = (r / rings) * maxRadius;
        const col = lineColors[r % lineColors.length];
        ctx.strokeStyle = col;
        ctx.globalAlpha = 0.4 + 0.4 * (1 - r / rings);

        ctx.beginPath();
        const steps = 36;

        for (let a = 0; a <= steps; a++) {
            const theta = (a / steps) * Math.PI * 2;
            const distortion = 1 + 0.15 * Math.sin(theta * 3 + r * 0.8);
            const px = centerX + Math.cos(theta) * radius * distortion;
            const py = centerY + Math.sin(theta) * radius * distortion;

            if (a === 0) {
                ctx.moveTo(px, py);
            } else {
                ctx.lineTo(px, py);
            }
        }

        ctx.closePath();
        ctx.stroke();
    }

    ctx.restore();
}
