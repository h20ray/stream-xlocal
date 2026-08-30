/**
 * Pack naming + deep-link helpers, shared between PackOpener and CardDetailModal.
 *
 * The bundled dataset stores two different pack concepts on cards:
 * - `card.pack` — human-readable pool name, e.g. "Mewtwo", "Mega Blaziken",
 *   or a shared pool marker like "Shared(Genetic Apex)".
 * - `expansions.json` pack ids — machine slugs, e.g. `a1-mewtwo`, `b1-megablaziken`,
 *   `a2b-booster`. Reconstructed by slugifying the name, which only reliably matches
 *   for multi-pack sets; single-booster sets expose a non-resolvable id and the pack
 *   shop falls back to the set's first pack.
 */

/** Slugify a pack display name into the id-suffix used by the dataset (e.g. "Mega Blaziken" -> "megablaziken"). */
export const slugifyPackName = (name: string): string => {
    return name.toLowerCase().replace(/[^a-z0-9]/g, '');
};

/** True when a card belongs to the shared pool of its expansion rather than a named pack. */
export const isSharedPack = (packName?: string | null): boolean => {
    if (!packName) {
        return false;
    }

    return packName.toLowerCase().startsWith('shared');
};

/** Format a pack name for display, appending " Pack" when the name doesn't already contain it. */
export const formatPackName = (name?: string | null): string => {
    if (!name) {
        return 'Booster Pack';
    }

    if (/pack/i.test(name)) {
        return name;
    }

    return `${name} Pack`;
};

/** Build a deep link to the pack shop for a card's set/pack. Falls back to set-only, then /packs. */
export const cardPackShopHref = (
    card: { set_code?: string | null; pack?: string | null } | null,
): string => {
    if (!card) {
        return '/packs';
    }

    const setCode = card.set_code;
    const packName = card.pack;

    if (
        setCode &&
        packName &&
        !isSharedPack(packName) &&
        packName.toLowerCase() !== 'booster'
    ) {
        const packId = `${setCode}-${slugifyPackName(packName)}`;

        return `/packs?set=${encodeURIComponent(setCode)}&pack=${encodeURIComponent(packId)}`;
    }

    if (setCode) {
        return `/packs?set=${encodeURIComponent(setCode)}`;
    }

    return '/packs';
};

/** Human-readable "Set (Pack)" source label for a card, e.g. "Genetic Apex (Mewtwo Pack)". */
export const cardPackSourceLabel = (
    card: {
        set_name?: string | null;
        set_code?: string | null;
        pack?: string | null;
    } | null,
): string => {
    if (!card) {
        return 'Booster Pack Shop';
    }

    const setName = card.set_name || card.set_code || 'Booster Pack Shop';
    const packName = card.pack;

    if (
        packName &&
        !isSharedPack(packName) &&
        packName.toLowerCase() !== 'booster' &&
        packName !== ''
    ) {
        return `${setName} (${formatPackName(packName)})`;
    }

    return `${setName} Booster Pack`;
};
