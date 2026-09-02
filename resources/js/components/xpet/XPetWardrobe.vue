<script setup lang="ts">
import { Check, Palette, Crown, Sparkles, User } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import WardrobeEmotesTab from '@/components/xpet/wardrobe/WardrobeEmotesTab.vue';
import WardrobeFittingStage from '@/components/xpet/wardrobe/WardrobeFittingStage.vue';
import WardrobeHatsTab from '@/components/xpet/wardrobe/WardrobeHatsTab.vue';
import WardrobeProfileTab from '@/components/xpet/wardrobe/WardrobeProfileTab.vue';
import WardrobeSkinsTab from '@/components/xpet/wardrobe/WardrobeSkinsTab.vue';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetShared } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { updateOutfit, updateCustomBubble, rename } = useXPetShared();
const { skins, accessories, emotes, findSkin } = useXPetData();

const activeTab = ref<'skins' | 'hats' | 'emotes' | 'profile'>('skins');
const errorMessage = ref<string | null>(null);

// Current draft outfit state
const draftSkin = ref(props.pet.outfits?.skin || 'Cat');
const draftHat = ref<string | null>(props.pet.outfits?.hat || null);
const draftEmote = ref<string | null>(
    props.pet.outfits?.emote || 'SymbolSparkleEmoji',
);
const draftBubble = ref(props.pet.custom_bubble || '');
const draftName = ref(props.pet.pet_name || 'xPet');

const isSaving = ref(false);

const hasOutfitChanges = computed(() => {
    const currentSkin = props.pet.outfits?.skin || 'Cat';
    const currentHat = props.pet.outfits?.hat || null;
    const currentEmote = props.pet.outfits?.emote || 'SymbolSparkleEmoji';

    return (
        draftSkin.value !== currentSkin ||
        draftHat.value !== currentHat ||
        draftEmote.value !== currentEmote
    );
});

const draftSkinQuality = computed(() => {
    const skin = findSkin(draftSkin.value);

    return skin?.rarity || 'common';
});

const rarityColor = computed(() => {
    return QUALITY_COLORS[draftSkinQuality.value] || '#0D9488';
});

watch(
    () => props.pet,
    (newPet) => {
        if (newPet) {
            draftSkin.value = newPet.outfits?.skin || 'Cat';
            draftHat.value = newPet.outfits?.hat || null;
            draftEmote.value = newPet.outfits?.emote || 'SymbolSparkleEmoji';
            draftBubble.value = newPet.custom_bubble || '';
            draftName.value = newPet.pet_name || 'xPet';
        }
    },
    { deep: true },
);

// Filtered unlocked items
const unlockedSkinList = computed(() => {
    const list = props.pet.unlocked_skins || ['Cat'];

    return skins.value.filter((s) => list.includes(s.name));
});

const unlockedHatList = computed(() => {
    const list = props.pet.unlocked_accessories || [];

    return accessories.value.filter((a) => list.includes(a.name));
});

const unlockedEmoteList = computed(() => {
    const list = props.pet.unlocked_emotes || [];

    return emotes.value.filter((e) => list.includes(e.name));
});

async function handleSaveOutfit() {
    errorMessage.value = null;
    isSaving.value = true;

    try {
        await updateOutfit({
            skin: draftSkin.value,
            hat: draftHat.value,
            emote: draftEmote.value,
        });
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.wardrobe.error_save_failed');
    } finally {
        isSaving.value = false;
    }
}

async function handleSaveProfile() {
    errorMessage.value = null;
    isSaving.value = true;

    try {
        if (draftName.value !== props.pet.pet_name) {
            await rename(draftName.value);
        }

        if (draftBubble.value !== (props.pet.custom_bubble || '')) {
            await updateCustomBubble(draftBubble.value || null);
        }

        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.wardrobe.error_save_failed');
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <div class="flex min-h-full flex-1 flex-col justify-between">
        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="mb-4 rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <div
            class="grid flex-1 grid-cols-1 gap-6 md:min-h-full md:grid-cols-12 md:gap-8"
        >
            <!-- Left: Live Fitting Stage (5 Cols on Desktop) -->
            <WardrobeFittingStage
                :skin="draftSkin"
                :hat="draftHat"
                :emote="draftEmote"
                :name="draftName"
                :honor-title="pet.honor_title"
                :rarity="draftSkinQuality"
                :rarity-color="rarityColor"
            />

            <!-- Right: Wardrobe Catalog & Subtabs (7 Cols on Desktop) -->
            <div
                class="flex flex-1 flex-col justify-between md:col-span-7 md:min-h-full"
            >
                <div class="space-y-4">
                    <!-- Subtab Switcher -->
                    <div
                        class="flex items-center gap-1 rounded-2xl border border-border bg-muted/40 p-1"
                    >
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition-all"
                            :class="
                                activeTab === 'skins'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeTab = 'skins'"
                        >
                            <Palette class="size-3.5" />
                            <span>{{ $t('xpet.wardrobe.skins_tab') }}</span>
                        </button>
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition-all"
                            :class="
                                activeTab === 'hats'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeTab = 'hats'"
                        >
                            <Crown class="size-3.5" />
                            <span>{{ $t('xpet.wardrobe.hats_tab') }}</span>
                        </button>
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition-all"
                            :class="
                                activeTab === 'emotes'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeTab = 'emotes'"
                        >
                            <Sparkles class="size-3.5" />
                            <span>{{ $t('xpet.wardrobe.emotes_tab') }}</span>
                        </button>
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition-all"
                            :class="
                                activeTab === 'profile'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeTab = 'profile'"
                        >
                            <User class="size-3.5" />
                            <span>{{ $t('xpet.wardrobe.profile_tab') }}</span>
                        </button>
                    </div>

                    <!-- Tab Content Panels -->
                    <WardrobeSkinsTab
                        v-if="activeTab === 'skins'"
                        v-model="draftSkin"
                        :skins="unlockedSkinList"
                        :equipped-skin="pet.outfits?.skin || 'Cat'"
                    />

                    <WardrobeHatsTab
                        v-else-if="activeTab === 'hats'"
                        v-model="draftHat"
                        :accessories="unlockedHatList"
                        :equipped-hat="pet.outfits?.hat || null"
                    />

                    <WardrobeEmotesTab
                        v-else-if="activeTab === 'emotes'"
                        v-model="draftEmote"
                        :emotes="unlockedEmoteList"
                        :equipped-emote="
                            pet.outfits?.emote || 'SymbolSparkleEmoji'
                        "
                    />

                    <WardrobeProfileTab
                        v-else-if="activeTab === 'profile'"
                        v-model:name="draftName"
                        v-model:bubble="draftBubble"
                        :is-saving="isSaving"
                        @save="handleSaveProfile"
                    />
                </div>

                <!-- Footer Action: Sticky Unified Equip Changes Button -->
                <div
                    v-if="activeTab !== 'profile'"
                    class="sticky -bottom-4 z-30 -mx-4 mt-auto flex items-center justify-end border-t border-border/70 bg-card/95 px-4 py-3.5 shadow-md backdrop-blur-md sm:-bottom-5 sm:-mx-5 sm:px-5"
                >
                    <Button
                        type="button"
                        class="gap-1.5 rounded-xl px-5 text-xs font-black shadow-md transition-all"
                        :class="
                            hasOutfitChanges
                                ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                                : 'bg-muted text-muted-foreground'
                        "
                        :disabled="isSaving || !hasOutfitChanges"
                        @click="handleSaveOutfit"
                    >
                        <Check class="size-3.5" />
                        <span>
                            {{
                                hasOutfitChanges
                                    ? $t('xpet.wardrobe.save_changes_btn')
                                    : $t('xpet.wardrobe.no_changes_btn')
                            }}
                        </span>
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
