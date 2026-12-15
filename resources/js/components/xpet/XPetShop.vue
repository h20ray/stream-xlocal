<script setup lang="ts">
import { Check, Shirt, ShoppingBag, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import ShopItemCard from '@/components/xpet/shop/ShopItemCard.vue';
import ShopToolbar from '@/components/xpet/shop/ShopToolbar.vue';
import ShopTryOnBar from '@/components/xpet/shop/ShopTryOnBar.vue';
import type { ShopCatalogItem } from '@/components/xpet/shop/ShopTryOnBar.vue';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const PAGE_SIZE = 24;
const RARITY_RANK: Record<string, number> = {
    common: 1,
    uncommon: 2,
    rare: 3,
    epic: 4,
    legendary: 5,
    special: 6,
};
const DEFAULT_PRICES: Record<string, number> = {
    common: 10,
    uncommon: 30,
    rare: 75,
    epic: 150,
    legendary: 300,
};

const { t } = useI18n();
const props = defineProps<{ pet: XPetData }>();
const emit = defineEmits<{ (e: 'updated'): void }>();

const { purchaseItem, updateOutfit } = useXPetShared();
const { accessories, emotes } = useXPetData();
const { playCoin, playEquip } = useXPetSfx();

const activeFilter = ref<'hats' | 'emotes'>('hats');
const searchQuery = ref('');
const selectedRarity = ref<string>('all');
const hideOwned = ref(false);
const sortBy = ref<'price_asc' | 'price_desc' | 'rarity_desc'>('price_asc');
const visibleCount = ref(PAGE_SIZE);

const previewItem = ref<ShopCatalogItem | null>(null);
const buyingKey = ref<string | null>(null);
const equippingKey = ref<string | null>(null);
const errorMessage = ref<string | null>(null);
const recentPurchase = ref<{
    type: 'accessory' | 'emote';
    key: string;
    displayName: string;
    equipped: boolean;
} | null>(null);

watch(activeFilter, () => {
    previewItem.value = null;
});

watch([activeFilter, searchQuery, selectedRarity, hideOwned, sortBy], () => {
    visibleCount.value = PAGE_SIZE;
});

const allShopItems = computed<ShopCatalogItem[]>(() => {
    const isHats = activeFilter.value === 'hats';
    const owned = new Set(
        isHats
            ? props.pet.unlocked_accessories || []
            : props.pet.unlocked_emotes || [],
    );
    const source = isHats ? accessories.value : emotes.value;

    return source.map((item) => {
        const rarity = isHats
            ? ((item as { rarity?: string }).rarity || 'common').toLowerCase()
            : 'common';
        const price =
            props.pet.item_prices?.[item.name] ??
            (isHats ? (DEFAULT_PRICES[rarity] ?? 10) : 20);
        const minStreak = props.pet.item_min_streaks?.[item.name] ?? 0;
        const stock = props.pet.item_stocks?.[item.name] ?? -1;

        return {
            type: isHats ? 'accessory' : 'emote',
            name: item.name,
            displayName: item.displayName || item.name,
            rarity,
            price,
            minStreak,
            isOwned: owned.has(item.name),
            isLocked: props.pet.current_streak < minStreak,
            isSoldOut: stock === 0,
            canAfford: props.pet.coins >= price,
            stock,
            qualityColor: isHats
                ? QUALITY_COLORS[rarity] || '#0D9488'
                : '#0D9488',
            imageUrl: `/images/xpet/${isHats ? 'hats' : 'emotes'}/${item.name}.png`,
        };
    });
});

const filteredItems = computed<ShopCatalogItem[]>(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const r = selectedRarity.value.toLowerCase();

    return allShopItems.value
        .filter((item) => {
            if (hideOwned.value && item.isOwned) {
                return false;
            }

            if (
                activeFilter.value === 'hats' &&
                r !== 'all' &&
                item.rarity !== r
            ) {
                return false;
            }

            if (
                q &&
                !item.displayName.toLowerCase().includes(q) &&
                !item.name.toLowerCase().includes(q)
            ) {
                return false;
            }

            return true;
        })
        .sort((a, b) => {
            if (sortBy.value === 'price_desc') {
                return b.price - a.price;
            }

            if (sortBy.value === 'rarity_desc') {
                return (
                    (RARITY_RANK[b.rarity] || 0) -
                        (RARITY_RANK[a.rarity] || 0) || b.price - a.price
                );
            }

            return a.price - b.price;
        });
});

const visibleItems = computed(() =>
    filteredItems.value.slice(0, visibleCount.value),
);
const remainingCount = computed(() =>
    Math.max(0, filteredItems.value.length - visibleCount.value),
);
const activePreviewItem = computed(() => {
    if (!previewItem.value) {
        return null;
    }

    return (
        allShopItems.value.find(
            (i) =>
                i.type === previewItem.value?.type &&
                i.name === previewItem.value?.name,
        ) || null
    );
});
const previewHat = computed(() =>
    previewItem.value?.type === 'accessory'
        ? previewItem.value.name
        : props.pet.outfits?.hat || null,
);
const previewEmote = computed(() =>
    previewItem.value?.type === 'emote'
        ? previewItem.value.name
        : props.pet.outfits?.emote || null,
);
const sortLabel = computed(() => {
    if (sortBy.value === 'price_desc') {
        return t('xpet.shop.sort_price_high');
    }

    if (sortBy.value === 'rarity_desc') {
        return t('xpet.shop.sort_rarity');
    }

    return t('xpet.shop.sort_price_low');
});

function cycleSort() {
    sortBy.value =
        sortBy.value === 'price_asc'
            ? 'price_desc'
            : sortBy.value === 'price_desc'
              ? 'rarity_desc'
              : 'price_asc';
}

async function handleBuy(item: ShopCatalogItem) {
    if (buyingKey.value !== null) {
        return;
    }

    if (item.isOwned || item.isLocked || item.isSoldOut || !item.canAfford) {
        return;
    }

    errorMessage.value = null;
    buyingKey.value = item.name;

    try {
        const res = await purchaseItem(item.type, item.name);

        if (res.success) {
            playCoin();
            recentPurchase.value = {
                type: item.type,
                key: item.name,
                displayName: item.displayName,
                equipped: false,
            };
            emit('updated');
        } else {
            errorMessage.value =
                res.message || t('xpet.shop.error_purchase_failed');
        }
    } catch (e: unknown) {
        errorMessage.value =
            e instanceof Error
                ? e.message
                : t('xpet.shop.error_purchase_failed');
    } finally {
        buyingKey.value = null;
    }
}

async function handleEquipPurchased() {
    const target = recentPurchase.value;

    if (!target) {
        return;
    }

    errorMessage.value = null;
    equippingKey.value = target.key;

    try {
        const ok = await updateOutfit({
            skin: props.pet.outfits?.skin || 'Cat',
            hat:
                target.type === 'accessory'
                    ? target.key
                    : props.pet.outfits?.hat || null,
            emote:
                target.type === 'emote'
                    ? target.key
                    : props.pet.outfits?.emote || null,
        });

        if (ok) {
            playEquip();

            if (
                recentPurchase.value?.key === target.key &&
                recentPurchase.value?.type === target.type
            ) {
                recentPurchase.value.equipped = true;
            }

            emit('updated');
        } else {
            errorMessage.value = t('xpet.wardrobe.error_save_failed');
        }
    } catch (e: unknown) {
        errorMessage.value =
            e instanceof Error
                ? e.message
                : t('xpet.wardrobe.error_save_failed');
    } finally {
        equippingKey.value = null;
    }
}
</script>

<template>
    <div class="flex flex-col gap-3.5">
        <ShopTryOnBar
            :skin="pet.outfits?.skin || 'Cat'"
            :hat="previewHat"
            :emote="previewEmote"
            :preview-item="activePreviewItem"
            :buying-key="buyingKey"
            @reset="previewItem = null"
            @buy="handleBuy"
        />

        <!-- Purchase Celebration Banner -->
        <div
            v-if="recentPurchase"
            role="status"
            aria-live="polite"
            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-2.5 text-xs shadow-xs"
        >
            <div
                class="flex items-center gap-2 font-extrabold text-emerald-700 dark:text-emerald-300"
            >
                <Sparkles
                    class="size-4 shrink-0 animate-pulse text-amber-500"
                />
                <span>{{
                    $t('xpet.shop.purchase_success', {
                        name: recentPurchase.displayName,
                    })
                }}</span>
            </div>
            <Button
                type="button"
                size="sm"
                class="h-7 gap-1 rounded-xl px-3 text-[11px] font-black"
                :variant="recentPurchase.equipped ? 'secondary' : 'default'"
                :disabled="
                    recentPurchase.equipped ||
                    equippingKey === recentPurchase.key
                "
                @click="handleEquipPurchased"
            >
                <Check v-if="recentPurchase.equipped" class="size-3" />
                <Shirt v-else class="size-3" />
                <span>{{
                    recentPurchase.equipped
                        ? $t('xpet.wardrobe.equipped')
                        : $t('xpet.shop.equip_now')
                }}</span>
            </Button>
        </div>

        <div
            v-if="errorMessage"
            role="alert"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <ShopToolbar
            v-model:active-filter="activeFilter"
            v-model:search-query="searchQuery"
            v-model:selected-rarity="selectedRarity"
            :hide-owned="hideOwned"
            :sort-label="sortLabel"
            @toggle-hide-owned="hideOwned = !hideOwned"
            @cycle-sort="cycleSort"
        />

        <div
            v-if="visibleItems.length === 0"
            class="flex flex-col items-center justify-center rounded-3xl border border-dashed border-border py-12 text-center"
        >
            <ShoppingBag class="size-8 text-muted-foreground/40" />
            <p class="mt-2 text-xs font-bold text-muted-foreground">
                {{ $t('xpet.shop.empty_results') }}
            </p>
        </div>

        <div
            v-else
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5"
        >
            <ShopItemCard
                v-for="item in visibleItems"
                :key="`${item.type}-${item.name}`"
                :item="item"
                :is-previewed="
                    activePreviewItem?.name === item.name &&
                    activePreviewItem?.type === item.type
                "
                :is-buying="buyingKey === item.name"
                :is-any-buying="buyingKey !== null"
                @preview="previewItem = $event"
                @buy="handleBuy"
            />
        </div>

        <div v-if="remainingCount > 0" class="flex justify-center pt-1">
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="rounded-2xl px-5 text-xs font-extrabold"
                @click="visibleCount += PAGE_SIZE"
            >
                {{ $t('xpet.shop.load_more', { count: remainingCount }) }}
            </Button>
        </div>
    </div>
</template>
