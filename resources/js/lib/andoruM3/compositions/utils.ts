import type { AndoruM3ArtisticPalette } from '../andoruM3Scheme';
import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';

export function getAndoruM3ThemeRoles(options: AndoruM3WallpaperOptions) {
    return options.isDark ? options.theme.dark : options.theme.light;
}

export function getArtisticPalette(
    options: AndoruM3WallpaperOptions,
): AndoruM3ArtisticPalette {
    return options.isDark
        ? options.theme.artistic.dark
        : options.theme.artistic.light;
}

/**
 * Convert a pixel dimension calibrated for 1080p into the current canvas scale.
 */
export function scalePx(
    width: number,
    height: number,
    pxAt1080: number,
): number {
    return Math.max(1, (Math.min(width, height) / 1080) * pxAt1080);
}

export function fillBaseGradient(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    c1: string,
    c2: string,
    angleRad = Math.PI * 0.25,
): void {
    const cx = width * 0.5;
    const cy = height * 0.5;
    const span = Math.hypot(width, height) * 0.5;
    const dx = Math.cos(angleRad) * span;
    const dy = Math.sin(angleRad) * span;

    const grad = ctx.createLinearGradient(cx - dx, cy - dy, cx + dx, cy + dy);
    grad.addColorStop(0, c1);
    grad.addColorStop(1, c2);

    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, width, height);
}

export function getLuminousBlendMode(
    isDark?: boolean,
): GlobalCompositeOperation {
    return isDark ? 'screen' : 'soft-light';
}

export function drawRoundedRect(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    w: number,
    h: number,
    r: number,
): void {
    if (typeof ctx.roundRect === 'function') {
        ctx.roundRect(x, y, w, h, r);

        return;
    }

    const radius = Math.min(r, w * 0.5, h * 0.5);
    ctx.moveTo(x + radius, y);
    ctx.lineTo(x + w - radius, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
    ctx.lineTo(x + w, y + h - radius);
    ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
    ctx.lineTo(x + radius, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
    ctx.lineTo(x, y + radius);
    ctx.quadraticCurveTo(x, y, x + radius, y);
}

/**
 * Lightweight 2D smooth value noise (2-octave fBm) with zero external dependencies.
 */
export function createValueNoise2D(
    prng: () => number,
): (x: number, y: number) => number {
    const size = 64;
    const grid = new Float32Array(size * size);

    for (let i = 0; i < grid.length; i++) {
        grid[i] = prng();
    }

    const sample = (x: number, y: number): number => {
        const xi = Math.floor(x);
        const yi = Math.floor(y);
        const xf = x - xi;
        const yf = y - yi;

        const u = xf * xf * (3 - 2 * xf);
        const v = yf * yf * (3 - 2 * yf);

        const x0 = ((xi % size) + size) % size;
        const y0 = ((yi % size) + size) % size;
        const x1 = (x0 + 1) % size;
        const y1 = (y0 + 1) % size;

        const v00 = grid[y0 * size + x0];
        const v10 = grid[y0 * size + x1];
        const v01 = grid[y1 * size + x0];
        const v11 = grid[y1 * size + x1];

        const ix0 = v00 + u * (v10 - v00);
        const ix1 = v01 + u * (v11 - v01);

        return ix0 + v * (ix1 - ix0);
    };

    return (x: number, y: number): number => {
        return sample(x, y) * 0.68 + sample(x * 2.1, y * 2.1) * 0.32;
    };
}
