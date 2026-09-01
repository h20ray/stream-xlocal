export type AndoruM3WallpaperAspectRatio =
    'banner' | 'logo' | 'mobile' | 'custom';

export const ANDORU_M3_DIMENSIONS: Record<
    Exclude<AndoruM3WallpaperAspectRatio, 'custom'>,
    { width: number; height: number; ratio: number }
> = {
    banner: { width: 2660, height: 1496, ratio: 16 / 9 },
    logo: { width: 1200, height: 1200, ratio: 1 / 1 },
    mobile: { width: 1080, height: 1920, ratio: 9 / 16 },
};
