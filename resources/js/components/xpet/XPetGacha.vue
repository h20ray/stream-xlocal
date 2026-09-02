<script setup lang="ts">
import { Sparkles, Coins, Box } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import CatGachaRevealDialog from '@/components/xpet/CatGachaRevealDialog.vue';
import type { RevealSkinData } from '@/components/xpet/CatGachaRevealDialog.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import { useXPet } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetGacha } from '@/composables/xpet/useXPetGacha';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { fetchPetData } = useXPet();
const { rollGacha, claimGacha, sellGacha, isRolling, isClaiming, isSelling } =
    useXPetGacha();

const showReveal = ref(false);
const rollResult = ref<RevealSkinData | null>(null);
const errorMessage = ref<string | null>(null);

const boxes = computed(() => {
    const prices = props.pet.gacha_config?.prices || {
        common: 15,
        uncommon: 45,
        rare: 100,
        epic: 200,
        legendary: 400,
    };
    const refunds = props.pet.gacha_config?.refunds || {
        common: 10,
        uncommon: 30,
        rare: 75,
        epic: 150,
        legendary: 300,
    };

    return [
        {
            rarity: 'common',
            titleKey: 'xpet.gacha.boxes.common.title',
            descKey: 'xpet.gacha.boxes.common.desc',
            price: prices.common || 15,
            refund: refunds.common || 10,
            color: QUALITY_COLORS.common,
        },
        {
            rarity: 'uncommon',
            titleKey: 'xpet.gacha.boxes.uncommon.title',
            descKey: 'xpet.gacha.boxes.uncommon.desc',
            price: prices.uncommon || 45,
            refund: refunds.uncommon || 30,
            color: QUALITY_COLORS.uncommon,
        },
        {
            rarity: 'rare',
            titleKey: 'xpet.gacha.boxes.rare.title',
            descKey: 'xpet.gacha.boxes.rare.desc',
            price: prices.rare || 100,
            refund: refunds.rare || 75,
            color: QUALITY_COLORS.rare,
        },
        {
            rarity: 'epic',
            titleKey: 'xpet.gacha.boxes.epic.title',
            descKey: 'xpet.gacha.boxes.epic.desc',
            price: prices.epic || 200,
            refund: refunds.epic || 150,
            color: QUALITY_COLORS.epic,
        },
        {
            rarity: 'legendary',
            titleKey: 'xpet.gacha.boxes.legendary.title',
            descKey: 'xpet.gacha.boxes.legendary.desc',
            price: prices.legendary || 400,
            refund: refunds.legendary || 300,
            color: QUALITY_COLORS.legendary,
        },
    ];
});

async function handleAdopt(rarity: string) {
    errorMessage.value = null;

    try {
        const res = await rollGacha(rarity);

        if (res.success && res.data) {
            rollResult.value = res.data;
            showReveal.value = true;
            emit('updated');
        } else {
            errorMessage.value =
                res.message || t('xpet.gacha.error_adopt_failed');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.gacha.error_adopt_failed');
    }
}

async function handleEquipSkin(skin: string) {
    try {
        await claimGacha(skin, true);
        await fetchPetData();
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.gacha.error_equip_failed');
    }
}

async function handleKeepSkin(skin: string) {
    try {
        await claimGacha(skin, false);
        await fetchPetData();
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.gacha.error_keep_failed');
    }
}

async function handleSellSkin(payload: { rarity: string; skin: string }) {
    try {
        await sellGacha(payload.rarity, payload.skin);
        await fetchPetData();
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.gacha.error_sell_failed');
    }
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- Top Banner: Header & Coin Balance -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-card/60 p-4"
        >
            <div>
                <h4 class="text-sm font-extrabold text-foreground">
                    {{ $t('xpet.gacha.hero_title') }}
                </h4>
                <p class="text-xs text-muted-foreground">
                    {{ $t('xpet.gacha.hero_subtitle') }}
                </p>
            </div>

            <!-- Coin Balance -->
            <div
                class="flex items-center gap-2 rounded-2xl border border-border bg-muted/40 px-3.5 py-1.5"
            >
                <Coins class="size-4 text-amber-500" />
                <span class="text-xs font-black text-foreground">{{
                    pet.coins
                }}</span>
                <span class="text-[11px] font-semibold text-muted-foreground">{{
                    $t('xpet.coins')
                }}</span>
            </div>
        </div>

        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Gacha Mystery Boxes Grid -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="box in boxes"
                :key="box.rarity"
                class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border bg-card/50 p-4 transition-all hover:border-border hover:bg-card/80 hover:shadow-lg"
                :style="{ borderColor: `${box.color}40` }"
            >
                <!-- Glowing Ambient Accent -->
                <div
                    class="pointer-events-none absolute -top-6 -right-6 size-24 rounded-full opacity-20 blur-xl transition-all group-hover:scale-125"
                    :style="{ backgroundColor: box.color }"
                />

                <div>
                    <!-- Card Top -->
                    <div class="flex items-center justify-between">
                        <div
                            class="flex size-10 items-center justify-center rounded-2xl shadow-xs"
                            :style="{
                                backgroundColor: `${box.color}20`,
                                color: box.color,
                            }"
                        >
                            <Box class="size-5" />
                        </div>
                        <span
                            class="rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold tracking-wider uppercase"
                            :style="{
                                color: box.color,
                                borderColor: `${box.color}40`,
                                backgroundColor: `${box.color}10`,
                            }"
                        >
                            {{ $t(`xpet.gacha.rarity_${box.rarity}`) }}
                        </span>
                    </div>

                    <!-- Title & Description -->
                    <h5 class="mt-3 text-sm font-black text-foreground">
                        {{ $t(box.titleKey) }}
                    </h5>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t(box.descKey) }}
                    </p>

                    <!-- Refund Tag -->
                    <div
                        class="mt-2 text-[11px] font-semibold text-muted-foreground"
                    >
                        {{
                            $t('xpet.gacha.duplicate_refund_tag', {
                                amount: box.refund,
                            })
                        }}
                    </div>
                </div>

                <!-- Action Button -->
                <div class="mt-4">
                    <Button
                        type="button"
                        class="w-full rounded-2xl text-xs font-extrabold shadow-sm transition-all"
                        :style="{
                            backgroundColor: box.color,
                            color: '#ffffff',
                        }"
                        :disabled="
                            pet.coins < box.price ||
                            isRolling ||
                            isClaiming ||
                            isSelling
                        "
                        @click="handleAdopt(box.rarity)"
                    >
                        <Sparkles class="mr-1.5 size-3.5" />
                        {{
                            $t('xpet.gacha.adopt_button', { price: box.price })
                        }}
                    </Button>
                </div>
            </div>
        </div>

        <!-- Cinematic Unboxing Reveal Dialog -->
        <CatGachaRevealDialog
            v-model:open="showReveal"
            :result="rollResult"
            @equip="handleEquipSkin"
            @keep="handleKeepSkin"
            @sell="handleSellSkin"
        />
    </div>
</template>
