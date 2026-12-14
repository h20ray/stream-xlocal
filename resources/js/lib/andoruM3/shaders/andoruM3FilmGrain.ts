/**
 * Procedural Film Grain / Noise Shader
 * Generates tactile, organic micro-grain across both dark and light themes.
 */
export function applyAndoruM3FilmGrain(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    intensity: number,
    prng: () => number,
): void {
    if (intensity <= 0.001) {
        return;
    }

    const tileSize = 512;
    const tileCanvas = document.createElement('canvas');
    tileCanvas.width = tileSize;
    tileCanvas.height = tileSize;
    const tileCtx = tileCanvas.getContext('2d');

    if (!tileCtx) {
        return;
    }

    const imgData = tileCtx.createImageData(tileSize, tileSize);
    const data = imgData.data;

    for (let i = 0; i < data.length; i += 4) {
        const val = Math.floor(prng() * 255);
        data[i] = val;
        data[i + 1] = val;
        data[i + 2] = val;
        data[i + 3] = 255;
    }

    tileCtx.putImageData(imgData, 0, 0);

    ctx.save();
    const pattern = ctx.createPattern(tileCanvas, 'repeat');

    if (pattern) {
        const offsetX = Math.floor(prng() * tileSize);
        const offsetY = Math.floor(prng() * tileSize);
        ctx.translate(-offsetX, -offsetY);
        ctx.fillStyle = pattern;

        ctx.globalCompositeOperation = 'overlay';
        ctx.globalAlpha = Math.min(0.85, intensity * 2.2);
        ctx.fillRect(offsetX, offsetY, width, height);

        ctx.globalCompositeOperation = 'soft-light';
        ctx.globalAlpha = Math.min(0.7, intensity * 1.8);
        ctx.fillRect(offsetX, offsetY, width, height);
    }

    ctx.restore();
}
