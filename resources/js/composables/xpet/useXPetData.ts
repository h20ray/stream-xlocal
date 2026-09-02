import { computed } from 'vue';
import accessoriesJson from '@/components/xpet/data/accessories.json';
import emotesJson from '@/components/xpet/data/emotes.json';
import skinsJson from '@/components/xpet/data/skins.json';

export interface XPetSkin {
    name: string;
    displayName: string;
    rarity: string;
    qualityColor?: string;
    frames?: Record<string, number[]>;
}

export interface XPetAccessory {
    name: string;
    displayName?: string;
    rarity: string;
    frame?: number[];
    isHat?: boolean;
}

export interface XPetEmote {
    name: string;
    displayName?: string;
    category?: string;
}

export function formatEmoteName(rawName: string): string {
    if (!rawName) {
        return '';
    }

    // Strip trailing 'Emoji' suffix
    let clean = rawName.replace(/Emoji$/, '');
    // Strip common category prefixes like Face, Animal, Food, Object, Symbol, Weather, Nature, Activity, Flag, Body
    clean = clean.replace(
        /^(Face|Animal|Food|Object|Symbol|Weather|Nature|Activity|Flag|Body)/,
        '',
    );
    // Split CamelCase into readable words: "BlowKiss" -> "Blow Kiss", "SparkleHeart" -> "Sparkle Heart"
    clean = clean.replace(/([a-z])([A-Z])/g, '$1 $2').trim();

    return clean || rawName;
}

export function formatAccessoryName(rawName: string): string {
    if (!rawName) {
        return '';
    }

    let clean = rawName.replace(/Hat$/, '');
    clean = clean.replace(/([a-z])([A-Z])/g, '$1 $2').trim();

    return clean || rawName;
}

export function useXPetData() {
    const skins = computed<XPetSkin[]>(() => skinsJson as XPetSkin[]);
    const accessories = computed<XPetAccessory[]>(() =>
        (accessoriesJson as XPetAccessory[]).map((a) => ({
            ...a,
            displayName: formatAccessoryName(a.displayName || a.name),
        })),
    );
    const emotes = computed<XPetEmote[]>(() =>
        (emotesJson as XPetEmote[]).map((e) => ({
            ...e,
            displayName: formatEmoteName(e.displayName || e.name),
        })),
    );

    function findSkin(name: string): XPetSkin | undefined {
        const cleanName = (name || 'Cat').replace(/\.+$/, '');

        return skins.value.find((s) => s.name === cleanName);
    }

    function findAccessory(name: string): XPetAccessory | undefined {
        return accessories.value.find((a) => a.name === name);
    }

    function findEmote(name: string): XPetEmote | undefined {
        return emotes.value.find((e) => e.name === name);
    }

    return {
        skins,
        accessories,
        emotes,
        findSkin,
        findAccessory,
        findEmote,
        formatEmoteName,
        formatAccessoryName,
    };
}
