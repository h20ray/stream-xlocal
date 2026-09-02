<script setup lang="ts">
import { Lock, Coins } from '@lucide/vue';
import { computed } from 'vue';

export interface GachaTier {
    key: string;
    labelKey: string;
    requiredStageRank: number;
    closedAsset: string;
    color: string;
    defaultPrice: number;
    defaultRefund: number;
}

const props = defineProps<{
    tier: GachaTier;
    price: number;
    basePrice?: number;
    isUnlocked: boolean;
    canAfford: boolean;
    isRolling?: boolean;
}>();

const emit = defineEmits<{
    (e: 'open', tier: GachaTier): void;
}>();

const isOnSale = computed(
    () =>
        props.isUnlocked &&
        props.basePrice !== undefined &&
        props.basePrice > 0 &&
        props.price < props.basePrice,
);

function handleClick() {
    if (props.isUnlocked && !props.isRolling) {
        emit('open', props.tier);
    }
}
</script>

<template>
    <button
        type="button"
        class="group relative flex w-full cursor-pointer flex-col items-center justify-between overflow-hidden rounded-2xl border p-3.5 text-left shadow-2xs transition-all duration-200 select-none"
        :class="[
            isUnlocked
                ? 'bg-card/70 hover:-translate-y-1 hover:border-foreground/20 hover:bg-card/95 hover:shadow-lg active:scale-[0.98]'
                : 'cursor-not-allowed border-dashed border-border/60 bg-muted/20 opacity-60',
        ]"
        :style="{
            borderColor: isUnlocked ? `${tier.color}45` : undefined,
            backgroundColor: isUnlocked ? `${tier.color}0c` : undefined,
        }"
        :disabled="!isUnlocked"
        @click="handleClick"
    >
        <!-- Ambient Color Radial Aura -->
        <div
            v-if="isUnlocked"
            class="pointer-events-none absolute -top-8 -right-8 size-20 rounded-full opacity-20 blur-xl transition-all group-hover:scale-150"
            :style="{ backgroundColor: tier.color }"
        />

        <!-- Top Header: Rarity Badge (When Unlocked) OR Centered Lock Badge (When Locked) -->
        <div
            class="relative z-10 mb-1 flex w-full items-center"
            :class="isUnlocked ? 'justify-start' : 'justify-center'"
        >
            <span
                v-if="isUnlocked"
                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-black tracking-wider uppercase shadow-2xs"
                :style="{
                    color: tier.color,
                    borderColor: `${tier.color}50`,
                    backgroundColor: `${tier.color}18`,
                }"
            >
                {{ $t(tier.labelKey) }}
            </span>

            <div
                v-else
                class="inline-flex items-center gap-1.5 rounded-full border border-border/50 bg-muted/50 px-2.5 py-0.5 text-[10px] font-bold text-muted-foreground shadow-2xs"
            >
                <Lock class="size-3" />
                <span>{{ $t('xpet.gacha.stage_locked') }}</span>
            </div>
        </div>

        <!-- Center: 2.5D Drawer Box Visual -->
        <div
            class="relative z-10 my-2.5 flex min-h-[95px] w-full items-center justify-center sm:min-h-[110px]"
        >
            <img
                :src="tier.closedAsset"
                class="size-20 object-contain drop-shadow-md transition-transform duration-300 sm:size-24"
                :class="[
                    isUnlocked
                        ? 'group-hover:scale-110 group-hover:rotate-1'
                        : 'opacity-40 contrast-125 grayscale',
                ]"
                alt=""
                loading="lazy"
            />
        </div>

        <!-- Bottom: Price Bar (Unlocked) OR Balance Spacer (Locked) -->
        <div
            v-if="isUnlocked"
            class="relative z-10 flex w-full items-center justify-between border-t border-border/40 pt-2 text-xs"
        >
            <span class="text-[11px] font-semibold text-muted-foreground">
                <span
                    v-if="isOnSale"
                    class="rounded-full border border-emerald-500/25 bg-emerald-500/10 px-1.5 py-px text-[9px] font-black tracking-wider text-emerald-600 uppercase dark:text-emerald-400"
                >
                    {{ $t('xpet.gacha.sale_tag') }}
                </span>
                <span v-else>{{ $t('xpet.gacha.cost_label') }}</span>
            </span>

            <div class="flex items-center gap-1 font-black text-foreground">
                <span
                    v-if="isOnSale"
                    class="text-[10px] font-semibold text-muted-foreground line-through"
                >
                    {{ basePrice }}
                </span>
                <Coins class="size-3.5 text-amber-500" />
                <span>{{ price }}</span>
            </div>
        </div>

        <div
            v-else
            class="relative z-10 flex h-[27px] w-full items-center justify-center border-t border-transparent pt-2"
        />
    </button>
</template>
