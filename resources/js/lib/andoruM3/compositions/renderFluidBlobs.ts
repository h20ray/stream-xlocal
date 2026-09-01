import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 1. Fluid Blobs (Organic, soft Material 3 Expressive radial mesh blobs)
 */
export function renderFluidBlobs(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surface.hex;
    ctx.fillRect(0, 0, width, height);

    const colors = [
        roles.primaryContainer.hex,
        roles.secondaryContainer.hex,
        roles.tertiaryContainer.hex,
        roles.primary.hex,
        roles.secondary.hex,
        roles.tertiary.hex,
    ];

    const blobCount = 6 + Math.floor(prng() * 3);
    const maxRadius = Math.max(width, height) * 0.55;
    const minRadius = Math.max(width, height) * 0.28;

    ctx.save();

    for (let i = 0; i < blobCount; i++) {
        const color = colors[i % colors.length];
        const cx = (0.1 + 0.8 * prng()) * width;
        const cy = (0.1 + 0.8 * prng()) * height;
        const radius = minRadius + prng() * (maxRadius - minRadius);

        const gradient = ctx.createRadialGradient(
            cx,
            cy,
            radius * 0.05,
            cx,
            cy,
            radius,
        );
        gradient.addColorStop(0, color);
        gradient.addColorStop(0.5, `${color}bb`);
        gradient.addColorStop(1, `${color}00`);

        ctx.globalAlpha = options.isDark ? 0.75 : 0.65;
        ctx.fillStyle = gradient;
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.fill();
    }

    ctx.restore();
}
