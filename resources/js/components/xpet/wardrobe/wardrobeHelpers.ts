export function pickRandom<T>(items: T[], current?: T): T | undefined {
    if (items.length === 0) {
        return undefined;
    }

    if (items.length === 1) {
        return items[0];
    }

    const candidates =
        current !== undefined ? items.filter((i) => i !== current) : items;
    const pool = candidates.length > 0 ? candidates : items;

    return pool[Math.floor(Math.random() * pool.length)];
}

export function buildRandomOutfit(params: {
    skinNames: string[];
    hatNames: string[];
    emoteNames: string[];
    currentSkin: string;
    currentHat: string | null;
    currentEmote: string | null;
}): { skin: string; hat: string | null; emote: string | null } {
    const nextSkin =
        pickRandom(params.skinNames, params.currentSkin) || params.currentSkin;

    const hatOptions: Array<string | null> = [null, ...params.hatNames];
    const nextHat =
        hatOptions.length > 1
            ? (pickRandom(hatOptions, params.currentHat) ?? null)
            : params.currentHat;

    const nextEmote =
        params.emoteNames.length > 0
            ? (pickRandom(
                  params.emoteNames,
                  params.currentEmote || undefined,
              ) ?? params.currentEmote)
            : params.currentEmote;

    return { skin: nextSkin, hat: nextHat, emote: nextEmote };
}
