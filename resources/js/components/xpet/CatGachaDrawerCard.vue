<script setup lang="ts">
import { Coins, Info, Lock, Sparkles, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    QUALITY_COLORS,
    QUALITY_ORDER,
} from '@/components/xpet/data/constants';

export interface GachaTier {
    key: string;
    labelKey: string;
    requiredStageRank: number;
    requiredStageLabelKey: string;
    closedAsset: string;
    color: string;
    defaultPrice: number;
    defaultRefund: number;
}

const props = withDefaults(
    defineProps<{
        tier: GachaTier;
        price: number;
        basePrice?: number;
        isUnlocked: boolean;
        canAfford: boolean;
        isRolling?: boolean;
        pityCount?: number;
        pityThreshold?: number;
        weights?: Record<string, number> | null;
    }>(),
    {
        isRolling: false,
        pityCount: 0,
        pityThreshold: 0,
        weights: null,
    },
);

const emit = defineEmits<{
    (e: 'open', tier: GachaTier): void;
}>();

const showOdds = ref(false);

const isOnSale = computed(
    () =>
        props.isUnlocked &&
        props.basePrice !== undefined &&
        props.basePrice > 0 &&
        props.price < props.basePrice,
);

const hasPity = computed(
    () => props.isUnlocked && (props.pityThreshold ?? 0) > 0,
);

const pityPercent = computed(() => {
    if (!hasPity.value || !props.pityThreshold) {
        return 0;
    }

    return Math.min(
        100,
        Math.round(((props.pityCount ?? 0) / props.pityThreshold) * 100),
    );
});

const isNearPity = computed(
    () =>
        hasPity.value &&
        props.pityThreshold > 0 &&
        props.pityThreshold - (props.pityCount ?? 0) <= 2,
);

const formattedOdds = computed(() => {
    if (!props.weights) {
        return [];
    }

    const total = Object.values(props.weights).reduce(
        (sum, val) => sum + (Number(val) || 0),
        0,
    );

    if (total <= 0) {
        return [];
    }

    return QUALITY_ORDER.filter(
        (rarity) => (props.weights?.[rarity] ?? 0) > 0,
    ).map((rarity) => ({
        rarity,
        color: QUALITY_COLORS[rarity] || '#0D9488',
        percent:
            Math.round(((props.weights?.[rarity] ?? 0) / total) * 1000) / 10,
    }));
});

function handleClick() {
    if (showOdds.value) {
        showOdds.value = false;

        return;
    }

    if (props.isUnlocked && !props.isRolling) {
        emit('open', props.tier);
    }
}

function toggleOdds(event: MouseEvent) {
    event.stopPropagation();
    showOdds.value = !showOdds.value;
}
</script>

<template>
    <div
        class="group relative flex w-full flex-col overflow-hidden rounded-3xl border shadow-sm transition-all duration-200 select-none"
        :class="[
            isUnlocked
                ? 'bg-gradient-to-b from-card/95 to-slate-950/90 hover:-translate-y-1 hover:shadow-xl active:scale-[0.98]'
                : 'border-white/10 bg-slate-950/60 opacity-85',
        ]"
        :style="{
            borderColor: isUnlocked
                ? `color-mix(in srgb, ${tier.color} 42%, transparent)`
                : `color-mix(in srgb, ${tier.color} 20%, transparent)`,
            boxShadow: isUnlocked
                ? `0 8px 24px color-mix(in srgb, ${tier.color} 12%, transparent)`
                : undefined,
        }"
        @keydown.escape="showOdds = false"
    >
        <!-- Ambient Color Radial Aura -->
        <div
            class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full blur-2xl transition-all"
            :class="
                isUnlocked
                    ? 'opacity-25 group-hover:scale-150 group-hover:opacity-35'
                    : 'opacity-10'
            "
            :style="{ backgroundColor: tier.color }"
        />

        <!-- Info Button (Available for both unlocked & locked tiers) -->
        <button
            v-if="formattedOdds.length > 0"
            type="button"
            class="absolute top-3 right-3 z-20 flex size-6 shrink-0 cursor-pointer items-center justify-center rounded-full border border-white/15 bg-background/85 text-muted-foreground transition-colors hover:border-white/35 hover:text-foreground"
            :aria-label="$t('xpet.gacha.odds_title')"
            :aria-expanded="showOdds"
            :title="$t('xpet.gacha.odds_title')"
            @click="toggleOdds"
        >
            <Info class="size-3" />
        </button>

        <!-- Drop Odds Inline Overlay -->
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div
                v-if="showOdds && formattedOdds.length > 0"
                class="absolute inset-0 z-30 flex flex-col justify-between rounded-2xl bg-card/95 p-3 backdrop-blur-xs"
                @click.stop
            >
                <div class="flex items-center justify-between gap-1">
                    <span
                        class="text-[10px] font-black tracking-wider text-foreground uppercase"
                    >
                        {{ $t('xpet.gacha.odds_title') }}
                    </span>
                    <button
                        type="button"
                        class="cursor-pointer rounded-full p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                        :aria-label="$t('common.actions.close')"
                        @click.stop="showOdds = false"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>

                <div class="my-auto space-y-1.5 py-1">
                    <div
                        v-for="row in formattedOdds"
                        :key="row.rarity"
                        class="flex items-center justify-between text-[11px]"
                    >
                        <span class="flex items-center gap-1.5 font-bold">
                            <span
                                class="size-2 rounded-full"
                                :style="{ backgroundColor: row.color }"
                            />
                            <span class="text-foreground">
                                {{ $t(`xpet.gacha.rarity_${row.rarity}`) }}
                            </span>
                        </span>
                        <span class="font-black text-foreground tabular-nums">
                            {{ row.percent }}%
                        </span>
                    </div>
                </div>

                <p
                    v-if="hasPity"
                    class="border-t border-border/60 pt-1.5 text-[9px] leading-tight font-bold text-muted-foreground"
                >
                    {{
                        $t('xpet.gacha.pity_guarantee_hint', {
                            max: pityThreshold,
                            rarity: $t(tier.labelKey),
                        })
                    }}
                </p>
            </div>
        </Transition>

        <!-- Primary Clickable Card Body -->
        <button
            type="button"
            :disabled="!isUnlocked || isRolling"
            class="relative z-10 flex w-full flex-1 flex-col items-center justify-between p-3.5 text-left focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none focus-visible:ring-inset"
            :class="isUnlocked ? 'cursor-pointer' : 'cursor-not-allowed'"
            @click="handleClick"
        >
            <!-- Top Header: Rarity Badge (Unlocked) OR Clear Unlock Requirement Badge (Locked) -->
            <div
                class="mb-1 flex w-full items-center gap-1 pr-7"
                :class="isUnlocked ? 'justify-between' : 'justify-center'"
            >
                <template v-if="isUnlocked">
                    <span
                        class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-black tracking-wider uppercase shadow-2xs"
                        :style="{
                            color: tier.color,
                            borderColor: `${tier.color}50`,
                            backgroundColor: `${tier.color}18`,
                        }"
                    >
                        <Sparkles v-if="canAfford" class="size-2.5" />
                        {{ $t(tier.labelKey) }}
                    </span>
                </template>

                <div
                    v-else
                    class="inline-flex items-center gap-1 rounded-full border border-border/60 bg-muted/70 px-2 py-0.5 text-[10px] font-bold text-muted-foreground shadow-2xs"
                >
                    <Lock class="size-2.5 shrink-0" />
                    <span class="truncate">
                        {{
                            $t('xpet.gacha.unlock_at_stage', {
                                stage: $t(tier.requiredStageLabelKey),
                            })
                        }}
                    </span>
                </div>
            </div>

            <!-- Center: 2.5D Drawer Box Visual -->
            <div
                class="relative z-10 my-2 flex min-h-[88px] w-full items-center justify-center sm:min-h-[100px]"
            >
                <img
                    :src="tier.closedAsset"
                    class="size-20 object-contain drop-shadow-md transition-transform duration-300 sm:size-22"
                    :class="[
                        isUnlocked
                            ? 'group-hover:scale-110 group-hover:rotate-1'
                            : 'opacity-40 contrast-125 grayscale',
                    ]"
                    alt=""
                    loading="lazy"
                />
            </div>

            <!-- Visible Pity Progress Bar (Rare / Epic / Legendary) -->
            <div v-if="hasPity" class="relative z-10 mb-2 w-full space-y-1">
                <div
                    class="flex items-center justify-between text-[9px] font-extrabold"
                >
                    <span
                        :class="
                            isNearPity
                                ? 'text-amber-500'
                                : 'text-muted-foreground'
                        "
                    >
                        {{
                            $t('xpet.gacha.pity_progress', {
                                current: pityCount,
                                max: pityThreshold,
                            })
                        }}
                    </span>
                    <span class="uppercase" :style="{ color: tier.color }">
                        {{ $t(tier.labelKey) }}+
                    </span>
                </div>
                <div
                    class="h-1.5 w-full overflow-hidden rounded-full bg-muted/80 ring-1 ring-border/50"
                >
                    <div
                        class="h-full rounded-full transition-all duration-500"
                        :style="{
                            width: `${pityPercent}%`,
                            backgroundColor: tier.color,
                        }"
                    />
                </div>
            </div>

            <!-- Bottom: Price Bar (Always visible, dimmed when locked) -->
            <div
                class="relative z-10 flex w-full items-center justify-between border-t border-white/10 pt-2.5 text-xs"
            >
                <span class="text-[10px] font-bold text-muted-foreground">
                    <span
                        v-if="isOnSale"
                        class="rounded-full border border-emerald-500/25 bg-emerald-500/10 px-1.5 py-px text-[9px] font-black tracking-wider text-emerald-400 uppercase"
                    >
                        {{ $t('xpet.gacha.sale_tag') }}
                    </span>
                    <span v-else-if="isUnlocked">{{
                        $t('xpet.gacha.cost_label')
                    }}</span>
                    <span
                        v-else
                        class="uppercase"
                        :style="{ color: tier.color }"
                        >{{ $t(tier.labelKey) }}</span
                    >
                </span>

                <div
                    class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-black"
                    :class="
                        isUnlocked && canAfford
                            ? 'border-amber-400/40 bg-amber-500/15 text-amber-300'
                            : 'border-white/10 bg-white/5 text-muted-foreground'
                    "
                >
                    <span
                        v-if="isOnSale"
                        class="text-[10px] font-semibold text-muted-foreground line-through"
                    >
                        {{ basePrice }}
                    </span>
                    <Coins class="size-3 text-amber-400" />
                    <span class="tabular-nums">{{ price }}</span>
                </div>
            </div>
        </button>
    </div>
</template>
