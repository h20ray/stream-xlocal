import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 8. Prismatic Caustics (Spectral light rays, chromatic aberration streaks)
 */
export function renderPrismaticCaustics(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surfaceContainerLowest.hex;
    ctx.fillRect(0, 0, width, height);

    const beamCount = 8;
    const beamColors = [
        roles.primary.hex,
        roles.secondary.hex,
        roles.tertiary.hex,
        roles.primaryContainer.hex,
        roles.secondaryContainer.hex,
    ];

    ctx.save();

    for (let i = 0; i < beamCount; i++) {
        const x1 = (prng() - 0.2) * width;
        const y1 = 0;
        const x2 = x1 + (prng() - 0.5) * width * 1.2;
        const y2 = height;
        const beamWidth = width * (0.15 + 0.25 * prng());

        const grad = ctx.createLinearGradient(x1, y1, x2, y2);
        const col = beamColors[i % beamColors.length];
        grad.addColorStop(0, `${col}00`);
        grad.addColorStop(0.5, `${col}88`);
        grad.addColorStop(1, `${col}00`);

        ctx.globalAlpha = 0.45;
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.moveTo(x1 - beamWidth / 2, y1);
        ctx.lineTo(x1 + beamWidth / 2, y1);
        ctx.lineTo(x2 + beamWidth * 1.5, y2);
        ctx.lineTo(x2 - beamWidth * 1.5, y2);
        ctx.closePath();
        ctx.fill();
    }

    ctx.restore();
}
