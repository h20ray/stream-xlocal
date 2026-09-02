<script setup lang="ts">
import { Users, Radio } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import XPet from '@/components/xpet/XPet.vue';
import type { XPetData } from '@/composables/xpet/useXPet';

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

async function fetchGarden() {
    isLoading.value = true;

    errorMessage.value = null;

    try {
        const res = await fetch('/api/v1/xpet/garden', {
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
    } catch {
        errorMessage.value = t('xpet.garden.fetch_error');
    } finally {
        isLoading.value = false;
    }
}

onMounted(() => {
    fetchGarden();
});
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- Top Banner: Garden Intro -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-card/60 p-4"
        >
            <div class="flex items-center gap-2.5">
                <div
                    class="flex size-9 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-500"
                >
                    <Users class="size-5" />
                </div>
                <div>
                    <h4 class="text-sm font-extrabold text-foreground">
                        {{ $t('xpet.garden.title') }}
                    </h4>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('xpet.garden.subtitle') }}
                    </p>
                </div>
            </div>

            <div
                class="flex items-center gap-2 rounded-2xl border border-border bg-muted/40 px-3 py-1.5 text-xs font-bold text-foreground"
            >
                <Radio class="size-3.5 animate-pulse text-emerald-500" />
                {{ gardenPets.length }}
                {{ $t('xpet.garden.listeners_tuning_in') }}
            </div>
        </div>

        <!-- Garden Grid -->
        <div class="max-h-96 overflow-y-auto pr-1">
            <!-- Error Banner -->
            <div
                v-if="errorMessage"
                class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
            >
                {{ errorMessage }}
            </div>

            <div v-if="isLoading" class="flex h-48 items-center justify-center">
                <div
                    class="size-8 animate-spin rounded-full border-2 border-primary border-t-transparent"
                />
            </div>

            <div
                v-else-if="!errorMessage"
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
            >
                <div
                    v-for="gp in gardenPets"
                    :key="gp.id"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border bg-card/50 p-4 transition-all hover:border-border hover:bg-card/80 hover:shadow-md"
                    :class="{
                        'border-primary/60 ring-1 ring-primary/30':
                            gp.is_current_user,
                        'border-border/60': !gp.is_current_user,
                    }"
                >
                    <!-- Listener Header -->
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-black text-foreground">
                                {{ gp.listener_name }}
                            </span>
                            <span
                                v-if="gp.is_current_user"
                                class="ml-1.5 rounded-full bg-primary/20 px-2 py-0.5 text-[10px] font-extrabold text-primary"
                            >
                                {{ $t('xpet.garden.you') }}
                            </span>
                            <p
                                class="text-[10px] font-semibold text-muted-foreground"
                            >
                                {{ gp.honor_title }}
                            </p>
                        </div>

                        <div
                            class="flex items-center gap-1 rounded-xl bg-amber-500/10 px-2 py-0.5 text-[10px] font-bold text-amber-500"
                        >
                            <span>🔥 {{ gp.current_streak }}d</span>
                        </div>
                    </div>

                    <!-- Live Pet Sprite -->
                    <div class="relative my-2 flex items-center justify-center">
                        <XPet
                            :skin="gp.outfits.skin || 'Cat'"
                            :hat="gp.outfits.hat"
                            :emote="gp.outfits.emote"
                            :size="120"
                            :bob="true"
                            :interactive="true"
                        />
                    </div>

                    <!-- Bottom Identity & Speech Bubble -->
                    <div
                        class="rounded-2xl border border-border/60 bg-muted/30 p-2.5 text-center"
                    >
                        <div class="text-[11px] font-extrabold text-foreground">
                            {{ gp.pet_name }}
                            <span class="font-normal text-muted-foreground"
                                >(Lv. {{ gp.level }})</span
                            >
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
