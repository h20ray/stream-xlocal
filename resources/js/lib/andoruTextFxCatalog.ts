export type AndoruTextEffectCategory =
    'gradient' | 'luxe' | 'kinetic' | 'retro' | 'glitch' | 'futuristic';

export interface AndoruTextEffectOption {
    id: string;
    name: string;
    category: AndoruTextEffectCategory;
    renderType: 'standard' | 'data-text' | 'letters';
}

export const ANDORU_TEXT_EFFECT_CATEGORIES: readonly AndoruTextEffectCategory[] =
    ['gradient', 'luxe', 'kinetic', 'retro', 'glitch', 'futuristic'];

export const ANDORU_TEXT_EFFECTS: AndoruTextEffectOption[] = [
    // Gradient
    {
        id: 'aurora',
        name: 'Borealis',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'liquid',
        name: 'Aqua-Fill',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'ember',
        name: 'Emberglow',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'mesh',
        name: 'Gradient-Mesh',
        category: 'gradient',
        renderType: 'standard',
    },

    // Luxe
    {
        id: 'chrome',
        name: 'Chromia',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'spotlight',
        name: 'Limelight',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'foil',
        name: 'Gild-Luxe',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'starlight',
        name: 'Astral',
        category: 'luxe',
        renderType: 'letters',
    },

    // Kinetic
    {
        id: 'wave',
        name: 'Tidal-Type',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'heartbeat',
        name: 'Cardio',
        category: 'kinetic',
        renderType: 'standard',
    },
    {
        id: 'mirror',
        name: 'Still-Water',
        category: 'kinetic',
        renderType: 'standard',
    },
    {
        id: 'pendulum',
        name: 'Swing-Type',
        category: 'kinetic',
        renderType: 'letters',
    },

    // Retro
    {
        id: 'neon',
        name: 'Neon-Haus',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'extrude',
        name: 'Deep-Type',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'anaglyph',
        name: 'Anaglyph-3D',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'sundial',
        name: 'Shadowfall',
        category: 'retro',
        renderType: 'standard',
    },

    // Glitch
    {
        id: 'glitch',
        name: 'Glitchcore',
        category: 'glitch',
        renderType: 'data-text',
    },
    {
        id: 'sliced',
        name: 'Bisect',
        category: 'glitch',
        renderType: 'data-text',
    },
    {
        id: 'duotone',
        name: 'Color-Split',
        category: 'glitch',
        renderType: 'data-text',
    },

    // Futuristic
    {
        id: 'scanner',
        name: 'Redactor',
        category: 'futuristic',
        renderType: 'standard',
    },
    {
        id: 'hologram',
        name: 'Holo-Deck',
        category: 'futuristic',
        renderType: 'data-text',
    },
    {
        id: 'prismcut',
        name: 'Refractor',
        category: 'futuristic',
        renderType: 'data-text',
    },
];

export const ANDORU_TEXT_EFFECT_IDS: readonly string[] =
    ANDORU_TEXT_EFFECTS.map((fx) => fx.id);

export const LEGACY_TEXT_EFFECT_FALLBACKS: Record<string, string> = {
    typewriter: 'scanner',
    decoder: 'hologram',
    crt: 'neon',
    spectrum: 'aurora',
    focus: 'mirror',
    echo: 'prismcut',
    contour: 'scanner',
    jitter: 'glitch',
    flap: 'extrude',
    pop: 'wave',
    elastic: 'heartbeat',
    ransom: 'extrude',
    melt: 'liquid',
    marker: 'scanner',
    negative: 'duotone',
    pixel: 'glitch',
    blueprint: 'hologram',
    vapor: 'duotone',
    kinetic: 'wave',
    blackout: 'sliced',
    magnetic: 'wave',
    iridescent: 'aurora',
    glass: 'chrome',
    datastream: 'hologram',
    orbit: 'pendulum',
    softblur: 'mirror',
    laser: 'sliced',
    microchip: 'scanner',
    heatmap: 'ember',
    parallax: 'anaglyph',
    inktrap: 'duotone',
    topographic: 'mesh',
    signal: 'glitch',
    portal: 'prismcut',
    tiltshift: 'mirror',
    glyphrain: 'wave',
    zoetrope: 'pendulum',
    dotmatrix: 'neon',
    smoke: 'mirror',
    eclipse: 'starlight',
    barcode: 'scanner',
    frost: 'chrome',
    moire: 'mesh',
    stamp: 'extrude',
    led: 'neon',
    lightleak: 'spotlight',
    voltage: 'glitch',
    marble: 'foil',
    ripple: 'mirror',
    shatter: 'glitch',
    grain: 'neon',
    caustic: 'liquid',
    fold: 'extrude',
};

const fxMap = new Map<string, AndoruTextEffectOption>();

for (const fx of ANDORU_TEXT_EFFECTS) {
    fxMap.set(fx.id, fx);
    const nameKey = fx.name.toLowerCase().replace(/[^a-z0-9]/g, '');

    if (nameKey && !fxMap.has(nameKey)) {
        fxMap.set(nameKey, fx);
    }
}

export const ANDORU_TEXT_EFFECTS_BY_ID = fxMap;

export function resolveAndoruTextEffect(
    id?: string | null,
): AndoruTextEffectOption | null {
    if (!id || id === 'none') {
        return null;
    }

    const direct = fxMap.get(id);

    if (direct) {
        return direct;
    }

    const normalized = id.toLowerCase().replace(/[^a-z0-9]/g, '');
    const directNorm = fxMap.get(normalized);

    if (directNorm) {
        return directNorm;
    }

    const fallbackId =
        LEGACY_TEXT_EFFECT_FALLBACKS[id] ??
        LEGACY_TEXT_EFFECT_FALLBACKS[normalized];

    if (fallbackId) {
        return fxMap.get(fallbackId) ?? null;
    }

    return null;
}

export function normalizeAndoruTextEffectId(id?: string | null): string {
    return resolveAndoruTextEffect(id)?.id ?? 'none';
}
