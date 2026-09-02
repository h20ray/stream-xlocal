<script setup lang="ts">
import { Users, Radio } from '@lucide/vue';
import { onMounted, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    SPRITE_BASELINE_OFFSET,
    SPRITE_SOURCE_SIZE,
} from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import type { XPetData } from '@/composables/xpet/useXPet';

const GARDEN_PET_SIZE = 110;
const pedestalOverlapPx = Math.round(
    (GARDEN_PET_SIZE * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE + 4,
);

export interface GardenPet {
    id: number;
    user_id: number;
    is_current_user: boolean;
    listener_name: string;
    listener_full_name: string;
    pet_name: string;
    custom_bubble: string | null;
    stage: string;
    level: number;
    honor_title: string;
    flame_tier: number;
    current_streak: number;
    outfits: {
        skin: string;
        hat: string | null;
        emote: string | null;
    };
}

const { t } = useI18n();

defineProps<{
    currentPet: XPetData;
}>();

const gardenPets = ref<GardenPet[]>([]);
const isLoading = ref(false);
const errorMessage = ref<string | null>(null);
let abortController: AbortController | null = null;

async function fetchGarden() {
    if (abortController) {
        abortController.abort();
    }

    abortController = new AbortController();

    isLoading.value = true;
    errorMessage.value = null;

    try {
        const res = await fetch('/api/v1/xpet/garden', {
            signal: abortController.signal,
            headers: {
                Accept: 'application/json',
            },
        });

        if (res.ok) {
            const json = await res.json();

            if (json.status && Array.isArray(json.data)) {
                gardenPets.value = json.data;

                return;
            }
        }

        errorMessage.value = t('xpet.garden.fetch_error');
    } catch (e: any) {
        if (e?.name === 'AbortError') {
            return;
        }

        errorMessage.value = t('xpet.garden.fetch_error');
    } finally {
        isLoading.value = false;
    }
}

onMounted(() => {
    fetchGarden();
});

onBeforeUnmount(() => {
    if (abortController) {
        abortController.abort();
        abortController = null;
    }
});
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- Top Status Indicator -->
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <div
                    class="flex size-7 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-500"
                >
                    <Users class="size-3.5" />
                </div>
                <span class="text-xs font-black text-foreground sm:text-sm">
                    {{ $t('xpet.garden.title') }}
                </span>
            </div>

            <div
                class="flex items-center gap-1.5 rounded-xl border border-border/70 bg-muted/40 px-2.5 py-1 text-xs font-bold text-foreground"
            >
                <Radio class="size-3 animate-pulse text-emerald-500" />
                <span
                    >{{ gardenPets.length }}
                    {{ $t('xpet.garden.listeners_tuning_in') }}</span
                >
            </div>
        </div>

        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Loading State -->
        <div v-if="isLoading" class="flex h-48 items-center justify-center">
            <div
                class="size-8 animate-spin rounded-full border-2 border-primary border-t-transparent"
            />
        </div>

        <!-- Garden Grid (Borderless open garden environment) -->
        <div
            v-else-if="!errorMessage"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <div
                v-for="gp in gardenPets"
                :key="gp.id"
                class="group relative flex flex-col items-center justify-center p-3 transition-all hover:-translate-y-0.5"
            >
                <!-- Live Pet Stage & Attached Pedestal -->
                <div
                    class="relative flex flex-1 flex-col items-center justify-center"
                >
                    <!-- Live Pet Sprite (z-20) -->
                    <div
                        class="pointer-events-auto relative z-20 flex items-center justify-center"
                        :style="{
                            marginBottom: `-${pedestalOverlapPx}px`,
                        }"
                    >
                        <XPet
                            :skin="gp.outfits.skin || 'Cat'"
                            :hat="gp.outfits.hat"
                            :emote="gp.outfits.emote"
                            :size="GARDEN_PET_SIZE"
                            :bob="true"
                            :interactive="true"
                        />
                    </div>

                    <!-- Bottom Identity & Speech Bubble Pedestal (z-10) -->
                    <div
                        class="relative z-10 flex w-full max-w-[200px] min-w-[160px] flex-col items-center justify-center rounded-2xl px-3.5 py-2 text-center shadow-xs backdrop-blur-xs transition-all"
                        :class="[
                            gp.is_current_user
                                ? 'border border-primary/40 bg-primary/10'
                                : 'border border-border/50 bg-muted/40 group-hover:bg-muted/60',
                        ]"
                    >
                        <div
                            class="flex items-center justify-center gap-1.5 text-[11px] font-extrabold text-foreground"
                        >
                            <span>{{ gp.pet_name }}</span>
                            <span class="font-normal text-muted-foreground"
                                >(Lv. {{ gp.level }})</span
                            >
                            <span
                                v-if="gp.is_current_user"
                                class="py-0.2 rounded-full bg-primary/20 px-1.5 text-[8px] font-black text-primary"
                            >
                                {{ $t('xpet.garden.you') }}
                            </span>
                        </div>
                        <p
                            v-if="gp.custom_bubble"
                            class="mt-0.5 line-clamp-1 text-[10px] text-muted-foreground italic"
                        >
                            "{{ gp.custom_bubble }}"
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
