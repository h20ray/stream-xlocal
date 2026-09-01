import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 2. Aura Glow (Atmospheric multi-focal radial glow)
 */
export function renderAuraGlow(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.background.hex;
    ctx.fillRect(0, 0, width, height);

    const focalPoints = [
        {
            x: width * (0.25 + 0.15 * (prng() - 0.5)),
            y: height * (0.25 + 0.15 * (prng() - 0.5)),
            color: roles.primary.hex,
            r: Math.max(width, height) * 0.65,
        },
        {
            x: width * (0.75 + 0.15 * (prng() - 0.5)),
            y: height * (0.75 + 0.15 * (prng() - 0.5)),
            color: roles.tertiary.hex,
            r: Math.max(width, height) * 0.7,
        },
        {
            x: width * (0.5 + 0.2 * (prng() - 0.5)),
            y: height * (0.5 + 0.2 * (prng() - 0.5)),
            color: roles.secondary.hex,
            r: Math.max(width, height) * 0.5,
        },
        {
            x: width * (0.8 + 0.15 * (prng() - 0.5)),
            y: height * (0.2 + 0.15 * (prng() - 0.5)),
            color: roles.primaryContainer.hex,
            r: Math.max(width, height) * 0.45,
        },
    ];

    ctx.save();

    for (const pt of focalPoints) {
        const grad = ctx.createRadialGradient(pt.x, pt.y, 0, pt.x, pt.y, pt.r);
        grad.addColorStop(0, pt.color);
        grad.addColorStop(0.4, `${pt.color}88`);
        grad.addColorStop(0.8, `${pt.color}22`);
        grad.addColorStop(1, `${pt.color}00`);

        ctx.globalAlpha = options.isDark ? 0.7 : 0.55;
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, pt.r, 0, Math.PI * 2);
        ctx.fill();
    }

    ctx.restore();
}
