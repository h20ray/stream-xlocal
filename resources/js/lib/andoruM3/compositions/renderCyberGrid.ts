import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 11. Cyber Horizon (Perspective grid, neon gradient horizon, light pillars)
 */
export function renderCyberGrid(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.background.hex;
    ctx.fillRect(0, 0, width, height);

    const horizonY = height * (0.52 + (prng() - 0.5) * 0.08);

    // Sky gradient
    const skyGrad = ctx.createLinearGradient(0, 0, 0, horizonY);
    skyGrad.addColorStop(0, roles.background.hex);
    skyGrad.addColorStop(0.6, roles.surfaceContainerHigh.hex);
    skyGrad.addColorStop(1, roles.primary.hex);
    ctx.fillStyle = skyGrad;
    ctx.fillRect(0, 0, width, horizonY);

    // Horizon glowing sun
    const sunR = Math.min(width, height) * 0.25;
    const sunGrad = ctx.createRadialGradient(
        width * 0.5,
        horizonY,
        0,
        width * 0.5,
        horizonY,
        sunR,
    );
    sunGrad.addColorStop(0, roles.secondary.hex);
    sunGrad.addColorStop(0.7, `${roles.primary.hex}aa`);
    sunGrad.addColorStop(1, `${roles.primary.hex}00`);
    ctx.fillStyle = sunGrad;
    ctx.beginPath();
    ctx.arc(width * 0.5, horizonY, sunR, 0, Math.PI * 2);
    ctx.fill();

    // Perspective Grid Lines
    ctx.save();
    ctx.strokeStyle = roles.primary.hex;
    ctx.lineWidth = 1.5;
    ctx.globalAlpha = 0.5;

    const gridLines = 16;
    const vanishingX = width * 0.5;

    for (let i = -gridLines / 2; i <= gridLines / 2; i++) {
        const bottomX = width * 0.5 + (i * width * 1.5) / gridLines;
        ctx.beginPath();
        ctx.moveTo(vanishingX, horizonY);
        ctx.lineTo(bottomX, height);
        ctx.stroke();
    }

    // Horizontal receding lines
    const hSteps = 10;

    for (let j = 1; j <= hSteps; j++) {
        const progress = Math.pow(j / hSteps, 2);
        const y = horizonY + progress * (height - horizonY);
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(width, y);
        ctx.stroke();
    }

    ctx.restore();
}
