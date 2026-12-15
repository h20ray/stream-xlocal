<script setup lang="ts">
import { Coins, Loader2, Recycle, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';

export interface GachaConfirmPayload {
    count: 1 | 5;
    autoSellDuplicates: boolean;
}

const props = withDefaults(
    defineProps<{
        open?: boolean;
        tier?: GachaTier | null;
        price?: number;
        currentCoins?: number;
        isRolling?: boolean;
        pityCount?: number;
        pityThreshold?: number;
        errorMessage?: string | null;
    }>(),
    {
        open: false,
        tier: null,
        price: 0,
        currentCoins: 0,
        isRolling: false,
        pityCount: 0,
        pityThreshold: 0,
        errorMessage: null,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm', payload: GachaConfirmPayload): void;
}>();

const pullCount = ref<1 | 5>(1);
const autoSellDuplicates = ref(false);

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            pullCount.value = 1;
        }
    },
);

const totalCost = computed(() => props.price * pullCount.value);
const canAfford = computed(() => props.currentCoins >= totalCost.value);
const canAffordFive = computed(() => props.currentCoins >= props.price * 5);

const activeColor = computed(() => {
    return (
        props.tier?.color ||
        QUALITY_COLORS[props.tier?.key || 'common'] ||
        '#0D9488'
    );
});

const hasPity = computed(() => (props.pityThreshold ?? 0) > 0);
const pullsUntilPity = computed(() =>
    Math.max(1, (props.pityThreshold ?? 0) - (props.pityCount ?? 0)),
);

function handleClose() {
    if (props.isRolling) {
        return;
    }

    emit('update:open', false);
}

function handleConfirm() {
    if (!canAfford.value || props.isRolling) {
        return;
    }

    emit('confirm', {
        count: pullCount.value,
        autoSellDuplicates: autoSellDuplicates.value,
    });
}
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            (val) => {
                if (!val) {
                    handleClose();
                }
            }
        "
    >
        <DialogContent
            :show-close-button="!isRolling"
            class="flex max-w-sm flex-col gap-0 overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl"
        >
            <!-- Rarity-Tinted Showcase Header -->
            <div
                class="relative flex flex-col items-center justify-center overflow-hidden px-6 pt-6 pb-5 text-center"
                :style="{ backgroundColor: `${activeColor}10` }"
            >
                <!-- Soft Ambient Radial Glow -->
                <div
                    class="pointer-events-none absolute size-44 rounded-full opacity-25 blur-3xl"
                    :style="{ backgroundColor: activeColor }"
                />

                <!-- Closed Box Image -->
                <img
                    :src="
                        tier?.closedAsset ||
                        '/images/xpet/ui/AdventDrawer_Closed-0.png'
                    "
                    class="relative z-10 size-22 animate-in object-contain drop-shadow-md duration-200 zoom-in-90 sm:size-24"
                    alt=""
                    loading="lazy"
                />

                <!-- Tier / Rarity Pill -->
                <span
                    class="relative z-10 mt-2.5 inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-black tracking-wider uppercase shadow-2xs"
                    :style="{
                        color: activeColor,
                        borderColor: `${activeColor}50`,
                        backgroundColor: `${activeColor}18`,
                    }"
                >
                    {{ $t(tier?.labelKey || 'xpet.gacha.rarity_common') }}
                </span>

                <!-- Title -->
                <DialogHeader class="relative z-10 mt-1.5 text-center">
                    <DialogTitle
                        class="text-sm font-black text-foreground sm:text-base"
                    >
                        {{ $t('xpet.gacha.adopt_title') }}
                    </DialogTitle>
                    <DialogDescription class="sr-only">
                        {{ $t('xpet.gacha.adopt_desc') }}
                    </DialogDescription>
                </DialogHeader>

                <!-- Pity Status Pill -->
                <div
                    v-if="hasPity && tier"
                    class="relative z-10 mt-2 inline-flex items-center gap-1 rounded-full border border-border/60 bg-background/85 px-2.5 py-0.5 text-[10px] font-bold text-muted-foreground"
                >
                    <Sparkles class="size-3" :style="{ color: activeColor }" />
                    <span>
                        {{
                            $t('xpet.gacha.pity_remaining', {
                                remaining: pullsUntilPity,
                                rarity: $t(tier.labelKey),
                            })
                        }}
                    </span>
                </div>
            </div>

            <!-- Options Body: 1x/5x Multi-Pull Selector + Auto-Recycle Toggle + Balance -->
            <div class="space-y-3.5 border-t border-border/60 px-6 py-4">
                <!-- 1x / 5x Selector -->
                <div class="space-y-1.5">
                    <div
                        class="flex items-center justify-between text-[11px] font-bold text-muted-foreground"
                    >
                        <span>{{ $t('xpet.gacha.pull_count_label') }}</span>
                        <span
                            class="inline-flex items-center gap-1 tabular-nums"
                        >
                            <Coins class="size-3 text-amber-500" />
                            {{
                                $t('xpet.gacha.balance_label', {
                                    coins: currentCoins.toLocaleString(),
                                })
                            }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border px-3 py-2 transition-all"
                            :class="
                                pullCount === 1
                                    ? 'border-primary bg-primary/10 text-foreground shadow-xs ring-1 ring-primary/30'
                                    : 'border-border/70 bg-muted/30 text-muted-foreground hover:bg-muted/60'
                            "
                            @click="pullCount = 1"
                        >
                            <span class="text-xs font-black">
                                {{ $t('xpet.gacha.pull_1x') }}
                            </span>
                            <span
                                class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-bold tabular-nums"
                            >
                                <Coins class="size-3 text-amber-500" />
                                {{ price }}
                            </span>
                        </button>

                        <button
                            type="button"
                            class="relative flex cursor-pointer flex-col items-center justify-center rounded-2xl border px-3 py-2 transition-all"
                            :class="[
                                pullCount === 5
                                    ? 'border-primary bg-primary/10 text-foreground shadow-xs ring-1 ring-primary/30'
                                    : 'border-border/70 bg-muted/30 text-muted-foreground hover:bg-muted/60',
                                !canAffordFive ? 'opacity-65' : '',
                            ]"
                            @click="pullCount = 5"
                        >
                            <span
                                class="absolute -top-2 right-2 rounded-full bg-amber-500 px-1.5 py-px text-[9px] font-black text-white uppercase shadow-2xs"
                            >
                                {{ $t('xpet.gacha.multi_badge') }}
                            </span>
                            <span class="text-xs font-black">
                                {{ $t('xpet.gacha.pull_5x') }}
                            </span>
                            <span
                                class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-bold tabular-nums"
                            >
                                <Coins class="size-3 text-amber-500" />
                                {{ price * 5 }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Auto-Recycle Duplicates Toggle -->
                <div
                    class="flex items-start gap-2.5 rounded-2xl border border-border/60 bg-muted/25 px-3 py-2.5"
                >
                    <Checkbox
                        id="xpet-auto-recycle-dupes"
                        :key="autoSellDuplicates ? 'auto-on' : 'auto-off'"
                        v-model:checked="autoSellDuplicates"
                        class="mt-0.5"
                    />
                    <Label
                        for="xpet-auto-recycle-dupes"
                        class="flex cursor-pointer flex-col gap-0.5 leading-snug"
                    >
                        <span
                            class="inline-flex items-center gap-1 text-xs font-bold text-foreground"
                        >
                            <Recycle class="size-3 text-amber-500" />
                            {{ $t('xpet.gacha.auto_recycle_label') }}
                        </span>
                        <span
                            class="text-[10px] font-medium text-muted-foreground"
                        >
                            {{ $t('xpet.gacha.auto_recycle_desc') }}
                        </span>
                    </Label>
                </div>

                <!-- Insufficient Coins Warning -->
                <p
                    v-if="!canAfford"
                    role="alert"
                    class="text-center text-[11px] font-bold text-destructive"
                >
                    {{
                        $t('xpet.gacha.insufficient_coins', {
                            needed: totalCost - currentCoins,
                        })
                    }}
                </p>

                <!-- Roll Error Message -->
                <p
                    v-if="errorMessage"
                    role="alert"
                    class="rounded-xl border border-destructive/30 bg-destructive/10 px-3 py-1.5 text-center text-[11px] font-bold text-destructive"
                >
                    {{ errorMessage }}
                </p>
            </div>

            <!-- Footer: Equal-width Action Buttons -->
            <DialogFooter
                class="grid grid-cols-2 gap-2.5 border-t border-border/60 bg-card px-6 py-4 sm:flex-none"
            >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="isRolling"
                    class="h-9.5 w-full rounded-xl text-xs font-bold"
                    @click="handleClose"
                >
                    {{ $t('common.cancel') }}
                </Button>

                <Button
                    type="button"
                    size="sm"
                    class="h-9.5 w-full gap-1.5 rounded-xl text-xs font-black shadow-sm"
                    :style="
                        canAfford
                            ? {
                                  backgroundColor: activeColor,
                                  color: '#ffffff',
                              }
                            : undefined
                    "
                    :disabled="isRolling || !canAfford"
                    @click="handleConfirm"
                >
                    <Loader2 v-if="isRolling" class="size-3.5 animate-spin" />
                    <Sparkles v-else class="size-3.5" />
                    <span>
                        {{
                            isRolling
                                ? $t('xpet.gacha.opening_box')
                                : $t('xpet.gacha.summon_cost', {
                                      count: pullCount,
                                      cost: totalCost,
                                  })
                        }}
                    </span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
