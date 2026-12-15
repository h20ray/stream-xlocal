<script setup lang="ts">
import { Flame, Heart, Radio, RefreshCw, Sparkles, Users } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import XPetStagePedestal from '@/components/xpet/XPetStagePedestal.vue';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';
import { garden as xpetGardenRoute } from '@/routes/api/xpet';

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
const { playPat } = useXPetSfx();

defineProps<{ currentPet: XPetData }>();

const gardenPets = ref<GardenPet[]>([]);
const isLoading = ref(false);
const errorMessage = ref<string | null>(null);
const cheeredPetIds = ref<Record<number, boolean>>({});
const heartBursts = ref<Record<number, number>>({});
const cheerTimers = new Map<number, ReturnType<typeof setTimeout>>();

let abortController: AbortController | null = null;

const hasOnlySelf = computed(
    () =>
        gardenPets.value.length === 1 &&
        gardenPets.value[0]?.is_current_user === true,
);

async function fetchGarden() {
    abortController?.abort();
    const controller = new AbortController();
    abortController = controller;
    isLoading.value = true;
    errorMessage.value = null;

    try {
        const res = await fetch(xpetGardenRoute.url(), {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
        });
        const json = await res.json().catch(() => null);

        if (res.ok && json?.status && Array.isArray(json.data)) {
            gardenPets.value = json.data;

            return;
        }

        errorMessage.value = t('xpet.garden.fetch_error');
    } catch (e: unknown) {
        if (e instanceof DOMException && e.name === 'AbortError') {
            return;
        }

        errorMessage.value = t('xpet.garden.fetch_error');
    } finally {
        if (abortController === controller) {
            isLoading.value = false;
        }
    }
}

function handleCheerPet(petId: number) {
    playPat(1);
    cheeredPetIds.value = { ...cheeredPetIds.value, [petId]: true };
    heartBursts.value = {
        ...heartBursts.value,
        [petId]: (heartBursts.value[petId] || 0) + 1,
    };

    const existing = cheerTimers.get(petId);

    if (existing) {
        clearTimeout(existing);
    }

    const timer = setTimeout(() => {
        const nextCheered = { ...cheeredPetIds.value };
        delete nextCheered[petId];
        cheeredPetIds.value = nextCheered;

        const nextBursts = { ...heartBursts.value };
        delete nextBursts[petId];
        heartBursts.value = nextBursts;

        cheerTimers.delete(petId);
    }, 2200);

    cheerTimers.set(petId, timer);
}

onMounted(fetchGarden);

onBeforeUnmount(() => {
    abortController?.abort();
    abortController = null;
    cheerTimers.forEach((timer) => clearTimeout(timer));
    cheerTimers.clear();
});
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <div
                    class="flex size-7 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-500"
                >
                    <Users class="size-3.5" />
                </div>
                <div>
                    <span class="text-xs font-black text-foreground sm:text-sm">
                        {{ $t('xpet.garden.title') }}
                    </span>
                    <p class="text-[10px] font-semibold text-muted-foreground">
                        {{ $t('xpet.garden.tap_to_cheer_hint') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <div
                    class="flex items-center gap-1.5 rounded-xl border border-border/70 bg-muted/40 px-2.5 py-1 text-xs font-bold text-foreground"
                >
                    <Radio
                        class="size-3 text-emerald-500 motion-safe:animate-pulse"
                    />
                    <span>
                        {{ gardenPets.length }}
                        {{ $t('xpet.garden.listeners_tuning_in') }}
                    </span>
                </div>

                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    class="h-7.5 gap-1.5 rounded-xl px-2.5 text-[11px] font-bold"
                    :disabled="isLoading"
                    @click="fetchGarden"
                >
                    <RefreshCw
                        class="size-3"
                        :class="{ 'motion-safe:animate-spin': isLoading }"
                    />
                    <span>{{ $t('xpet.garden.refresh_btn') }}</span>
                </Button>
            </div>
        </div>

        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Ambient Garden Arena (Cozy Neon Lo-Fi Night Lounge) -->
        <div
            class="relative overflow-hidden rounded-3xl border border-emerald-400/25 bg-slate-950 p-4 shadow-[inset_0_0_60px_rgba(16,185,129,0.08)] sm:p-6"
        >
            <div
                class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-35 dark:hidden"
                style="
                    background-image: url('/images/xpet/sprites/BG_Light_Green.c26cdf95.jpg');
                "
            />
            <div
                class="pointer-events-none absolute inset-0 hidden bg-cover bg-center opacity-25 dark:block"
                style="
                    background-image: url('/images/xpet/sprites/BG_Dark_Green.d2dd8e3c.jpg');
                "
            />
            <!-- Moonlit Sky + Meadow Horizon Glow -->
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-b from-indigo-950/75 via-slate-950/45 to-emerald-950/65"
            />
            <div
                class="pointer-events-none absolute -top-12 right-10 size-36 rounded-full bg-teal-400/12 blur-3xl"
            />
            <div
                class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-emerald-950/70 to-transparent"
            />
            <!-- Twinkling Stars & Fireflies -->
            <span
                class="pointer-events-none absolute top-6 left-12 size-1 rounded-full bg-amber-200/80 motion-safe:animate-pulse"
            />
            <span
                class="pointer-events-none absolute top-14 left-1/3 size-1.5 rounded-full bg-teal-200/70 motion-safe:animate-pulse"
            />
            <span
                class="pointer-events-none absolute top-8 right-1/4 size-1 rounded-full bg-white/75 motion-safe:animate-pulse"
            />
            <span
                class="pointer-events-none absolute bottom-16 left-1/4 size-1.5 rounded-full bg-emerald-300/60 blur-[1px] motion-safe:animate-ping"
            />

            <div
                v-if="isLoading && gardenPets.length === 0"
                class="relative z-10 flex h-52 items-center justify-center"
            >
                <div
                    class="size-8 rounded-full border-2 border-primary border-t-transparent motion-safe:animate-spin"
                />
            </div>

            <!-- Empty State -->
            <div
                v-else-if="!errorMessage && gardenPets.length === 0"
                class="relative z-10 flex flex-col items-center justify-center py-8 text-center"
            >
                <XPetStagePedestal
                    :skin="currentPet.outfits?.skin || 'Cat'"
                    :hat="currentPet.outfits?.hat || null"
                    :emote="currentPet.outfits?.emote || null"
                    :size="112"
                    :rarity="currentPet.stage || 'common'"
                    :label="currentPet.pet_name"
                    :animated="true"
                />
                <h4 class="mt-3 text-sm font-black text-foreground">
                    {{ $t('xpet.garden.empty_title') }}
                </h4>
                <p
                    class="mt-1 max-w-xs text-xs font-medium text-muted-foreground"
                >
                    {{ $t('xpet.garden.empty_desc') }}
                </p>
                <Button
                    type="button"
                    size="sm"
                    variant="secondary"
                    class="mt-4 gap-1.5 rounded-xl px-4 text-xs font-extrabold"
                    @click="fetchGarden"
                >
                    <RefreshCw class="size-3.5" />
                    <span>{{ $t('xpet.garden.refresh_btn') }}</span>
                </Button>
            </div>

            <!-- Active Garden Grid (Organic Staggered Lounge Spots) -->
            <div v-else-if="!errorMessage" class="relative z-10 space-y-4">
                <div
                    class="grid grid-cols-1 gap-5 pb-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <button
                        v-for="(gp, index) in gardenPets"
                        :key="gp.id"
                        type="button"
                        class="group relative flex flex-col items-center justify-center rounded-3xl p-3 text-center transition-transform duration-200 hover:-translate-y-1.5 active:scale-95"
                        :class="index % 2 === 1 ? 'sm:translate-y-3' : ''"
                        @click="handleCheerPet(gp.id)"
                    >
                        <!-- Speech Bubble Reaction -->
                        <div
                            v-if="cheeredPetIds[gp.id]"
                            class="pointer-events-none absolute -top-1 z-30 flex animate-in items-center gap-1 rounded-2xl border border-rose-400/40 bg-background/95 px-2.5 py-1 text-[10px] font-black text-rose-500 shadow-md backdrop-blur-sm zoom-in-95 fade-in"
                        >
                            <Heart class="size-3 fill-rose-500 text-rose-500" />
                            <span>{{ $t('xpet.garden.cheer_reaction') }}</span>
                        </div>

                        <!-- Heart Burst Particles -->
                        <div
                            v-if="heartBursts[gp.id]"
                            :key="`${gp.id}-${heartBursts[gp.id]}`"
                            class="pointer-events-none absolute inset-x-0 top-6 z-30 flex justify-center gap-2"
                        >
                            <Heart
                                class="size-4 fill-rose-500 text-rose-500 opacity-90 motion-safe:animate-bounce"
                            />
                            <Sparkles
                                class="size-3.5 text-amber-400 motion-safe:animate-ping"
                            />
                            <Heart
                                class="size-3.5 fill-pink-400 text-pink-400 opacity-90 motion-safe:animate-bounce"
                            />
                        </div>

                        <div
                            class="transition-transform duration-200"
                            :class="
                                cheeredPetIds[gp.id] ? 'scale-105' : 'scale-100'
                            "
                        >
                            <XPetStagePedestal
                                :skin="gp.outfits?.skin || 'Cat'"
                                :hat="gp.outfits?.hat ?? null"
                                :emote="gp.outfits?.emote ?? null"
                                :size="108"
                                :rarity="gp.stage || 'common'"
                                :animated="true"
                                :interactive="false"
                            >
                                <template #pedestal>
                                    <div
                                        class="flex flex-wrap items-center justify-center gap-1 text-[11px] font-extrabold text-foreground"
                                    >
                                        <span class="truncate">{{
                                            gp.pet_name
                                        }}</span>
                                        <span
                                            class="font-semibold text-muted-foreground"
                                        >
                                            {{
                                                $t('xpet.garden.level_badge', {
                                                    level: gp.level,
                                                })
                                            }}
                                        </span>
                                        <span
                                            v-if="gp.is_current_user"
                                            class="rounded-full bg-primary/20 px-1.5 py-0.5 text-[8px] font-black text-primary"
                                        >
                                            {{ $t('xpet.garden.you') }}
                                        </span>
                                    </div>
                                    <div
                                        v-if="gp.current_streak > 0"
                                        class="mt-0.5 inline-flex items-center gap-0.5 text-[9px] font-bold text-amber-600 dark:text-amber-400"
                                    >
                                        <Flame class="size-2.5" />
                                        <span>
                                            {{
                                                $t('xpet.garden.streak_days', {
                                                    days: gp.current_streak,
                                                })
                                            }}
                                        </span>
                                    </div>
                                    <p
                                        v-if="gp.custom_bubble"
                                        class="mt-0.5 line-clamp-1 max-w-full text-[10px] text-muted-foreground italic"
                                    >
                                        "{{ gp.custom_bubble }}"
                                    </p>
                                </template>
                            </XPetStagePedestal>
                        </div>
                    </button>
                </div>

                <div
                    v-if="hasOnlySelf"
                    class="rounded-2xl border border-border/60 bg-background/75 px-4 py-2.5 text-center text-xs font-semibold text-muted-foreground backdrop-blur-sm"
                >
                    {{ $t('xpet.garden.solo_notice') }}
                </div>
            </div>
        </div>
    </div>
</template>
