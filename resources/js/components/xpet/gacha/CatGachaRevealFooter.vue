<script setup lang="ts">
import { Coins, RefreshCw, Shirt } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { RevealSkinData } from '@/components/xpet/CatGachaRevealDialog.vue';

defineProps<{
    focusedItem: RevealSkinData;
    isMultiPull: boolean;
    isClaiming: boolean;
    isSelling: boolean;
    isRolling: boolean;
    canSummonAgain: boolean;
    pullCost: number;
    stageColor: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'sell'): void;
    (e: 'equip'): void;
    (e: 'summon-again'): void;
}>();
</script>

<template>
    <div
        class="relative z-20 flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-border/60 bg-card px-5 py-3.5"
    >
        <Button
            type="button"
            variant="ghost"
            size="sm"
            class="h-9 rounded-xl px-3 text-xs font-bold"
            @click="emit('close')"
        >
            {{ $t('common.actions.close') }}
        </Button>

        <div class="flex flex-wrap items-center gap-2">
            <Button
                v-if="
                    !isMultiPull &&
                    !focusedItem.is_new &&
                    !focusedItem.auto_sold
                "
                type="button"
                size="sm"
                :disabled="isSelling || isClaiming"
                class="h-9 rounded-xl bg-amber-500 px-3 text-xs font-black text-white shadow-xs hover:bg-amber-600"
                @click="emit('sell')"
            >
                <Coins class="mr-1 size-3.5" />
                {{
                    $t('xpet.gacha.recycle_duplicate', {
                        amount: focusedItem.refund_coins,
                    })
                }}
            </Button>

            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="isClaiming || isSelling"
                class="h-9 rounded-xl px-3 text-xs font-bold"
                @click="emit('equip')"
            >
                <Shirt class="mr-1 size-3.5" />
                {{ $t('xpet.gacha.equip_now') }}
            </Button>

            <Button
                type="button"
                size="sm"
                :disabled="!canSummonAgain"
                class="h-9 rounded-xl px-3.5 text-xs font-black text-white shadow-sm active:scale-95"
                :style="{
                    backgroundColor: canSummonAgain ? stageColor : undefined,
                }"
                @click="emit('summon-again')"
            >
                <RefreshCw
                    class="mr-1 size-3.5"
                    :class="isRolling ? 'animate-spin' : ''"
                />
                {{ $t('xpet.gacha.summon_again', { cost: pullCost }) }}
            </Button>
        </div>
    </div>
</template>
