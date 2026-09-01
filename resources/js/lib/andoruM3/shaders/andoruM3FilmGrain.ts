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
    if (intensity <= 0.005) {
        return;
    }

    const tileSize = 256;
    const tileCanvas = document.createElement('canvas');
    tileCanvas.width = tileSize;
    tileCanvas.height = tileSize;
    const tileCtx = tileCanvas.getContext('2d');

    if (!tileCtx) {
        return;
    }

    const imgData = tileCtx.createImageData(tileSize, tileSize);
    const data = imgData.data;

    // High frequency micro-grain with varied luminance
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
        ctx.fillStyle = pattern;

        // Primary overlay pass
        ctx.globalCompositeOperation = 'overlay';
        ctx.globalAlpha = Math.min(0.85, intensity * 2.2);
        ctx.fillRect(0, 0, width, height);

        // Secondary soft-light pass for deep shadows and highlight texture
        ctx.globalCompositeOperation = 'soft-light';
        ctx.globalAlpha = Math.min(0.7, intensity * 1.8);
        ctx.fillRect(0, 0, width, height);
    }

    ctx.restore();
}
