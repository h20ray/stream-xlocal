import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 12. Abstract Collage (Color-blocked geometric shapes & arches)
 */
export function renderAbstractCollage(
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
        roles.primary.hex,
        roles.secondary.hex,
        roles.tertiary.hex,
        roles.primaryContainer.hex,
        roles.secondaryContainer.hex,
        roles.surfaceContainerHigh.hex,
    ];

    ctx.save();

    // Large Archway
    const archW = width * (0.35 + 0.15 * prng());
    const archH = height * 0.8;
    const archX = width * (0.1 + 0.2 * prng());
    ctx.fillStyle = colors[0];
    ctx.globalAlpha = 0.75;
    ctx.beginPath();
    ctx.roundRect(archX, height - archH, archW, archH, [
        archW * 0.5,
        archW * 0.5,
        0,
        0,
    ]);
    ctx.fill();

    // Big Semicircle Disk
    ctx.fillStyle = colors[1];
    ctx.globalAlpha = 0.7;
    ctx.beginPath();
    ctx.arc(
        width * 0.75,
        height * 0.4,
        Math.min(width, height) * 0.3,
        0,
        Math.PI * 2,
    );
    ctx.fill();

    // Diagonal Block
    ctx.fillStyle = colors[2];
    ctx.globalAlpha = 0.65;
    ctx.beginPath();
    ctx.moveTo(width * 0.4, 0);
    ctx.lineTo(width * 0.85, 0);
    ctx.lineTo(width * 0.6, height * 0.7);
    ctx.lineTo(width * 0.2, height * 0.7);
    ctx.closePath();
    ctx.fill();

    ctx.restore();
}
