<script setup lang="ts">
import { Coins, Lock, Check } from '@lucide/vue';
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
        <!-- Top Banner: User Coin Balance & Filters -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-card/60 p-4"
        >
            <!-- Coin Wallet -->
            <div class="flex items-center gap-2.5">
                <div
                    class="flex size-9 items-center justify-center rounded-xl bg-amber-500/15 text-amber-500"
                >
                    <Coins class="size-5" />
                </div>
                <div>
                    <div
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('xpet.shop.wallet_balance') }}
                    </div>
                    <div class="text-base font-black text-foreground">
                        {{ pet.coins }}
                        <span class="text-xs font-semibold text-amber-500">{{
                            $t('xpet.coins')
                        }}</span>
                    </div>
                </div>
            </div>

            <!-- Tabs: Hats vs Emotes -->
            <div
                class="flex items-center gap-1.5 rounded-2xl border border-border bg-muted/40 p-1"
            >
                <button
                    type="button"
                    class="rounded-xl px-4 py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeFilter === 'hats'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeFilter = 'hats'"
                >
                    {{ $t('xpet.shop.hats_tab') }}
                </button>
                <button
                    type="button"
                    class="rounded-xl px-4 py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeFilter === 'emotes'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeFilter = 'emotes'"
                >
                    {{ $t('xpet.shop.emotes_tab') }}
                </button>
            </div>
        </div>

        <!-- Error Toast Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Shop Hats Grid -->
        <div
            v-if="activeFilter === 'hats'"
            class="max-h-96 overflow-y-auto pr-1"
        >
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                <div
                    v-for="item in shopHatList"
                    :key="item.name"
                    class="flex flex-col items-center justify-between rounded-2xl border bg-card/40 p-3 text-center transition-all hover:bg-card/70"
                    :style="{ borderColor: `${item.qualityColor}30` }"
                >
                    <div
                        class="relative flex size-14 items-center justify-center"
                    >
                        <img
                            :src="`/images/xpet/hats/${item.name}.png`"
                            class="size-12 object-contain"
                            alt=""
                        />
                    </div>

                    <div class="mt-2 w-full">
                        <h5
                            class="line-clamp-1 text-xs font-black text-foreground"
                        >
                            {{ item.displayName || item.name }}
                        </h5>
                        <div
                            class="mt-0.5 flex items-center justify-center gap-1 text-[11px] font-bold text-amber-500"
                        >
                            <Coins class="size-3" />
                            {{ item.price }}
                        </div>
                    </div>

                    <!-- Buy / Status Button -->
                    <div class="mt-3 w-full">
                        <Button
                            v-if="item.isOwned"
                            type="button"
                            size="sm"
                            variant="outline"
                            disabled
                            class="w-full rounded-xl text-[11px]"
                        >
                            <Check class="mr-1 size-3" />
                            {{ $t('xpet.shop.owned') }}
                        </Button>
                        <Button
                            v-else-if="item.isLocked"
                            type="button"
                            size="sm"
                            variant="secondary"
                            disabled
                            class="w-full rounded-xl text-[10px]"
                        >
                            <Lock class="mr-1 size-3" />
                            {{
                                $t('xpet.shop.streak_lock', {
                                    days: item.minStreak,
                                })
                            }}
                        </Button>
                        <Button
                            v-else
                            type="button"
                            size="sm"
                            class="w-full rounded-xl bg-primary text-[11px] text-primary-foreground shadow-xs hover:bg-primary/90"
                            :disabled="
                                !item.canAfford || buyingKey === item.name
                            "
                            @click="handleBuy('accessory', item.name)"
                        >
                            {{
                                buyingKey === item.name
                                    ? $t('xpet.shop.buying')
                                    : $t('xpet.shop.buy')
                            }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shop Emotes Grid -->
        <div
            v-else-if="activeFilter === 'emotes'"
            class="max-h-96 overflow-y-auto pr-1"
        >
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                <div
                    v-for="item in shopEmoteList"
                    :key="item.name"
                    class="flex flex-col items-center justify-between rounded-2xl border border-border/70 bg-card/40 p-3 text-center transition-all hover:bg-card/70"
                >
                    <div
                        class="relative flex size-14 items-center justify-center"
                    >
                        <img
                            :src="`/images/xpet/emotes/${item.name}.png`"
                            class="size-12 object-contain"
                            alt=""
                        />
                    </div>

                    <div class="mt-2 w-full">
                        <h5
                            class="line-clamp-1 text-xs font-black text-foreground"
                        >
                            {{ item.name.replace('Emoji', '') }}
                        </h5>
                        <div
                            class="mt-0.5 flex items-center justify-center gap-1 text-[11px] font-bold text-amber-500"
                        >
                            <Coins class="size-3" />
                            {{ item.price }}
                        </div>
                    </div>

                    <!-- Buy / Status Button -->
                    <div class="mt-3 w-full">
                        <Button
                            v-if="item.isOwned"
                            type="button"
                            size="sm"
                            variant="outline"
                            disabled
                            class="w-full rounded-xl text-[11px]"
                        >
                            <Check class="mr-1 size-3" />
                            {{ $t('xpet.shop.owned') }}
                        </Button>
                        <Button
                            v-else
                            type="button"
                            size="sm"
                            class="w-full rounded-xl bg-primary text-[11px] text-primary-foreground shadow-xs hover:bg-primary/90"
                            :disabled="
                                !item.canAfford || buyingKey === item.name
                            "
                            @click="handleBuy('emote', item.name)"
                        >
                            {{
                                buyingKey === item.name
                                    ? $t('xpet.shop.buying')
                                    : $t('xpet.shop.buy')
                            }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
