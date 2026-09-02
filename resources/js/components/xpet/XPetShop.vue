<script setup lang="ts">
import { Coins, Lock, Check, Crown, Sparkles, ShoppingBag } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import { useXPet } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { purchaseItem } = useXPet();
const { accessories, emotes } = useXPetData();

const activeFilter = ref<'hats' | 'emotes'>('hats');
const buyingKey = ref<string | null>(null);
const errorMessage = ref<string | null>(null);

function getAccessoryPrice(itemKey: string, rarity: string): number {
    if (props.pet.item_prices && props.pet.item_prices[itemKey]) {
        return props.pet.item_prices[itemKey];
    }

    return matchAccessoryPrice(rarity);
}

function matchAccessoryPrice(rarity: string): number {
    switch (rarity.toLowerCase()) {
        case 'legendary':
            return 300;
        case 'epic':
            return 150;
        case 'rare':
            return 75;
        case 'uncommon':
            return 30;
        default:
            return 10;
    }
}

function getAccessoryMinStreak(rarity: string): number {
    switch (rarity.toLowerCase()) {
        case 'legendary':
            return 50;
        case 'epic':
            return 30;
        case 'rare':
            return 15;
        case 'uncommon':
            return 5;
        default:
            return 0;
    }
}

const shopHatList = computed(() => {
    const owned = props.pet.unlocked_accessories || [];

    return accessories.value.map((a) => {
        const rarity = (a.rarity || 'common').toLowerCase();
        const price = getAccessoryPrice(a.name, rarity);
        const minStreak = getAccessoryMinStreak(rarity);
        const isOwned = owned.includes(a.name);
        const isLocked = props.pet.current_streak < minStreak;
        const canAfford = props.pet.coins >= price;
        const stock = props.pet.item_stocks?.[a.name] ?? -1;

        return {
            ...a,
            rarity,
            price,
            minStreak,
            isOwned,
            isLocked,
            canAfford,
            stock,
            qualityColor: QUALITY_COLORS[rarity] || '#0D9488',
        };
    });
});

const shopEmoteList = computed(() => {
    const owned = props.pet.unlocked_emotes || [];

    return emotes.value.map((e) => {
        const price = 20;
        const isOwned = owned.includes(e.name);
        const canAfford = props.pet.coins >= price;
        const stock = props.pet.item_stocks?.[e.name] ?? -1;

        return {
            ...e,
            price,
            isOwned,
            canAfford,
            stock,
        };
    });
});

async function handleBuy(type: 'accessory' | 'emote', itemKey: string) {
    errorMessage.value = null;
    buyingKey.value = itemKey;

    try {
        const res = await purchaseItem(type, itemKey);

        if (res.success) {
            emit('updated');
        } else {
            errorMessage.value =
                res.message || t('xpet.shop.error_purchase_failed');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.shop.error_purchase_failed');
    } finally {
        buyingKey.value = null;
    }
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- Category Filters -->
        <div class="flex items-center justify-between gap-3">
            <div
                class="flex items-center gap-1 rounded-2xl border border-border bg-muted/40 p-1"
            >
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeFilter === 'hats'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeFilter = 'hats'"
                >
                    <Crown class="size-3.5" />
                    <span>{{ $t('xpet.shop.hats_tab') }}</span>
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeFilter === 'emotes'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeFilter = 'emotes'"
                >
                    <Sparkles class="size-3.5" />
                    <span>{{ $t('xpet.shop.emotes_tab') }}</span>
                </button>
            </div>
        </div>

        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Shop Hats Grid -->
        <div
            v-if="activeFilter === 'hats'"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5"
        >
            <div
                v-for="item in shopHatList"
                :key="item.name"
                class="flex flex-col items-center justify-between rounded-3xl border bg-card/60 p-3.5 text-center transition-all hover:border-border hover:bg-card/90"
                :style="{ borderColor: `${item.qualityColor}30` }"
            >
                <div
                    class="relative flex size-14 items-center justify-center py-1"
                >
                    <img
                        :src="`/images/xpet/hats/${item.name}.png`"
                        class="size-12 object-contain"
                        alt=""
                    />
                </div>

                <div class="mt-2 w-full">
                    <div
                        class="truncate text-xs font-extrabold text-foreground"
                    >
                        {{ item.displayName || item.name }}
                    </div>

                    <!-- Streak requirement tag -->
                    <div
                        v-if="item.isLocked"
                        class="mt-1 flex items-center justify-center gap-1 text-[10px] font-bold text-amber-500"
                    >
                        <Lock class="size-2.5" />
                        <span>{{
                            $t('xpet.shop.streak_lock', {
                                days: item.minStreak,
                            })
                        }}</span>
                    </div>

                    <!-- Price -->
                    <div
                        v-else-if="!item.isOwned"
                        class="mt-1 flex items-center justify-center gap-1 text-[11px] font-black text-foreground"
                    >
                        <Coins class="size-3 text-amber-500" />
                        <span>{{ item.price }}</span>
                    </div>
                </div>

                <div class="mt-3 w-full">
                    <Button
                        v-if="item.isOwned"
                        type="button"
                        size="sm"
                        disabled
                        variant="secondary"
                        class="h-7 w-full gap-1 rounded-xl text-[11px] font-bold opacity-70"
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
                            !item.canAfford ||
                            buyingKey === item.name
                        "
                        @click="handleBuy('accessory', item.name)"
                    >
                        <ShoppingBag class="size-3" />
                        <span>{{ $t('xpet.shop.buy') }}</span>
                    </Button>
                </div>
            </div>
        </div>

        <!-- Shop Emotes Grid -->
        <div
            v-else-if="activeFilter === 'emotes'"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5"
        >
            <div
                v-for="item in shopEmoteList"
                :key="item.name"
                class="flex flex-col items-center justify-between rounded-3xl border border-border/70 bg-card/60 p-3.5 text-center transition-all hover:border-border hover:bg-card/90"
            >
                <div
                    class="relative flex size-14 items-center justify-center py-1"
                >
                    <img
                        :src="`/images/xpet/emotes/${item.name}.png`"
                        class="size-12 object-contain"
                        alt=""
                    />
                </div>

                <div class="mt-2 w-full">
                    <div
                        class="truncate text-xs font-extrabold text-foreground"
                    >
                        {{ item.displayName || item.name }}
                    </div>

                    <div
                        v-if="!item.isOwned"
                        class="mt-1 flex items-center justify-center gap-1 text-[11px] font-black text-foreground"
                    >
                        <Coins class="size-3 text-amber-500" />
                        <span>{{ item.price }}</span>
                    </div>
                </div>

                <div class="mt-3 w-full">
                    <Button
                        v-if="item.isOwned"
                        type="button"
                        size="sm"
                        disabled
                        variant="secondary"
                        class="h-7 w-full gap-1 rounded-xl text-[11px] font-bold opacity-70"
                    >
                        <Check class="size-3" />
                        <span>{{ $t('xpet.shop.owned') }}</span>
                    </Button>
                    <Button
                        v-else
                        type="button"
                        size="sm"
                        class="h-7 w-full gap-1 rounded-xl text-[11px] font-extrabold shadow-xs"
                        :disabled="!item.canAfford || buyingKey === item.name"
                        @click="handleBuy('emote', item.name)"
                    >
                        <ShoppingBag class="size-3" />
                        <span>{{ $t('xpet.shop.buy') }}</span>
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
