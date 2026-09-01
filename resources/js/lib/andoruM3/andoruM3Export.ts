import type { AndoruM3WallpaperOptions } from './andoruM3WallpaperEngine';
import { renderAndoruM3WallpaperToCanvas } from './andoruM3WallpaperEngine';

/**
 * Generate a new offscreen HTMLCanvasElement with the rendered wallpaper
 */
export function generateAndoruM3WallpaperCanvas(
    options: AndoruM3WallpaperOptions,
): HTMLCanvasElement {
    if (typeof document === 'undefined') {
        throw new Error(
            'Canvas rendering is not supported in this environment',
        );
    }

    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        // Exporting a blank image silently is worse than failing loudly.
        throw new Error('Failed to acquire 2D canvas context');
    }

    return renderAndoruM3WallpaperToCanvas(canvas, options);
}

/**
 * Export generated wallpaper as Blob (WebP / PNG)
 */
export function generateAndoruM3WallpaperBlob(
    options: AndoruM3WallpaperOptions,
    mimeType: 'image/webp' | 'image/png' = 'image/webp',
    quality: number = 0.92,
): Promise<Blob> {
    return new Promise((resolve, reject) => {
        try {
            const canvas = generateAndoruM3WallpaperCanvas(options);
            canvas.toBlob(
                (blob) => {
                    if (blob) {
                        resolve(blob);
                    } else {
                        reject(new Error('Failed to generate image blob'));
                    }
                },
                mimeType,
                quality,
            );
        } catch (err) {
            reject(err);
        }
    });
}

/**
 * Export generated wallpaper as a File object (ready for Inertia Form upload)
 */
export async function generateAndoruM3WallpaperFile(
    options: AndoruM3WallpaperOptions,
    filename: string = 'station-wallpaper.webp',
    mimeType: 'image/webp' | 'image/png' = 'image/webp',
    quality: number = 0.92,
): Promise<File> {
    const blob = await generateAndoruM3WallpaperBlob(
        options,
        mimeType,
        quality,
    );

    return new File([blob], filename, { type: mimeType });
}

/**
 * Export generated wallpaper as Data URL
 */
export function generateAndoruM3WallpaperDataUrl(
    options: AndoruM3WallpaperOptions,
    mimeType: 'image/webp' | 'image/png' = 'image/webp',
    quality: number = 0.92,
): string {
    const canvas = generateAndoruM3WallpaperCanvas(options);

    return canvas.toDataURL(mimeType, quality);
}
