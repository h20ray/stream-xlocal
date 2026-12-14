import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import { getAndoruM3ThemeRoles, getArtisticPalette } from './utils';

const HEX_RE = /^#[0-9a-f]{6}$/i;

export function resolveSolidColorHex(
    options: AndoruM3WallpaperOptions,
): string {
    const roles = getAndoruM3ThemeRoles(options);
    const artistic = getArtisticPalette(options);

    switch (options.solidColorMode) {
        case 'primary_container':
            return roles.primaryContainer.hex;
        case 'primary':
            return roles.primary.hex;
        case 'deep':
            return artistic.deep;
        case 'custom':
            return options.customSolidHex && HEX_RE.test(options.customSolidHex)
                ? options.customSolidHex
                : roles.surface.hex;
        case 'surface':
        default:
            return roles.surface.hex;
    }
}

export function renderSolidColor(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
): void {
    ctx.fillStyle = resolveSolidColorHex(options);
    ctx.fillRect(0, 0, width, height);
}
