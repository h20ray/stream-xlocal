import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 14. Glassmorphic Orbs (3D glass spheres with specular highlights)
 */
export function renderGlassOrbs(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);

    // Deep ambient background
    const bgGrad = ctx.createLinearGradient(0, 0, width, height);
    bgGrad.addColorStop(0, roles.surfaceDim.hex);
    bgGrad.addColorStop(1, roles.surfaceContainerLowest.hex);
    ctx.fillStyle = bgGrad;
    ctx.fillRect(0, 0, width, height);

    const orbs = [
        {
            x: width * 0.3,
            y: height * 0.4,
            r: Math.min(width, height) * 0.28,
            color: roles.primary.hex,
        },
        {
            x: width * 0.72,
            y: height * 0.55,
            r: Math.min(width, height) * 0.32,
            color: roles.tertiary.hex,
        },
        {
            x: width * 0.5,
            y: height * 0.75,
            r: Math.min(width, height) * 0.22,
            color: roles.secondary.hex,
        },
    ];

    ctx.save();

    for (const orb of orbs) {
        const cx = orb.x + (prng() - 0.5) * 50;
        const cy = orb.y + (prng() - 0.5) * 50;

        // Base sphere gradient
        const sphereGrad = ctx.createRadialGradient(
            cx - orb.r * 0.3,
            cy - orb.r * 0.3,
            orb.r * 0.1,
            cx,
            cy,
            orb.r,
        );
        sphereGrad.addColorStop(0, `${orb.color}ee`);
        sphereGrad.addColorStop(0.6, `${orb.color}99`);
        sphereGrad.addColorStop(1, `${orb.color}33`);

        ctx.globalAlpha = 0.85;
        ctx.fillStyle = sphereGrad;
        ctx.beginPath();
        ctx.arc(cx, cy, orb.r, 0, Math.PI * 2);
        ctx.fill();

        // Specular highlight
        const specGrad = ctx.createRadialGradient(
            cx - orb.r * 0.35,
            cy - orb.r * 0.35,
            0,
            cx - orb.r * 0.35,
            cy - orb.r * 0.35,
            orb.r * 0.4,
        );
        specGrad.addColorStop(0, 'rgba(255, 255, 255, 0.9)');
        specGrad.addColorStop(1, 'rgba(255, 255, 255, 0)');
        ctx.fillStyle = specGrad;
        ctx.beginPath();
        ctx.arc(
            cx - orb.r * 0.35,
            cy - orb.r * 0.35,
            orb.r * 0.4,
            0,
            Math.PI * 2,
        );
        ctx.fill();
    }

    ctx.restore();
}
