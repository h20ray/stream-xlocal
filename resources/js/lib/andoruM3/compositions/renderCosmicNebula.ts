import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 7. Cosmic Nebula (Interstellar dust, galactic clouds, starlight accents)
 */
export function renderCosmicNebula(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.background.hex;
    ctx.fillRect(0, 0, width, height);

    const clouds = [
        { c: roles.primary.hex, x: 0.3, y: 0.4, r: 0.75 },
        { c: roles.tertiary.hex, x: 0.7, y: 0.6, r: 0.8 },
        { c: roles.secondary.hex, x: 0.5, y: 0.8, r: 0.6 },
        { c: roles.primaryContainer.hex, x: 0.8, y: 0.2, r: 0.5 },
    ];

    ctx.save();

    for (const cl of clouds) {
        const cx = width * (cl.x + (prng() - 0.5) * 0.2);
        const cy = height * (cl.y + (prng() - 0.5) * 0.2);
        const rad = Math.max(width, height) * cl.r;

        const grad = ctx.createRadialGradient(cx, cy, rad * 0.05, cx, cy, rad);
        grad.addColorStop(0, cl.c);
        grad.addColorStop(0.3, `${cl.c}99`);
        grad.addColorStop(0.7, `${cl.c}33`);
        grad.addColorStop(1, `${cl.c}00`);

        ctx.globalAlpha = options.isDark ? 0.8 : 0.6;
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(cx, cy, rad, 0, Math.PI * 2);
        ctx.fill();
    }

    // Star specks
    const starCount = 35;
    ctx.fillStyle = options.isDark ? '#ffffff' : roles.primary.hex;

    for (let i = 0; i < starCount; i++) {
        const sx = prng() * width;
        const sy = prng() * height;
        const sSize = 1 + prng() * 2.5;
        ctx.globalAlpha = 0.4 + 0.6 * prng();
        ctx.beginPath();
        ctx.arc(sx, sy, sSize, 0, Math.PI * 2);
        ctx.fill();
    }

    ctx.restore();
}
