<script setup lang="ts">
import { CheckCircle2, Clock, Gift, Sparkles } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import MilestoneChestNode from '@/components/xpet/milestones/MilestoneChestNode.vue';
import {
    buildFallbackMilestones,
    calculateTrackFillPercent,
    findAlmostThereNudge,
} from '@/components/xpet/milestones/milestoneHelpers';
import {
    safeConfetti,
    useCeremonyTimers,
} from '@/composables/xpet/useCeremonyEffects';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetDailyMilestone, XPetData } from '@/composables/xpet/useXPet';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'claimed'): void;
}>();

const { t } = useI18n();
const { claimDailyQuest } = useXPetShared();
const { playChestOpen, playCoin, playLevelUp } = useXPetSfx();

const { schedule, clearTimers } = useCeremonyTimers();

const claimingTier = ref<string | null>(null);
const claimToast = ref<{ coins: number; exp: number } | null>(null);
const errorMessage = ref<string | null>(null);
let isUnmounted = false;
let toastTimer: ReturnType<typeof setTimeout> | null = null;

const listenedSeconds = computed(
    () =>
        props.pet.daily_quest?.progress_seconds ??
        props.pet.daily_quest?.listened_today_seconds ??
        0,
);

const milestones = computed<XPetDailyMilestone[]>(() => {
    const backendMilestones = props.pet.daily_quest?.milestones;

    if (backendMilestones && backendMilestones.length > 0) {
        return backendMilestones;
    }

    return buildFallbackMilestones(
        props.pet.daily_quest,
        listenedSeconds.value,
    );
});

const maxTargetSeconds = computed(() => {
    const last = milestones.value[milestones.value.length - 1];

    return Math.max(1, last?.target_seconds ?? 1200);
});

const trackFillPercent = computed(() =>
    calculateTrackFillPercent(milestones.value, listenedSeconds.value),
);

const claimableCount = computed(
    () => milestones.value.filter((m) => m.can_claim).length,
);

const allClaimed = computed(
    () =>
        milestones.value.length > 0 &&
        milestones.value.every((m) => m.is_claimed),
);

const almostThereNudge = computed(() =>
    findAlmostThereNudge(milestones.value, listenedSeconds.value),
);

const listenedMinutes = computed(() => Math.floor(listenedSeconds.value / 60));
const totalMinutes = computed(() => Math.round(maxTargetSeconds.value / 60));

function tierLabel(tier: string): string {
    const key = `xpet.milestones.tier_${tier}`;
    const translated = t(key);

    return translated !== key ? translated : tier;
}

function fireChestConfetti() {
    safeConfetti({
        particleCount: 45,
        spread: 60,
        origin: { y: 0.35 },
        zIndex: 99999,
        colors: ['#F59E0B', '#10B981', '#FBBF24', '#34D399', '#FFFFFF'],
    });
}

async function handleClaim(milestone: XPetDailyMilestone) {
    if (!milestone.can_claim || claimingTier.value !== null) {
        return;
    }

    errorMessage.value = null;
    claimingTier.value = milestone.tier;

    try {
        const res = await claimDailyQuest(milestone.tier);

        if (isUnmounted) {
            return;
        }

        if (res.success) {
            playChestOpen();
            schedule(() => {
                if (!isUnmounted) {
                    playCoin();
                }
            }, 140);

            if (res.leveled_up) {
                schedule(() => {
                    if (!isUnmounted) {
                        playLevelUp();
                    }
                }, 350);
            }

            fireChestConfetti();

            claimToast.value = {
                coins: res.coins_gained ?? milestone.reward_coins,
                exp: res.exp_gained ?? milestone.reward_exp,
            };

            if (toastTimer) {
                clearTimeout(toastTimer);
            }

            toastTimer = schedule(() => {
                if (!isUnmounted) {
                    claimToast.value = null;
                }
            }, 3200);

            emit('claimed');
        } else {
            errorMessage.value =
                res.message || t('xpet.milestones.error_claim_failed');
        }
    } catch (e: unknown) {
        if (!isUnmounted) {
            errorMessage.value =
                e instanceof Error
                    ? e.message
                    : t('xpet.milestones.error_claim_failed');
        }
    } finally {
        if (!isUnmounted) {
            claimingTier.value = null;
        }
    }
}

onBeforeUnmount(() => {
    isUnmounted = true;
    clearTimers();
});
</script>

<template>
    <div
        class="relative shrink-0 border-b border-border/70 bg-gradient-to-r from-muted/35 via-primary/[0.04] to-amber-500/[0.05] px-4 py-2.5 sm:px-6"
    >
        <!-- Floating Claim Toast -->
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 -translate-y-2 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 -translate-y-2 scale-95"
        >
            <div
                v-if="claimToast"
                role="status"
                aria-live="polite"
                class="pointer-events-none absolute top-2 right-4 z-30 flex items-center gap-2 rounded-full border border-emerald-500/40 bg-emerald-500 px-3 py-1 text-[11px] font-black text-white shadow-lg sm:right-6"
            >
                <Sparkles class="size-3.5" />
                <span>
                    {{
                        $t('xpet.milestones.claimed_toast', {
                            coins: claimToast.coins,
                            exp: claimToast.exp,
                        })
                    }}
                </span>
            </div>
        </Transition>

        <!-- Error Feedback -->
        <p
            v-if="errorMessage"
            role="alert"
            class="mb-2 rounded-xl border border-destructive/30 bg-destructive/10 px-3 py-1.5 text-[11px] font-bold text-destructive"
        >
            {{ errorMessage }}
        </p>

        <!-- Header Strip: Track Title + Minutes + Zeigarnik Nudge -->
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span
                    class="inline-flex items-center gap-1 text-[11px] font-black tracking-tight text-foreground"
                >
                    <Gift class="size-3.5 text-amber-500" />
                    {{ $t('xpet.milestones.title') }}
                </span>
                <span
                    class="inline-flex items-center gap-1 rounded-full bg-background/80 px-2 py-0.5 text-[10px] font-bold text-muted-foreground ring-1 ring-border/60"
                >
                    <Clock class="size-2.5" />
                    {{
                        $t('xpet.milestones.minutes_progress', {
                            current: listenedMinutes,
                            target: totalMinutes,
                        })
                    }}
                </span>
            </div>

            <div class="flex items-center gap-1.5">
                <span
                    v-if="claimableCount > 0"
                    class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-black text-amber-600 ring-1 ring-amber-500/30 motion-safe:animate-pulse dark:text-amber-400"
                >
                    <Sparkles class="size-3" />
                    {{
                        $t('xpet.milestones.ready_to_claim', {
                            count: claimableCount,
                        })
                    }}
                </span>
                <span
                    v-else-if="almostThereNudge"
                    class="inline-flex items-center gap-1 rounded-full bg-primary/15 px-2.5 py-0.5 text-[10px] font-extrabold text-primary ring-1 ring-primary/25"
                >
                    <Sparkles class="size-3" />
                    {{
                        $t('xpet.milestones.almost_there', {
                            minutes: almostThereNudge.minutesLeft,
                            coins: almostThereNudge.coins,
                        })
                    }}
                </span>
                <span
                    v-else-if="allClaimed"
                    class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400"
                >
                    <CheckCircle2 class="size-3" />
                    {{ $t('xpet.milestones.all_claimed') }}
                </span>
            </div>
        </div>

        <!-- Continuous Track + 3 Clickable Chest Nodes -->
        <div class="relative flex items-center">
            <!-- Base Track Line -->
            <div
                role="progressbar"
                :aria-valuenow="trackFillPercent"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="$t('xpet.milestones.title')"
                class="pointer-events-none absolute top-1/2 right-8 left-8 h-2.5 -translate-y-1/2 overflow-hidden rounded-full bg-background/80 ring-1 ring-white/10"
            >
                <div
                    class="h-full rounded-full bg-gradient-to-r from-teal-400 via-emerald-400 to-amber-400 shadow-[0_0_10px_rgba(45,212,191,0.5)] transition-all duration-700 ease-out"
                    :style="{ width: `${trackFillPercent}%` }"
                />
            </div>

            <!-- 3 Chest Checkpoint Nodes -->
            <div class="relative z-10 grid w-full grid-cols-3 gap-2">
                <MilestoneChestNode
                    v-for="milestone in milestones"
                    :key="milestone.tier"
                    :milestone="milestone"
                    :label="tierLabel(milestone.tier)"
                    :is-claiming="claimingTier === milestone.tier"
                    :is-any-claiming="claimingTier !== null"
                    @claim="handleClaim"
                />
            </div>
        </div>
    </div>
</template>
