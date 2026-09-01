import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles } from './utils';

/**
 * 4. Bento Mosaic (Modern rounded architectural tiles)
 */
export function renderBentoMosaic(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    ctx.fillStyle = roles.surface.hex;
    ctx.fillRect(0, 0, width, height);

    const cols = 4;
    const rows = 3;
    const padding = Math.round(Math.min(width, height) * 0.03);
    const cellW = (width - padding * (cols + 1)) / cols;
    const cellH = (height - padding * (rows + 1)) / rows;
    const radius = Math.round(Math.min(cellW, cellH) * 0.25);

    const cellColors = [
        roles.surfaceContainerLow.hex,
        roles.surfaceContainer.hex,
        roles.surfaceContainerHigh.hex,
        roles.primaryContainer.hex,
        roles.secondaryContainer.hex,
        roles.tertiaryContainer.hex,
    ];

    ctx.save();

    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            const x = padding + c * (cellW + padding);
            const y = padding + r * (cellH + padding);

            const colorIndex = Math.floor(prng() * cellColors.length);
            const bg = cellColors[colorIndex];

            ctx.fillStyle = bg;
            ctx.beginPath();
            ctx.roundRect(x, y, cellW, cellH, radius);
            ctx.fill();

            // Subtle border
            ctx.strokeStyle = roles.outlineVariant.hex;
            ctx.globalAlpha = 0.25;
            ctx.lineWidth = 2;
            ctx.stroke();

            ctx.globalAlpha = 1.0;
        }
    }

    ctx.restore();
}
