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

export function useXPetData() {
    const skins = computed<XPetSkin[]>(() => skinsJson as XPetSkin[]);
    const accessories = computed<XPetAccessory[]>(
        () => accessoriesJson as XPetAccessory[],
    );
    const emotes = computed<XPetEmote[]>(() => emotesJson as XPetEmote[]);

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
    };
}
