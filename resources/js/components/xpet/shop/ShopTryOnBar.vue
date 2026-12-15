<script setup lang="ts">
import { Coins, Eye, Lock, RotateCcw, ShoppingBag } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import XPetStagePedestal from '@/components/xpet/XPetStagePedestal.vue';

export interface ShopCatalogItem {
    type: 'accessory' | 'emote';
    name: string;
    displayName: string;
    rarity: string;
    price: number;
    minStreak: number;
    isOwned: boolean;
    isLocked: boolean;
    isSoldOut: boolean;
    canAfford: boolean;
    stock: number;
    qualityColor: string;
    imageUrl: string;
}

defineProps<{
    skin: string;
    hat: string | null;
    emote: string | null;
    previewItem: ShopCatalogItem | null;
    buyingKey: string | null;
}>();

const emit = defineEmits<{
    (e: 'reset'): void;
    (e: 'buy', item: ShopCatalogItem): void;
}>();
</script>

<template>
    <div
        class="sticky top-0 z-20 flex flex-col items-center gap-2.5 rounded-2xl border border-white/12 bg-gradient-to-r from-slate-950/95 via-card/95 to-teal-950/50 px-3.5 py-2.5 shadow-lg backdrop-blur-md sm:flex-row sm:justify-between"
    >
        <div class="flex items-center gap-3">
            <XPetStagePedestal
                :skin="skin"
                :hat="hat"
                :emote="emote"
                :size="64"
                :rarity="previewItem?.rarity || 'common'"
                :animated="true"
            />
            <div class="min-w-0 text-left">
                <div
                    class="flex items-center gap-1.5 text-[10px] font-black tracking-wider text-teal-400 uppercase"
                >
                    <Eye class="size-3" />
                    <span>{{ $t('xpet.shop.try_on_title') }}</span>
                </div>
                <p class="mt-0.5 truncate text-sm font-black text-foreground">
                    {{
                        previewItem
                            ? previewItem.displayName
                            : $t('xpet.shop.try_on_hint')
                    }}
                </p>
                <div
                    v-if="previewItem"
                    class="mt-1 flex flex-wrap items-center gap-1.5"
                >
                    <span
                        v-if="previewItem.type === 'accessory'"
                        class="rounded-full border px-2 py-0.5 text-[9px] font-black uppercase"
                        :style="{
                            color: previewItem.qualityColor,
                            borderColor: `${previewItem.qualityColor}40`,
                            backgroundColor: `${previewItem.qualityColor}15`,
                        }"
                    >
                        {{ $t(`xpet.dex.rarity_${previewItem.rarity}`) }}
                    </span>
                    <span
                        v-if="!previewItem.isOwned"
                        class="inline-flex items-center gap-1 text-[11px] font-black text-amber-300"
                    >
                        <Coins class="size-3 text-amber-400" />
                        {{ previewItem.price }}
                    </span>
                </div>
            </div>
        </div>

        <div v-if="previewItem" class="flex shrink-0 items-center gap-2">
            <Button
                type="button"
                size="sm"
                variant="ghost"
                class="h-8 rounded-xl px-2.5 text-xs font-bold hover:bg-white/10"
                @click="emit('reset')"
            >
                <RotateCcw class="mr-1 size-3.5" />
                {{ $t('xpet.shop.reset_preview') }}
            </Button>
            <Button
                v-if="!previewItem.isOwned"
                type="button"
                size="sm"
                class="h-8 gap-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 px-3.5 text-xs font-extrabold text-white shadow-[0_0_14px_rgba(245,158,11,0.3)] hover:from-amber-400 hover:to-orange-400"
                :disabled="
                    previewItem.isLocked ||
                    previewItem.isSoldOut ||
                    !previewItem.canAfford ||
                    buyingKey !== null
                "
                @click="emit('buy', previewItem)"
            >
                <Lock v-if="previewItem.isLocked" class="size-3.5" />
                <ShoppingBag v-else class="size-3.5" />
                <span>
                    {{
                        previewItem.isSoldOut
                            ? $t('xpet.shop.sold_out')
                            : buyingKey === previewItem.name
                              ? $t('xpet.shop.buying')
                              : $t('xpet.shop.buy')
                    }}
                </span>
            </Button>
        </div>
    </div>
</template>
