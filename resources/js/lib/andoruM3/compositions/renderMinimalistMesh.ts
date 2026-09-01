import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 5. Minimalist Mesh (Multi-stop angular studio gradients)
 */
export function renderMinimalistMesh(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    const angle = prng() * Math.PI * 2;
    const x0 = width * 0.5 + Math.cos(angle) * width * 0.6;
    const y0 = height * 0.5 + Math.sin(angle) * height * 0.6;
    const x1 = width * 0.5 - Math.cos(angle) * width * 0.6;
    const y1 = height * 0.5 - Math.sin(angle) * height * 0.6;

    const grad = ctx.createLinearGradient(x0, y0, x1, y1);
    grad.addColorStop(0, roles.surface.hex);
    grad.addColorStop(0.35, roles.primaryContainer.hex);
    grad.addColorStop(0.7, roles.secondaryContainer.hex);
    grad.addColorStop(1, roles.tertiaryContainer.hex);

    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, width, height);

    const radial = ctx.createRadialGradient(
        width * 0.5,
        height * 0.4,
        0,
        width * 0.5,
        height * 0.4,
        Math.max(width, height) * 0.6,
    );
    radial.addColorStop(0, `${roles.primary.hex}44`);
    radial.addColorStop(1, `${roles.surfaceDim.hex}00`);

    ctx.save();
    ctx.globalAlpha = 0.6;
    ctx.fillStyle = radial;
    ctx.fillRect(0, 0, width, height);
    ctx.restore();
}
