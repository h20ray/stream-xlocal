import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 10. Radial Sunburst (Curved kaleidoscope sunburst beams)
 */
export function renderRadialSunburst(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surfaceContainerLow.hex;
    ctx.fillRect(0, 0, width, height);

    const cx = width * (0.5 + 0.2 * (prng() - 0.5));
    const cy = height * (0.5 + 0.2 * (prng() - 0.5));
    const rays = 16;
    const rayColors = [
        roles.primary.hex,
        roles.primaryContainer.hex,
        roles.secondary.hex,
        roles.secondaryContainer.hex,
        roles.tertiary.hex,
    ];
    const maxR = Math.max(width, height) * 1.2;

    ctx.save();

    for (let i = 0; i < rays; i++) {
        const startAngle = (i / rays) * Math.PI * 2;
        const endAngle = ((i + 1) / rays) * Math.PI * 2;
        const color = rayColors[i % rayColors.length];

        ctx.fillStyle = color;
        ctx.globalAlpha = 0.55;
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, maxR, startAngle, endAngle);
        ctx.closePath();
        ctx.fill();
    }

    // Soft center glow
    const centerGlow = ctx.createRadialGradient(cx, cy, 0, cx, cy, maxR * 0.5);
    centerGlow.addColorStop(0, `${roles.surface.hex}ff`);
    centerGlow.addColorStop(1, `${roles.surface.hex}00`);
    ctx.globalAlpha = 0.8;
    ctx.fillStyle = centerGlow;
    ctx.beginPath();
    ctx.arc(cx, cy, maxR * 0.5, 0, Math.PI * 2);
    ctx.fill();

    ctx.restore();
}
