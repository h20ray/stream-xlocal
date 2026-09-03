/**
 * xPet Configuration & System Constants
 */

export const QUALITY_TIERS = {
    COMMON: 'common',
    UNCOMMON: 'uncommon',
    RARE: 'rare',
    EPIC: 'epic',
    LEGENDARY: 'legendary',
    SPECIAL: 'special',
} as const;

export type QualityTier = (typeof QUALITY_TIERS)[keyof typeof QUALITY_TIERS];

export const QUALITY_COLORS: Record<string, string> = {
    common: '#0D9488',
    uncommon: '#5ACC3D',
    rare: '#258ED4',
    epic: '#B939DB',
    legendary: '#FFB000',
    special: '#8B5CF6',
};

export const QUALITY_ORDER: readonly QualityTier[] = [
    'common',
    'uncommon',
    'rare',
    'epic',
    'legendary',
    'special',
];

export const PET_STAGES = {
    CAT: 'cat',
    COMMON: 'common',
    UNCOMMON: 'uncommon',
    RARE: 'rare',
    EPIC: 'epic',
    LEGENDARY: 'legendary',
} as const;

export type PetStage = (typeof PET_STAGES)[keyof typeof PET_STAGES];

export const FLAME_TIERS = {
    TIER_0: 0,
    BRONZE: 1,
    SILVER: 2,
    GOLD: 3,
    COSMIC: 4,
    MYTHIC: 5,
} as const;

/**
 * Standard 256x256 bounding box size used in Texture atlas coordinate calculations
 */
export const SPRITE_SOURCE_SIZE = 256;

/**
 * Standard animation hold duration for punch frames (milliseconds)
 */
export const DEFAULT_HIT_DURATION = 160;

/**
 * Default cat scale (px)
 */
export const DEFAULT_CAT_SIZE = 180;

/**
 * Height of the docked bottom player bar in pixels (h-14 = 56px)
 */
export const DOCKED_PLAYER_BAR_HEIGHT = 56;

/**
 * Height of the expanded bottom player in pixels (380px)
 */
export const EXPANDED_PLAYER_HEIGHT = 380;

/**
 * Bottom elevation in pixels added by SidebarInset on desktop (md:peer-data-[variant=inset]:m-2 = 0.5rem = 8px).
 * On mobile (<md), SidebarInset has no margin (0px) and the player bar rests flush against the viewport bottom.
 */
export const DESKTOP_PLAYER_BOTTOM_OFFSET = 8;

/**
 * Baseline offset from bottom edge in 256x256 sprite canvas (paws contact line = 56.03)
 */
export const SPRITE_BASELINE_OFFSET = 56.03;

/**
 * Default neutral BPM groove tempo
 */
export const DEFAULT_NEUTRAL_BPM = 110;
