import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 6. Geometric Bauhaus (Dynamic shapes, pills, arches, intersecting disks)
 */
export function renderGeometricShapes(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surfaceContainerLowest.hex;
    ctx.fillRect(0, 0, width, height);

    const colors = [
        roles.primary.hex,
        roles.secondary.hex,
        roles.tertiary.hex,
        roles.primaryContainer.hex,
        roles.secondaryContainer.hex,
        roles.tertiaryContainer.hex,
    ];

    ctx.save();
    const count = 10 + Math.floor(prng() * 5);

    for (let i = 0; i < count; i++) {
        const color = colors[i % colors.length];
        const x = (0.05 + 0.9 * prng()) * width;
        const y = (0.05 + 0.9 * prng()) * height;
        const size = Math.min(width, height) * (0.15 + 0.3 * prng());
        const shapeType = Math.floor(prng() * 4);

        ctx.fillStyle = color;
        ctx.globalAlpha = 0.6 + 0.3 * prng();
        ctx.beginPath();

        if (shapeType === 0) {
            // Circle / Disk
            ctx.arc(x, y, size * 0.5, 0, Math.PI * 2);
            ctx.fill();
        } else if (shapeType === 1) {
            // Rounded Pill
            const pillW = size * 1.6;
            const pillH = size * 0.6;
            ctx.roundRect(
                x - pillW / 2,
                y - pillH / 2,
                pillW,
                pillH,
                pillH * 0.5,
            );
            ctx.fill();
        } else if (shapeType === 2) {
            // Quarter / Half Arc
            ctx.arc(x, y, size * 0.7, 0, Math.PI);
            ctx.fill();
        } else {
            // Rotated Diamond / Polygon
            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(prng() * Math.PI);
            ctx.roundRect(-size / 2, -size / 2, size, size, size * 0.2);
            ctx.fill();
            ctx.restore();
        }
    }

    ctx.restore();
}
