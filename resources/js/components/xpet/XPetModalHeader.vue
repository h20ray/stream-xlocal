<script setup lang="ts">
import {
    Coins,
    Crown,
    Flame,
    Heart,
    Moon,
    Smile,
    Sparkles,
    Volume2,
    VolumeX,
    Zap,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const FLAME_ASSETS: Record<number, string> = {
    1: '/images/xpet/milestones/3_normal_Streak_Light_Level_1.png',
    2: '/images/xpet/milestones/10_normal_Streak_Light_Level_2.png',
    3: '/images/xpet/milestones/30_normal_Streak_Light_Level_3.png',
    4: '/images/xpet/milestones/100_normal_Streak_Light_Level_4.png',
    5: '/images/xpet/milestones/200_normal_Streak_Light_Level_5.png',
};

const props = defineProps<{
    pet: XPetData;
}>();

const { isMuted, toggleMute } = useXPetSfx();

const displayedCoins = ref(props.pet.coins ?? 0);
const coinPopping = ref(false);
let coinRafId: number | null = null;
let coinPopTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.pet.coins,
    (newVal) => {
        const target = newVal ?? 0;
        const start = displayedCoins.value;

        if (target === start) {
            displayedCoins.value = target;

            return;
        }

        if (coinRafId !== null) {
            cancelAnimationFrame(coinRafId);
            coinRafId = null;
        }

        const reducedMotion =
            typeof window !== 'undefined' &&
            Boolean(
                window.matchMedia?.('(prefers-reduced-motion: reduce)')
                    ?.matches,
            );

        if (reducedMotion) {
            displayedCoins.value = target;

            return;
        }

        coinPopping.value = true;

        if (coinPopTimer) {
            clearTimeout(coinPopTimer);
        }

        coinPopTimer = setTimeout(() => {
            coinPopping.value = false;
            coinPopTimer = null;
        }, 420);

        const duration = 520;
        const startTime = performance.now();

        const step = (now: number) => {
            const elapsed = now - startTime;
            const t = Math.min(1, elapsed / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            displayedCoins.value = Math.round(start + (target - start) * eased);

            if (t < 1) {
                coinRafId = requestAnimationFrame(step);
            } else {
                displayedCoins.value = target;
                coinRafId = null;
            }
        };

        coinRafId = requestAnimationFrame(step);
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (coinRafId !== null) {
        cancelAnimationFrame(coinRafId);
    }

    if (coinPopTimer) {
        clearTimeout(coinPopTimer);
    }
});

const xpPercent = computed(() => {
    const next = Math.max(1, props.pet.exp_next_level || 100);
    const current = Math.max(0, props.pet.exp_current_level || 0);

    if (
        typeof props.pet.level_progress_percentage === 'number' &&
        current > 0
    ) {
        return Math.max(0, Math.min(100, props.pet.level_progress_percentage));
    }

    return Math.max(0, Math.min(100, Math.round((current / next) * 100)));
});

const stageColor = computed(
    () =>
        QUALITY_COLORS[(props.pet.stage || 'common').toLowerCase()] ||
        '#0D9488',
);

const flameTier = computed(() =>
    Math.max(0, Math.min(5, props.pet.flame_tier ?? 0)),
);

const flameAssetUrl = computed(() => FLAME_ASSETS[flameTier.value] ?? null);

const flameBadgeClass = computed(() => {
    const classes: Record<number, string> = {
        0: 'border-border/60 bg-muted/60 text-muted-foreground',
        1: 'border-amber-500/30 bg-amber-500/15 text-amber-600 dark:text-amber-400',
        2: 'border-orange-500/35 bg-orange-500/15 text-orange-600 dark:text-orange-400',
        3: 'border-rose-500/40 bg-rose-500/15 text-rose-600 dark:text-rose-400 shadow-xs',
        4: 'border-fuchsia-500/45 bg-fuchsia-500/15 text-fuchsia-600 dark:text-fuchsia-400 shadow-sm',
        5: 'border-amber-400/60 bg-gradient-to-r from-amber-500/20 via-rose-500/20 to-violet-500/20 text-amber-500 shadow-md',
    };

    return classes[flameTier.value] ?? classes[0];
});

const petMood = computed(() =>
    typeof props.pet.mood === 'number' ? props.pet.mood : 80,
);

const moodState = computed<'ecstatic' | 'happy' | 'sleepy'>(() => {
    if (petMood.value >= 85) {
        return 'ecstatic';
    }

    if (petMood.value >= 50) {
        return 'happy';
    }

    return 'sleepy';
});

const moodBadgeClass = computed(() => {
    if (moodState.value === 'ecstatic') {
        return 'border-pink-500/30 bg-pink-500/15 text-pink-600 dark:text-pink-400';
    }

    if (moodState.value === 'happy') {
        return 'border-emerald-500/30 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400';
    }

    return 'border-indigo-500/30 bg-indigo-500/15 text-indigo-600 dark:text-indigo-400';
});

const evolutionProgress = computed(() => props.pet.evolution_progress ?? null);
</script>

<template>
    <DialogHeader
        class="relative shrink-0 overflow-hidden border-b border-white/10 bg-gradient-to-r from-teal-500/[0.10] via-card to-amber-500/[0.08] px-4 py-3 pr-12 sm:px-6 sm:py-3.5 sm:pr-14"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <!-- Left: Live Pet Portrait + Identity + XP Bar + Streak/Mood/Evo Pills -->
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <div
                    class="relative flex size-12 shrink-0 items-center justify-center rounded-2xl border bg-background/70 shadow-inner backdrop-blur-sm"
                    :style="{
                        borderColor: `color-mix(in srgb, ${stageColor} 45%, transparent)`,
                        boxShadow: `0 0 18px color-mix(in srgb, ${stageColor} 22%, transparent)`,
                    }"
                >
                    <XPet
                        :skin="pet.outfits?.skin || 'Cat'"
                        :hat="pet.outfits?.hat || null"
                        :emote="null"
                        :size="42"
                        :bob="false"
                        :interactive="false"
                    />
                    <span
                        class="absolute -right-1.5 -bottom-1 rounded-full border border-white/20 bg-gradient-to-r from-teal-500 to-emerald-500 px-1.5 py-px text-[9px] font-black text-white shadow-sm"
                    >
                        {{ pet.level }}
                    </span>
                </div>

                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <DialogTitle
                            class="truncate text-sm font-black tracking-tight text-foreground sm:text-base"
                        >
                            {{ pet.pet_name }}
                        </DialogTitle>

                        <span
                            class="rounded-full bg-primary/15 px-2 py-0.5 text-[10px] font-black text-primary"
                        >
                            {{
                                $t('xpet.hud.level_badge', {
                                    level: pet.level,
                                })
                            }}
                        </span>

                        <span
                            class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-black transition-all"
                            :class="flameBadgeClass"
                        >
                            <img
                                v-if="flameAssetUrl"
                                :src="flameAssetUrl"
                                class="size-3.5 object-contain"
                                alt=""
                            />
                            <Flame v-else class="size-3" />
                            <span>
                                {{
                                    $t('xpet.hud.streak_days', {
                                        days: pet.current_streak,
                                    })
                                }}
                            </span>
                        </span>

                        <span
                            class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold"
                            :class="moodBadgeClass"
                        >
                            <Heart
                                v-if="moodState === 'ecstatic'"
                                class="size-2.5 fill-current"
                            />
                            <Smile
                                v-else-if="moodState === 'happy'"
                                class="size-2.5"
                            />
                            <Moon v-else class="size-2.5" />
                            <span>
                                {{ $t(`xpet.hud.mood_${moodState}`) }}
                            </span>
                        </span>

                        <span
                            v-if="
                                evolutionProgress &&
                                !evolutionProgress.is_max_stage &&
                                evolutionProgress.current_chance > 0
                            "
                            class="inline-flex items-center gap-1 rounded-full border border-violet-500/40 bg-violet-500/15 px-2 py-0.5 text-[10px] font-black text-violet-600 shadow-2xs dark:text-violet-300"
                        >
                            <Zap class="size-2.5 motion-safe:animate-pulse" />
                            <span>
                                {{
                                    $t('xpet.hud.evolution_aura_chance', {
                                        chance: Math.round(
                                            evolutionProgress.current_chance,
                                        ),
                                    })
                                }}
                            </span>
                        </span>
                        <span
                            v-else-if="
                                evolutionProgress &&
                                !evolutionProgress.is_max_stage &&
                                evolutionProgress.days_until_window > 0
                            "
                            class="hidden items-center gap-1 rounded-full border border-border/70 bg-muted/60 px-2 py-0.5 text-[10px] font-bold text-muted-foreground sm:inline-flex"
                        >
                            <Sparkles class="size-2.5" />
                            <span>
                                {{
                                    $t('xpet.hud.evolution_in_days', {
                                        days: evolutionProgress.days_until_window,
                                    })
                                }}
                            </span>
                        </span>
                        <span
                            v-else-if="evolutionProgress?.is_max_stage"
                            class="hidden items-center gap-1 rounded-full border border-amber-500/40 bg-amber-500/15 px-2 py-0.5 text-[10px] font-black text-amber-600 sm:inline-flex dark:text-amber-400"
                        >
                            <Crown class="size-2.5" />
                            <span>{{ $t('xpet.hud.evolution_max') }}</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <DialogDescription
                            class="truncate text-[11px] font-semibold text-muted-foreground"
                        >
                            {{ pet.honor_title }}
                        </DialogDescription>

                        <div
                            class="flex max-w-[220px] min-w-[130px] flex-1 items-center gap-1.5"
                        >
                            <div
                                class="h-2 flex-1 overflow-hidden rounded-full bg-muted ring-1 ring-border/60"
                            >
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-primary via-teal-400 to-emerald-400 shadow-[0_0_8px_rgba(13,148,136,0.45)] duration-700 ease-out motion-safe:transition-all"
                                    :style="{ width: `${xpPercent}%` }"
                                />
                            </div>
                            <span
                                class="shrink-0 text-[10px] font-bold text-muted-foreground tabular-nums"
                            >
                                {{
                                    $t('xpet.hud.xp_ratio', {
                                        current: pet.exp_current_level,
                                        next: pet.exp_next_level,
                                    })
                                }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right HUD: Animated Coin Wallet + SFX Mute Toggle -->
            <div class="flex shrink-0 items-center gap-2">
                <div
                    class="flex items-center gap-1.5 rounded-2xl border border-amber-500/35 bg-amber-500/10 px-3 py-1.5 text-xs shadow-xs duration-300 motion-safe:transition-transform"
                    :class="
                        coinPopping
                            ? 'scale-110 ring-2 ring-amber-400/50'
                            : 'scale-100'
                    "
                >
                    <Coins class="size-4 text-amber-500" />
                    <span class="font-black text-foreground tabular-nums">
                        {{ displayedCoins.toLocaleString() }}
                    </span>
                </div>

                <button
                    type="button"
                    class="flex size-8 cursor-pointer items-center justify-center rounded-xl border border-border/70 bg-background/80 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    :aria-label="
                        isMuted
                            ? $t('xpet.hud.sfx_unmute')
                            : $t('xpet.hud.sfx_mute')
                    "
                    :title="
                        isMuted
                            ? $t('xpet.hud.sfx_unmute')
                            : $t('xpet.hud.sfx_mute')
                    "
                    @click="toggleMute"
                >
                    <VolumeX v-if="isMuted" class="size-4" />
                    <Volume2 v-else class="size-4 text-primary" />
                </button>
            </div>
        </div>
    </DialogHeader>
</template>
