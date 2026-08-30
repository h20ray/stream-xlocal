/**
 * Map shorthand/display energy keys to canonical type slugs
 * used for `/icons/card-aspects/{slug}.svg` icons.
 */
export const energyMap: Record<string, string> = {
    g: 'grass',
    grass: 'grass',
    r: 'fire',
    fire: 'fire',
    w: 'water',
    water: 'water',
    l: 'lightning',
    lightning: 'lightning',
    electric: 'lightning',
    p: 'psychic',
    psychic: 'psychic',
    f: 'fighting',
    fighting: 'fighting',
    d: 'darkness',
    dark: 'darkness',
    darkness: 'darkness',
    m: 'metal',
    metal: 'metal',
    steel: 'metal',
    c: 'colorless',
    colorless: 'colorless',
    normal: 'colorless',
    n: 'dragon',
    dragon: 'dragon',
    y: 'fairy',
    fairy: 'fairy',
};

/** Normalize a card subtype/cost char to a canonical energy slug (defaults to `colorless`). */
export const toEnergySlug = (input: string | null | undefined): string => {
    if (!input) {
        return 'colorless';
    }

    return energyMap[input.toLowerCase().trim()] ?? 'colorless';
};
