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
        class="group relative flex cursor-pointer flex-col items-center justify-between rounded-3xl border bg-card/60 p-3 text-center transition-all hover:-translate-y-0.5 hover:bg-card/90"
        :class="isPreviewed ? 'border-primary ring-2 ring-primary/35' : ''"
        :style="{
            borderColor: isPreviewed ? undefined : `${item.qualityColor}35`,
        }"
        @click="emit('preview', item)"
        @keydown.enter.self.prevent="emit('preview', item)"
        @keydown.space.self.prevent="emit('preview', item)"
    >
        <span
            v-if="item.isSoldOut"
            class="absolute top-2 right-2 rounded-full bg-destructive/15 px-1.5 py-0.5 text-[9px] font-black text-destructive"
        >
            {{ $t('xpet.shop.sold_out') }}
        </span>
        <span
            v-else-if="item.stock > 0"
            class="absolute top-2 right-2 rounded-full bg-amber-500/15 px-1.5 py-0.5 text-[9px] font-black text-amber-600 dark:text-amber-400"
        >
            {{ $t('xpet.shop.stock_left', { count: item.stock }) }}
        </span>

        <div class="relative flex size-14 items-center justify-center py-1">
            <img
                :src="item.imageUrl"
                class="size-12 object-contain transition-transform group-hover:scale-110"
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
                class="mt-1 inline-flex items-center justify-center gap-1 rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-600 dark:text-amber-400"
            >
                <Flame class="size-2.5" />
                <span>
                    {{ $t('xpet.shop.streak_lock', { days: item.minStreak }) }}
                </span>
            </div>
            <div
                v-else-if="!item.isOwned"
                class="mt-1 flex items-center justify-center gap-1 text-[11px] font-black text-foreground"
            >
                <Coins class="size-3 text-amber-500" />
                <span>{{ item.price }}</span>
            </div>
        </div>

        <div class="mt-2.5 w-full" @click.stop>
            <Button
                v-if="item.isOwned"
                type="button"
                size="sm"
                disabled
                variant="secondary"
                class="h-7 w-full gap-1 rounded-xl text-[11px] font-bold opacity-75"
            >
                <Check class="size-3" />
                <span>{{ $t('xpet.shop.owned') }}</span>
            </Button>
            <Button
                v-else
                type="button"
                size="sm"
                class="h-7 w-full gap-1 rounded-xl text-[11px] font-extrabold shadow-xs"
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
