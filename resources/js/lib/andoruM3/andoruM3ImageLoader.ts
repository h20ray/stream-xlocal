/**
 * Asynchronously load an HTMLImageElement from a URL or data URL.
 *
 * First attempts crossOrigin='anonymous' so canvas pixel reads work for
 * CORS-enabled images. Falls back to a plain load if CORS fails, which lets
 * same-origin / data URLs work but will taint cross-origin canvases.
 */
export function loadImage(
    src: string,
    signal?: AbortSignal,
): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        if (signal?.aborted) {
            reject(new DOMException('Image load aborted', 'AbortError'));

            return;
        }

        if (typeof Image === 'undefined') {
            reject(new Error('Image is not defined in this environment'));

            return;
        }

        const img = new Image();
        let settled = false;

        const cleanup = () => {
            img.onload = null;
            img.onerror = null;
            signal?.removeEventListener('abort', onAbort);
        };

        const onAbort = () => {
            if (settled) {
                return;
            }

            settled = true;
            cleanup();
            img.src = '';
            reject(new DOMException('Image load aborted', 'AbortError'));
        };

        const finish = (cb: () => void, err?: Error | Event | string) => {
            if (settled) {
                return;
            }

            settled = true;
            cleanup();

            if (err) {
                reject(err instanceof Error ? err : new Error(String(err)));
            } else {
                cb();
            }
        };

        signal?.addEventListener('abort', onAbort);

        img.onload = () => finish(() => resolve(img));
        img.onerror = () => {
            if (img.crossOrigin) {
                // Retry without crossOrigin so same-origin / data URLs still load.
                img.crossOrigin = null;
                img.src = src;

                return;
            }

            finish(
                () => {},
                new Error(`Failed to load image: ${src.slice(0, 120)}`),
            );
        };

        img.crossOrigin = 'anonymous';
        img.src = src;
    });
}
