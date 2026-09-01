import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';

export function getAndoruM3ThemeRoles(options: AndoruM3WallpaperOptions) {
    return options.isDark ? options.theme.dark : options.theme.light;
}
