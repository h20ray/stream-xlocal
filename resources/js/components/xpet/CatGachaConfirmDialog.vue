<script setup lang="ts">
import { Loader2, Sparkles, Coins } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/components/ui/dialog';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        tier?: GachaTier | null;
        price?: number;
        currentCoins?: number;
        isRolling?: boolean;
    }>(),
    {
        open: false,
        tier: null,
        price: 0,
        currentCoins: 0,
        isRolling: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm'): void;
}>();

const canAfford = computed(() => props.currentCoins >= props.price);

const activeColor = computed(() => {
    return (
        props.tier?.color ||
        QUALITY_COLORS[props.tier?.key || 'common'] ||
        '#0D9488'
    );
});

function handleClose() {
    emit('update:open', false);
}

function handleConfirm() {
    emit('confirm');
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => emit('update:open', val)">
        <DialogContent
            class="flex max-w-xs flex-col gap-0 overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl"
        >
            <!-- Rarity-Tinted Showcase Header -->
            <div
                class="relative flex flex-col items-center justify-center overflow-hidden px-6 pt-7 pb-6 text-center"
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
                    class="relative z-10 size-24 animate-in object-contain drop-shadow-md duration-200 zoom-in-90 sm:size-28"
                    alt=""
                    loading="lazy"
                />

                <!-- Tier / Rarity Pill -->
                <span
                    class="relative z-10 mt-3 inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-black tracking-wider uppercase shadow-2xs"
                    :style="{
                        color: activeColor,
                        borderColor: `${activeColor}50`,
                        backgroundColor: `${activeColor}18`,
                    }"
                >
                    {{ $t(tier?.labelKey || 'xpet.gacha.rarity_common') }}
                </span>

                <!-- Title (Centered) -->
                <DialogHeader class="relative z-10 mt-2 text-center">
                    <DialogTitle
                        class="text-sm font-black text-foreground sm:text-base"
                    >
                        {{ $t('xpet.gacha.adopt_title') }}
                    </DialogTitle>
                    <DialogDescription class="sr-only">
                        {{ $t('xpet.gacha.adopt_desc') }}
                    </DialogDescription>
                </DialogHeader>

                <!-- Cost Badge (Centered) -->
                <div
                    class="relative z-10 mt-3 inline-flex items-center gap-1.5 rounded-full border border-border/70 bg-background/90 px-3 py-1 text-xs font-black shadow-2xs"
                >
                    <Coins class="size-3.5 text-amber-500" />
                    <span>{{ price }} {{ $t('xpet.coins') }}</span>
                </div>
            </div>

            <!-- Footer: Equal-width Centered Action Buttons with clean hairline divider -->
            <DialogFooter
                class="grid grid-cols-2 gap-2.5 border-t border-border/60 bg-card px-6 py-4 sm:flex-none"
            >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-9.5 w-full rounded-xl text-xs font-bold"
                    @click="handleClose"
                >
                    {{ $t('common.cancel') }}
                </Button>

                <Button
                    type="button"
                    size="sm"
                    class="h-9.5 w-full gap-1.5 rounded-xl text-xs font-black shadow-sm"
                    :style="{
                        backgroundColor: canAfford ? activeColor : undefined,
                        color: '#ffffff',
                    }"
                    :disabled="isRolling || !canAfford"
                    @click="handleConfirm"
                >
                    <Loader2 v-if="isRolling" class="size-3.5 animate-spin" />
                    <Sparkles v-else class="size-3.5" />
                    <span>{{
                        isRolling
                            ? $t('xpet.gacha.opening_box')
                            : $t('xpet.gacha.adopt_action')
                    }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
