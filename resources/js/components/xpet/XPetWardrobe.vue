<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import WardrobeEmotesTab from '@/components/xpet/wardrobe/WardrobeEmotesTab.vue';
import WardrobeFittingStage from '@/components/xpet/wardrobe/WardrobeFittingStage.vue';
import WardrobeHatsTab from '@/components/xpet/wardrobe/WardrobeHatsTab.vue';
import { buildRandomOutfit } from '@/components/xpet/wardrobe/wardrobeHelpers';
import WardrobeProfileTab from '@/components/xpet/wardrobe/WardrobeProfileTab.vue';
import WardrobeSkinsTab from '@/components/xpet/wardrobe/WardrobeSkinsTab.vue';
import WardrobeSubtabs from '@/components/xpet/wardrobe/WardrobeSubtabs.vue';
import type { WardrobeTab } from '@/components/xpet/wardrobe/WardrobeSubtabs.vue';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetShared } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
    (e: 'goToAdopt'): void;
}>();

const { updateOutfit, updateCustomBubble, rename } = useXPetShared();
const { skins, accessories, emotes, findSkin } = useXPetData();
const { playEquip } = useXPetSfx();

const activeTab = ref<WardrobeTab>('skins');
const errorMessage = ref<string | null>(null);

// Current optimistic outfit state
const draftSkin = ref(props.pet.outfits?.skin || 'Cat');
const draftHat = ref<string | null>(props.pet.outfits?.hat || null);
const draftEmote = ref<string | null>(
    props.pet.outfits?.emote || 'SymbolSparkleEmoji',
);
const draftBubble = ref(props.pet.custom_bubble || '');
const draftName = ref(props.pet.pet_name || 'xPet');

const isSavingProfile = ref(false);
const saveState = ref<'idle' | 'saving' | 'saved'>('idle');
const stageBouncing = ref(false);

let saveRequestId = 0;
let savedBadgeTimer: ReturnType<typeof setTimeout> | null = null;
let bounceTimer: ReturnType<typeof setTimeout> | null = null;
let bounceRafId: number | null = null;

const draftSkinQuality = computed(
    () => findSkin(draftSkin.value)?.rarity || 'common',
);

const rarityColor = computed(
    () => QUALITY_COLORS[draftSkinQuality.value] || '#0D9488',
);

watch(
    () => [
        props.pet.outfits?.skin,
        props.pet.outfits?.hat,
        props.pet.outfits?.emote,
    ],
    ([skin, hat, emote]) => {
        if (saveState.value !== 'saving') {
            draftSkin.value = skin || 'Cat';
            draftHat.value = hat || null;
            draftEmote.value = emote || 'SymbolSparkleEmoji';
        }
    },
);

watch(
    () => [props.pet.pet_name, props.pet.custom_bubble],
    ([name, bubble]) => {
        if (!isSavingProfile.value) {
            draftName.value = name || 'xPet';
            draftBubble.value = bubble || '';
        }
    },
);

const unlockedSkinList = computed(() =>
    skins.value.filter((s) =>
        (props.pet.unlocked_skins || ['Cat']).includes(s.name),
    ),
);

const unlockedHatList = computed(() =>
    accessories.value.filter((a) =>
        (props.pet.unlocked_accessories || []).includes(a.name),
    ),
);

const unlockedEmoteList = computed(() =>
    emotes.value.filter((e) =>
        (props.pet.unlocked_emotes || []).includes(e.name),
    ),
);

const canRandomize = computed(
    () =>
        unlockedSkinList.value.length > 1 ||
        unlockedHatList.value.length > 0 ||
        unlockedEmoteList.value.length > 1,
);

function triggerStageBounce() {
    stageBouncing.value = false;

    if (bounceTimer) {
        clearTimeout(bounceTimer);
    }

    if (bounceRafId !== null) {
        cancelAnimationFrame(bounceRafId);
    }

    bounceRafId = requestAnimationFrame(() => {
        bounceRafId = null;
        stageBouncing.value = true;
        bounceTimer = setTimeout(() => {
            stageBouncing.value = false;
        }, 320);
    });
}

async function persistOutfitOptimistically(next: {
    skin: string;
    hat: string | null;
    emote: string | null;
}) {
    const previous = {
        skin: props.pet.outfits?.skin || 'Cat',
        hat: props.pet.outfits?.hat || null,
        emote: props.pet.outfits?.emote || 'SymbolSparkleEmoji',
    };

    draftSkin.value = next.skin;
    draftHat.value = next.hat;
    draftEmote.value = next.emote;

    playEquip();
    triggerStageBounce();

    errorMessage.value = null;
    saveState.value = 'saving';
    const currentReq = ++saveRequestId;

    if (savedBadgeTimer) {
        clearTimeout(savedBadgeTimer);
    }

    try {
        const ok = await updateOutfit(next);

        if (currentReq !== saveRequestId) {
            return;
        }

        if (ok) {
            saveState.value = 'saved';
            emit('updated');
            savedBadgeTimer = setTimeout(() => {
                if (saveState.value === 'saved') {
                    saveState.value = 'idle';
                }
            }, 1800);
        } else {
            draftSkin.value = previous.skin;
            draftHat.value = previous.hat;
            draftEmote.value = previous.emote;
            saveState.value = 'idle';
            errorMessage.value = t('xpet.wardrobe.error_save_failed');
        }
    } catch (e: unknown) {
        if (currentReq !== saveRequestId) {
            return;
        }

        draftSkin.value = previous.skin;
        draftHat.value = previous.hat;
        draftEmote.value = previous.emote;
        saveState.value = 'idle';
        errorMessage.value =
            e instanceof Error
                ? e.message
                : t('xpet.wardrobe.error_save_failed');
    }
}

function selectOutfitField(
    field: 'skin' | 'hat' | 'emote',
    value: string | null,
) {
    const current =
        field === 'skin'
            ? draftSkin.value
            : field === 'hat'
              ? draftHat.value
              : draftEmote.value;

    if (value === current) {
        return;
    }

    persistOutfitOptimistically({
        skin: field === 'skin' ? (value ?? 'Cat') : draftSkin.value,
        hat: field === 'hat' ? value : draftHat.value,
        emote: field === 'emote' ? value : draftEmote.value,
    });
}

function handleSurpriseMe() {
    persistOutfitOptimistically(
        buildRandomOutfit({
            skinNames: unlockedSkinList.value.map((s) => s.name),
            hatNames: unlockedHatList.value.map((h) => h.name),
            emoteNames: unlockedEmoteList.value.map((e) => e.name),
            currentSkin: draftSkin.value,
            currentHat: draftHat.value,
            currentEmote: draftEmote.value,
        }),
    );
}

async function handleSaveProfile() {
    errorMessage.value = null;
    isSavingProfile.value = true;

    try {
        if (draftName.value !== props.pet.pet_name) {
            const ok = await rename(draftName.value);

            if (!ok) {
                errorMessage.value = t('xpet.wardrobe.error_save_failed');

                return;
            }
        }

        if (draftBubble.value !== (props.pet.custom_bubble || '')) {
            const ok = await updateCustomBubble(draftBubble.value || null);

            if (!ok) {
                errorMessage.value = t('xpet.wardrobe.error_save_failed');

                return;
            }
        }

        playEquip();
        emit('updated');
    } catch (e: unknown) {
        errorMessage.value =
            e instanceof Error
                ? e.message
                : t('xpet.wardrobe.error_save_failed');
    } finally {
        isSavingProfile.value = false;
    }
}

onBeforeUnmount(() => {
    if (savedBadgeTimer) {
        clearTimeout(savedBadgeTimer);
    }

    if (bounceTimer) {
        clearTimeout(bounceTimer);
    }

    if (bounceRafId !== null) {
        cancelAnimationFrame(bounceRafId);
    }
});
</script>

<template>
    <div class="flex min-h-full flex-1 flex-col justify-between">
        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            role="alert"
            class="mb-4 rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <div
            class="grid flex-1 grid-cols-1 gap-5 md:min-h-full md:grid-cols-12 md:gap-7"
        >
            <!-- Left / Top Sticky: Live Fitting Stage -->
            <WardrobeFittingStage
                :skin="draftSkin"
                :hat="draftHat"
                :emote="draftEmote"
                :name="draftName"
                :honor-title="pet.honor_title"
                :custom-bubble="draftBubble"
                :rarity="draftSkinQuality"
                :rarity-color="rarityColor"
                :save-state="saveState"
                :bouncing="stageBouncing"
                :can-randomize="canRandomize"
                @randomize="handleSurpriseMe"
            />

            <!-- Right: Wardrobe Catalog & Subtabs (7 Cols on Desktop) -->
            <div class="flex flex-1 flex-col space-y-4 md:col-span-7">
                <!-- Subtab Switcher -->
                <WardrobeSubtabs v-model="activeTab" />

                <!-- Tab Content Panels (Instant Optimistic Equip) -->
                <WardrobeSkinsTab
                    v-if="activeTab === 'skins'"
                    :model-value="draftSkin"
                    :skins="unlockedSkinList"
                    :equipped-skin="draftSkin"
                    @update:model-value="selectOutfitField('skin', $event)"
                    @go-to-adopt="emit('goToAdopt')"
                />

                <WardrobeHatsTab
                    v-else-if="activeTab === 'hats'"
                    :model-value="draftHat"
                    :accessories="unlockedHatList"
                    :equipped-hat="draftHat"
                    @update:model-value="selectOutfitField('hat', $event)"
                />

                <WardrobeEmotesTab
                    v-else-if="activeTab === 'emotes'"
                    :model-value="draftEmote"
                    :emotes="unlockedEmoteList"
                    :equipped-emote="draftEmote"
                    @update:model-value="selectOutfitField('emote', $event)"
                />

                <WardrobeProfileTab
                    v-else-if="activeTab === 'profile'"
                    v-model:name="draftName"
                    v-model:bubble="draftBubble"
                    :is-saving="isSavingProfile"
                    @save="handleSaveProfile"
                />
            </div>
        </div>
    </div>
</template>
