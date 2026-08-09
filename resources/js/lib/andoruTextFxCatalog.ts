export interface AndoruTextEffectOption {
    id: string;
    name: string;
    category:
        'gradient' | 'retro' | 'glitch' | 'kinetic' | 'luxe' | 'futuristic';
    renderType: 'standard' | 'data-text' | 'letters' | 'decoder' | 'svg';
}

export const ANDORU_TEXT_EFFECTS: AndoruTextEffectOption[] = [
    {
        id: 'aurora',
        name: 'Borealis',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'glitch',
        name: 'Glitchcore',
        category: 'glitch',
        renderType: 'data-text',
    },
    {
        id: 'typewriter',
        name: 'Teletype',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'neon',
        name: 'Neon-Haus',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'liquid',
        name: 'Aqua-Fill',
        category: 'gradient',
        renderType: 'standard',
    },
    { id: 'chrome', name: 'Chromia', category: 'luxe', renderType: 'standard' },
    {
        id: 'focus',
        name: 'Lens-Drift',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'wave',
        name: 'Tidal-Type',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'sliced',
        name: 'Bisect',
        category: 'glitch',
        renderType: 'data-text',
    },
    {
        id: 'decoder',
        name: 'Cipher',
        category: 'futuristic',
        renderType: 'decoder',
    },
    {
        id: 'scanner',
        name: 'Redactor',
        category: 'futuristic',
        renderType: 'standard',
    },
    {
        id: 'ember',
        name: 'Emberglow',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'echo',
        name: 'Echo-Verse',
        category: 'glitch',
        renderType: 'data-text',
    },
    {
        id: 'extrude',
        name: 'Deep-Type',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'contour',
        name: 'Wireframe',
        category: 'futuristic',
        renderType: 'letters',
    },
    {
        id: 'spectrum',
        name: 'Prisma',
        category: 'gradient',
        renderType: 'letters',
    },
    {
        id: 'jitter',
        name: 'Jitterbug',
        category: 'glitch',
        renderType: 'standard',
    },
    {
        id: 'anaglyph',
        name: 'Anaglyph-3D',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'flap',
        name: 'Split-Flap',
        category: 'retro',
        renderType: 'letters',
    },
    { id: 'crt', name: 'Phosphor', category: 'retro', renderType: 'standard' },
    { id: 'pop', name: 'Pop-Riot', category: 'kinetic', renderType: 'letters' },
    {
        id: 'spotlight',
        name: 'Limelight',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'elastic',
        name: 'Rubber-Band',
        category: 'kinetic',
        renderType: 'standard',
    },
    {
        id: 'mirror',
        name: 'Still-Water',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'ransom',
        name: 'Ransom-Note',
        category: 'retro',
        renderType: 'letters',
    },
    {
        id: 'melt',
        name: 'Meltdown',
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
        id: 'marker',
        name: 'Hi-Liter',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'sundial',
        name: 'Shadowfall',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'negative',
        name: 'Inverto',
        category: 'futuristic',
        renderType: 'data-text',
    },
    {
        id: 'hologram',
        name: 'Holo-Deck',
        category: 'futuristic',
        renderType: 'data-text',
    },
    { id: 'foil', name: 'Gild-Luxe', category: 'luxe', renderType: 'standard' },
    {
        id: 'pixel',
        name: 'Bit-Crush',
        category: 'retro',
        renderType: 'data-text',
    },
    {
        id: 'starlight',
        name: 'Astral',
        category: 'luxe',
        renderType: 'letters',
    },
    {
        id: 'blueprint',
        name: 'CAD-Line',
        category: 'futuristic',
        renderType: 'standard',
    },
    {
        id: 'vapor',
        name: 'Synthwave',
        category: 'retro',
        renderType: 'data-text',
    },
    {
        id: 'kinetic',
        name: 'Move-Type',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'blackout',
        name: 'Censored',
        category: 'retro',
        renderType: 'data-text',
    },
    {
        id: 'magnetic',
        name: 'Flux-Pull',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'mesh',
        name: 'Gradient-Mesh',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'iridescent',
        name: 'Prism-Glow',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'glass',
        name: 'Frosted-Lens',
        category: 'luxe',
        renderType: 'data-text',
    },
    {
        id: 'datastream',
        name: 'Matrix-Flow',
        category: 'futuristic',
        renderType: 'data-text',
    },
    {
        id: 'orbit',
        name: 'Planet-Loop',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'prismcut',
        name: 'Refractor',
        category: 'futuristic',
        renderType: 'data-text',
    },
    {
        id: 'softblur',
        name: 'Bokeh-Fade',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'laser',
        name: 'Beam-Cut',
        category: 'futuristic',
        renderType: 'data-text',
    },
    {
        id: 'microchip',
        name: 'Circuit-Trace',
        category: 'futuristic',
        renderType: 'standard',
    },
    {
        id: 'heatmap',
        name: 'Thermal-Grade',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'parallax',
        name: 'Depth-Shift',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'inktrap',
        name: 'Press-Ink',
        category: 'retro',
        renderType: 'data-text',
    },
    {
        id: 'topographic',
        name: 'Contour-Lines',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'signal',
        name: 'Interference',
        category: 'glitch',
        renderType: 'data-text',
    },
    {
        id: 'portal',
        name: 'Vortex-Spin',
        category: 'futuristic',
        renderType: 'data-text',
    },
    {
        id: 'tiltshift',
        name: 'Macro-Focus',
        category: 'luxe',
        renderType: 'data-text',
    },
    {
        id: 'duotone',
        name: 'Color-Split',
        category: 'gradient',
        renderType: 'data-text',
    },
    {
        id: 'glyphrain',
        name: 'Code-Cascade',
        category: 'futuristic',
        renderType: 'letters',
    },
    {
        id: 'zoetrope',
        name: 'Spin-Wheel',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'dotmatrix',
        name: 'LED-Grid',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'pendulum',
        name: 'Swing-Type',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'smoke',
        name: 'Vaporize',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'eclipse',
        name: 'Corona-Glow',
        category: 'luxe',
        renderType: 'data-text',
    },
    {
        id: 'barcode',
        name: 'Scan-Code',
        category: 'futuristic',
        renderType: 'data-text',
    },
    {
        id: 'frost',
        name: 'Ice-Crystal',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'moire',
        name: 'Pattern-Shift',
        category: 'gradient',
        renderType: 'standard',
    },
    {
        id: 'stamp',
        name: 'Press-Seal',
        category: 'retro',
        renderType: 'standard',
    },
    {
        id: 'led',
        name: 'Marquee-LED',
        category: 'retro',
        renderType: 'data-text',
    },
    {
        id: 'lightleak',
        name: 'Film-Flare',
        category: 'luxe',
        renderType: 'data-text',
    },
    {
        id: 'voltage',
        name: 'Electric-Arc',
        category: 'glitch',
        renderType: 'letters',
    },
    {
        id: 'marble',
        name: 'Stone-Vein',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'ripple',
        name: 'Wave-Ring',
        category: 'kinetic',
        renderType: 'data-text',
    },
    {
        id: 'shatter',
        name: 'Fracture-Break',
        category: 'kinetic',
        renderType: 'letters',
    },
    {
        id: 'grain',
        name: 'Analog-Noise',
        category: 'retro',
        renderType: 'data-text',
    },
    {
        id: 'caustic',
        name: 'Sun-Refraction',
        category: 'luxe',
        renderType: 'standard',
    },
    {
        id: 'fold',
        name: 'Paper-Origami',
        category: 'kinetic',
        renderType: 'letters',
    },
];

const fxMap = new Map<string, AndoruTextEffectOption>();

for (const fx of ANDORU_TEXT_EFFECTS) {
    fxMap.set(fx.id, fx);
    const nameKey = fx.name.toLowerCase().replace(/[^a-z0-9]/g, '');

    if (nameKey && !fxMap.has(nameKey)) {
        fxMap.set(nameKey, fx);
    }
}

export const ANDORU_TEXT_EFFECTS_BY_ID = fxMap;
