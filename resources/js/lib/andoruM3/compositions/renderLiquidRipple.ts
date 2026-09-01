import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 13. Liquid Ripple (Concentric undulating shockwaves & liquid crests)
 */
export function renderLiquidRipple(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surfaceContainerLowest.hex;
    ctx.fillRect(0, 0, width, height);

    const centers = [
        {
            x: width * (0.35 + (prng() - 0.5) * 0.15),
            y: height * (0.4 + (prng() - 0.5) * 0.15),
            c1: roles.primary.hex,
            c2: roles.secondaryContainer.hex,
        },
        {
            x: width * (0.7 + (prng() - 0.5) * 0.15),
            y: height * (0.65 + (prng() - 0.5) * 0.15),
            c1: roles.tertiary.hex,
            c2: roles.primaryContainer.hex,
        },
    ];

    ctx.save();

    for (const center of centers) {
        const rippleCount = 8;
        const maxR = Math.max(width, height) * 0.6;

        for (let i = 1; i <= rippleCount; i++) {
            const rad = (i / rippleCount) * maxR;
            const grad = ctx.createRadialGradient(
                center.x,
                center.y,
                rad * 0.8,
                center.x,
                center.y,
                rad,
            );
            grad.addColorStop(0, `${center.c1}00`);
            grad.addColorStop(0.5, `${center.c1}77`);
            grad.addColorStop(1, `${center.c2}00`);

            ctx.globalAlpha = 0.7;
            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.arc(center.x, center.y, rad, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    ctx.restore();
}
