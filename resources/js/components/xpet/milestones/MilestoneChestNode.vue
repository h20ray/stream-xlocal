<script setup lang="ts">
import { CheckCircle2, Coins, Gift, Loader2, Lock } from '@lucide/vue';
import { formatMinutes } from '@/components/xpet/milestones/milestoneHelpers';
import type { XPetDailyMilestone } from '@/composables/xpet/useXPet';

defineProps<{
    milestone: XPetDailyMilestone;
    label: string;
    isClaiming: boolean;
    isAnyClaiming: boolean;
}>();

const emit = defineEmits<{
    (e: 'claim', milestone: XPetDailyMilestone): void;
}>();
</script>

<template>
    <button
        type="button"
        class="group flex items-center justify-between gap-2 rounded-2xl border px-2.5 py-1.5 text-left transition-all duration-200"
        :class="[
            milestone.can_claim
                ? 'cursor-pointer border-amber-400/80 bg-gradient-to-r from-amber-500/20 via-amber-400/15 to-emerald-500/15 shadow-md ring-2 ring-amber-400/35 hover:-translate-y-0.5 hover:shadow-lg active:scale-95'
                : milestone.is_claimed
                  ? 'cursor-default border-emerald-500/30 bg-emerald-500/10'
                  : 'cursor-default border-border/70 bg-card/85 opacity-85',
        ]"
        :disabled="!milestone.can_claim || isAnyClaiming"
        @click="emit('claim', milestone)"
    >
        <div class="flex min-w-0 items-center gap-2">
            <!-- Chest Status Icon -->
            <div
                class="flex size-7 shrink-0 items-center justify-center rounded-xl transition-transform"
                :class="[
                    milestone.can_claim
                        ? 'bg-amber-500 text-white shadow-sm motion-safe:animate-bounce'
                        : milestone.is_claimed
                          ? 'bg-emerald-500/20 text-emerald-600 dark:text-emerald-400'
                          : 'bg-muted text-muted-foreground',
                ]"
            >
                <CheckCircle2 v-if="milestone.is_claimed" class="size-4" />
                <Gift v-else-if="milestone.can_claim" class="size-4" />
                <Lock v-else class="size-3.5" />
            </div>

            <!-- Tier Name + Time Target -->
            <div class="min-w-0">
                <div
                    class="truncate text-[11px] leading-tight font-extrabold text-foreground"
                >
                    {{ label }}
                </div>
                <div
                    class="text-[10px] leading-tight font-semibold text-muted-foreground"
                >
                    {{
                        $t('xpet.milestones.minute_short', {
                            minutes: formatMinutes(milestone.target_seconds),
                        })
                    }}
                </div>
            </div>
        </div>

        <!-- Right Reward Pill -->
        <div class="shrink-0 text-right">
            <span
                v-if="milestone.can_claim"
                class="inline-flex items-center gap-0.5 rounded-lg bg-amber-500 px-1.5 py-0.5 text-[10px] font-black text-white shadow-2xs"
            >
                <Loader2 v-if="isClaiming" class="size-3 animate-spin" />
                <template v-else>
                    {{ $t('xpet.milestones.claim_short') }}
                </template>
            </span>
            <span
                v-else-if="milestone.is_claimed"
                class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400"
            >
                {{ $t('xpet.milestones.claimed_short') }}
            </span>
            <span
                v-else
                class="inline-flex items-center gap-0.5 text-[10px] font-extrabold text-amber-600 dark:text-amber-400"
            >
                <Coins class="size-3" />
                +{{ milestone.reward_coins }}
            </span>
        </div>
    </button>
</template>
