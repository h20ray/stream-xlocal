import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 3. Expressive Waves (Kinetic sinuous bezier curves & tonal ribbons)
 */
export function renderExpressiveWaves(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surfaceDim.hex;
    ctx.fillRect(0, 0, width, height);

    const waveCount = 4;
    const waveLayers = [
        {
            c1: roles.secondaryContainer.hex,
            c2: roles.primaryContainer.hex,
            yBase: 0.25,
            amplitude: height * 0.16,
            alpha: 0.8,
        },
        {
            c1: roles.primary.hex,
            c2: roles.tertiary.hex,
            yBase: 0.45,
            amplitude: height * 0.2,
            alpha: 0.7,
        },
        {
            c1: roles.tertiaryContainer.hex,
            c2: roles.primary.hex,
            yBase: 0.65,
            amplitude: height * 0.18,
            alpha: 0.75,
        },
        {
            c1: roles.secondary.hex,
            c2: roles.primaryContainer.hex,
            yBase: 0.85,
            amplitude: height * 0.15,
            alpha: 0.85,
        },
    ];

    ctx.save();

    for (let i = 0; i < waveCount; i++) {
        const wave = waveLayers[i % waveLayers.length];
        const yStart = height * (wave.yBase + (prng() - 0.5) * 0.1);
        const yEnd = height * (wave.yBase + (prng() - 0.5) * 0.1);
        const cp1x = width * 0.33;
        const cp1y = yStart - wave.amplitude * (0.8 + 0.5 * prng());
        const cp2x = width * 0.66;
        const cp2y = yEnd + wave.amplitude * (0.8 + 0.5 * prng());

        const grad = ctx.createLinearGradient(0, yStart, width, yEnd);
        grad.addColorStop(0, wave.c1);
        grad.addColorStop(1, wave.c2);

        ctx.globalAlpha = wave.alpha;
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.moveTo(0, yStart);
        ctx.bezierCurveTo(cp1x, cp1y, cp2x, cp2y, width, yEnd);
        ctx.lineTo(width, height);
        ctx.lineTo(0, height);
        ctx.closePath();
        ctx.fill();
    }

    ctx.restore();
}
