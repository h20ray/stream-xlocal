<script setup lang="ts">
import { Check } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import { useXPet } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { updateOutfit, updateCustomBubble, rename } = useXPet();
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

function getEmoteLabel(e: { name: string; displayName?: string }): string {
    return e.displayName || e.name.replace('Emoji', '');
}
</script>

<template>
    <div class="grid grid-cols-1 gap-6 md:grid-cols-12">
        <!-- Left: Live Fitting Room Avatar -->
        <div
            class="flex flex-col items-center justify-center rounded-3xl border border-border bg-card/50 p-6 md:col-span-5"
        >
            <div class="relative flex items-center justify-center">
                <!-- Glowing Backdrop -->
                <div
                    class="pointer-events-none absolute size-48 rounded-full opacity-30 blur-2xl"
                    :style="{
                        backgroundColor:
                            QUALITY_COLORS[
                                findSkin(draftSkin)?.rarity || 'common'
                            ] || '#0D9488',
                    }"
                />
                <XPet
                    :skin="draftSkin"
                    :hat="draftHat"
                    :emote="draftEmote"
                    :size="170"
                    :bob="true"
                    :interactive="true"
                />
            </div>

            <!-- Pet Identity Info -->
            <div class="mt-4 text-center">
                <h4 class="text-base font-black text-foreground">
                    {{ draftName }}
                </h4>
                <p class="text-xs font-semibold text-primary">
                    {{ pet.honor_title }}
                </p>
            </div>

            <!-- Fitting Room Actions -->
            <div class="mt-6 flex w-full gap-2">
                <Button
                    type="button"
                    class="w-full rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    :disabled="isSaving"
                    @click="handleSaveOutfit"
                >
                    <Check class="mr-1.5 size-4" />
                    {{ $t('xpet.wardrobe.save_outfit') }}
                </Button>
            </div>
        </div>

        <!-- Right: Wardrobe Selector Tabs -->
        <div
            class="flex flex-col rounded-3xl border border-border bg-card/50 p-5 md:col-span-7"
        >
            <!-- Sub Navigation -->
            <div
                class="flex items-center gap-1.5 rounded-2xl border border-border bg-muted/40 p-1"
            >
                <button
                    type="button"
                    class="flex-1 rounded-xl py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeTab === 'skins'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'skins'"
                >
                    {{ $t('xpet.wardrobe.skins_tab') }} ({{
                        unlockedSkinList.length
                    }})
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeTab === 'hats'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'hats'"
                >
                    {{ $t('xpet.wardrobe.hats_tab') }} ({{
                        unlockedHatList.length
                    }})
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeTab === 'emotes'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'emotes'"
                >
                    {{ $t('xpet.wardrobe.emotes_tab') }} ({{
                        unlockedEmoteList.length
                    }})
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeTab === 'profile'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'profile'"
                >
                    {{ $t('xpet.wardrobe.profile_tab') }}
                </button>
            </div>

            <!-- Tab Content: Skins -->
            <div
                v-if="activeTab === 'skins'"
                class="mt-4 max-h-72 overflow-y-auto pr-1"
            >
                <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
                    <button
                        v-for="s in unlockedSkinList"
                        :key="s.name"
                        type="button"
                        class="group relative flex flex-col items-center rounded-2xl border p-2 text-center transition-all"
                        :class="
                            draftSkin === s.name
                                ? 'border-primary bg-primary/10 shadow-xs'
                                : 'border-border/60 bg-muted/20 hover:border-border hover:bg-muted/40'
                        "
                        @click="draftSkin = s.name"
                    >
                        <img
                            :src="`/images/xpet/skins/${s.name}/left.png`"
                            class="size-12 object-contain transition-transform group-hover:scale-105"
                            alt=""
                        />
                        <span
                            class="mt-1 line-clamp-1 text-[11px] font-bold text-foreground"
                        >
                            {{ s.displayName }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Tab Content: Hats -->
            <div
                v-else-if="activeTab === 'hats'"
                class="mt-4 max-h-72 overflow-y-auto pr-1"
            >
                <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
                    <!-- None Button -->
                    <button
                        type="button"
                        class="flex flex-col items-center justify-center rounded-2xl border p-2 text-center transition-all"
                        :class="
                            draftHat === null
                                ? 'border-primary bg-primary/10 shadow-xs'
                                : 'border-border/60 bg-muted/20 hover:border-border hover:bg-muted/40'
                        "
                        @click="draftHat = null"
                    >
                        <div
                            class="flex size-12 items-center justify-center text-xs font-bold text-muted-foreground"
                        >
                            {{ $t('xpet.wardrobe.none') }}
                        </div>
                        <span
                            class="mt-1 text-[11px] font-bold text-foreground"
                        >
                            {{ $t('xpet.wardrobe.none') }}
                        </span>
                    </button>

                    <button
                        v-for="h in unlockedHatList"
                        :key="h.name"
                        type="button"
                        class="group relative flex flex-col items-center rounded-2xl border p-2 text-center transition-all"
                        :class="
                            draftHat === h.name
                                ? 'border-primary bg-primary/10 shadow-xs'
                                : 'border-border/60 bg-muted/20 hover:border-border hover:bg-muted/40'
                        "
                        @click="draftHat = h.name"
                    >
                        <img
                            :src="`/images/xpet/hats/${h.name}.png`"
                            class="size-12 object-contain transition-transform group-hover:scale-105"
                            alt=""
                        />
                        <span
                            class="mt-1 line-clamp-1 text-[11px] font-bold text-foreground"
                        >
                            {{ h.displayName || h.name }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Tab Content: Emotes -->
            <div
                v-else-if="activeTab === 'emotes'"
                class="mt-4 max-h-72 overflow-y-auto pr-1"
            >
                <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
                    <button
                        v-for="e in unlockedEmoteList"
                        :key="e.name"
                        type="button"
                        class="group relative flex flex-col items-center rounded-2xl border p-2 text-center transition-all"
                        :class="
                            draftEmote === e.name
                                ? 'border-primary bg-primary/10 shadow-xs'
                                : 'border-border/60 bg-muted/20 hover:border-border hover:bg-muted/40'
                        "
                        @click="draftEmote = e.name"
                    >
                        <img
                            :src="`/images/xpet/emotes/${e.name}.png`"
                            class="size-12 object-contain transition-transform group-hover:scale-105"
                            alt=""
                        />
                        <span
                            class="mt-1 line-clamp-1 text-[11px] font-bold text-foreground"
                        >
                            {{ getEmoteLabel(e) }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Error Banner -->
            <div
                v-if="errorMessage"
                class="mt-4 rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
            >
                {{ errorMessage }}
            </div>

            <!-- Tab Content: Profile & Custom Bubble -->
            <div v-else-if="activeTab === 'profile'" class="mt-4 space-y-4">
                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-foreground">{{
                        $t('xpet.wardrobe.name_label')
                    }}</Label>
                    <Input
                        v-model="draftName"
                        type="text"
                        maxlength="50"
                        class="rounded-2xl"
                        :placeholder="$t('xpet.wardrobe.name_placeholder')"
                    />
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-foreground">{{
                        $t('xpet.wardrobe.bubble_label')
                    }}</Label>
                    <Input
                        v-model="draftBubble"
                        type="text"
                        maxlength="35"
                        class="rounded-2xl"
                        :placeholder="$t('xpet.wardrobe.bubble_placeholder')"
                    />
                    <p class="text-[11px] text-muted-foreground">
                        {{ $t('xpet.wardrobe.bubble_hint') }}
                    </p>
                </div>

                <Button
                    type="button"
                    class="w-full rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    :disabled="isSaving"
                    @click="handleSaveProfile"
                >
                    <Check class="mr-1.5 size-4" />
                    {{ $t('xpet.wardrobe.save_profile') }}
                </Button>
            </div>
        </div>
    </div>
</template>
