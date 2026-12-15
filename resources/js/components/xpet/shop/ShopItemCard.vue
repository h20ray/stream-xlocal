<script setup lang="ts">
import { Check, Coins, Flame, Lock, ShoppingBag } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { ShopCatalogItem } from '@/components/xpet/shop/ShopTryOnBar.vue';

defineProps<{
    item: ShopCatalogItem;
    isPreviewed: boolean;
    isBuying: boolean;
    isAnyBuying?: boolean;
}>();

const emit = defineEmits<{
    (e: 'preview', item: ShopCatalogItem): void;
    (e: 'buy', item: ShopCatalogItem): void;
}>();
</script>

<template>
    <div
        role="button"
        tabindex="0"
        :aria-pressed="isPreviewed"
        :aria-label="item.displayName"
        class="group relative flex cursor-pointer flex-col items-center justify-between overflow-hidden rounded-2xl border bg-gradient-to-b from-card/90 to-slate-950/75 p-3 text-center transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg"
        :class="
            isPreviewed
                ? 'border-teal-400 ring-2 ring-teal-400/40'
                : 'hover:border-white/25'
        "
        :style="{
            borderColor: isPreviewed
                ? undefined
                : `color-mix(in srgb, ${item.qualityColor} 32%, transparent)`,
        }"
        @click="emit('preview', item)"
        @keydown.enter.self.prevent="emit('preview', item)"
        @keydown.space.self.prevent="emit('preview', item)"
    >
        <!-- Top Rarity Accent Sheen -->
        <div
            class="pointer-events-none absolute inset-x-0 top-0 h-1 opacity-80"
            :style="{ backgroundColor: item.qualityColor }"
        />

        <!-- Rarity Dot -->
        <span
            class="absolute top-2.5 left-2.5 size-2 rounded-full"
            :style="{
                backgroundColor: item.qualityColor,
                boxShadow: `0 0 8px ${item.qualityColor}`,
            }"
        />

        <span
            v-if="item.isSoldOut"
            class="absolute top-2 right-2 rounded-full bg-destructive/20 px-1.5 py-0.5 text-[9px] font-black text-destructive"
        >
            {{ $t('xpet.shop.sold_out') }}
        </span>
        <span
            v-else-if="item.stock > 0"
            class="absolute top-2 right-2 rounded-full bg-amber-500/20 px-1.5 py-0.5 text-[9px] font-black text-amber-300"
        >
            {{ $t('xpet.shop.stock_left', { count: item.stock }) }}
        </span>

        <div
            class="relative mt-1 flex size-14 items-center justify-center py-1"
        >
            <img
                :src="item.imageUrl"
                class="size-12 object-contain drop-shadow-sm transition-transform duration-200 group-hover:scale-110"
                :class="{ 'opacity-45 grayscale': item.isSoldOut }"
                alt=""
                loading="lazy"
            />
        </div>

        <div class="mt-1.5 w-full">
            <div class="truncate text-xs font-extrabold text-foreground">
                {{ item.displayName }}
            </div>
            <div
                v-if="item.isLocked"
                class="mt-1 inline-flex items-center justify-center gap-1 rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-300"
            >
                <Flame class="size-2.5" />
                <span>
                    {{ $t('xpet.shop.streak_lock', { days: item.minStreak }) }}
                </span>
            </div>
            <div
                v-else-if="!item.isOwned"
                class="mt-1 flex items-center justify-center gap-1 text-[11px] font-black text-amber-300"
            >
                <Coins class="size-3 text-amber-400" />
                <span class="tabular-nums">{{ item.price }}</span>
            </div>
        </div>

        <div class="mt-2.5 w-full" @click.stop>
            <Button
                v-if="item.isOwned"
                type="button"
                size="sm"
                disabled
                variant="secondary"
                class="h-7.5 w-full gap-1 rounded-xl border border-emerald-500/25 bg-emerald-500/12 text-[11px] font-extrabold text-emerald-300 opacity-90"
            >
                <Check class="size-3" />
                <span>{{ $t('xpet.shop.owned') }}</span>
            </Button>
            <Button
                v-else
                type="button"
                size="sm"
                class="h-7.5 w-full gap-1 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 text-[11px] font-extrabold text-white shadow-[0_2px_10px_rgba(245,158,11,0.25)] hover:from-amber-400 hover:to-orange-400"
                :disabled="
                    item.isLocked ||
                    item.isSoldOut ||
                    !item.canAfford ||
                    isBuying ||
                    isAnyBuying
                "
                @click="emit('buy', item)"
            >
                <Lock v-if="item.isLocked" class="size-3" />
                <ShoppingBag v-else class="size-3" />
                <span>
                    {{
                        item.isSoldOut
                            ? $t('xpet.shop.sold_out')
                            : isBuying
                              ? $t('xpet.shop.buying')
                              : $t('xpet.shop.buy')
                    }}
                </span>
            </Button>
        </div>
    </div>
</template>
