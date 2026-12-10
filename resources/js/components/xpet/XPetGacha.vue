<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CatGachaConfirmDialog from '@/components/xpet/CatGachaConfirmDialog.vue';
import CatGachaDrawerCard from '@/components/xpet/CatGachaDrawerCard.vue';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import CatGachaRevealDialog from '@/components/xpet/CatGachaRevealDialog.vue';
import type { RevealSkinData } from '@/components/xpet/CatGachaRevealDialog.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetGacha } from '@/composables/xpet/useXPetGacha';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { fetchPetData } = useXPetShared();
const { rollGacha, claimGacha, sellGacha, isRolling, isClaiming, isSelling } =
    useXPetGacha();

const showConfirm = ref(false);
const showReveal = ref(false);
const selectedTier = ref<GachaTier | null>(null);
const rollResult = ref<RevealSkinData | null>(null);
const errorMessage = ref<string | null>(null);

const STAGE_RANKS: Record<string, number> = {
    egg: 0,
    hatching_1: 0,
    hatching_2: 0,
    cat: 1,
    hatched: 1,
    common: 2,
    uncommon: 3,
    rare: 4,
    epic: 5,
    legendary: 6,
    evolved: 6,
};

const currentStageRank = computed(() => {
    const stage = (props.pet.stage || 'cat').toLowerCase();

    return STAGE_RANKS[stage] !== undefined ? STAGE_RANKS[stage] : 1;
});

const GACHA_TIERS: GachaTier[] = [
    {
        key: 'common',
        labelKey: 'xpet.gacha.rarity_common',
        requiredStageRank: 1,
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-0.png',
        color: QUALITY_COLORS.common,
        defaultPrice: 15,
        defaultRefund: 10,
    },
    {
        key: 'uncommon',
        labelKey: 'xpet.gacha.rarity_uncommon',
        requiredStageRank: 2,
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-1.png',
        color: QUALITY_COLORS.uncommon,
        defaultPrice: 45,
        defaultRefund: 30,
    },
    {
        key: 'rare',
        labelKey: 'xpet.gacha.rarity_rare',
        requiredStageRank: 3,
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-2.png',
        color: QUALITY_COLORS.rare,
        defaultPrice: 100,
        defaultRefund: 75,
    },
    {
        key: 'epic',
        labelKey: 'xpet.gacha.rarity_epic',
        requiredStageRank: 4,
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-3.png',
        color: QUALITY_COLORS.epic,
        defaultPrice: 200,
        defaultRefund: 150,
    },
    {
        key: 'legendary',
        labelKey: 'xpet.gacha.rarity_legendary',
        requiredStageRank: 5,
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-3-Gold.png',
        color: QUALITY_COLORS.legendary,
        defaultPrice: 400,
        defaultRefund: 300,
    },
];

function isTierUnlocked(tier: GachaTier): boolean {
    return currentStageRank.value >= tier.requiredStageRank;
}

function getTierPrice(tierKey: string): number {
    return (
        props.pet.gacha_config?.prices?.[tierKey] ??
        GACHA_TIERS.find((t) => t.key === tierKey)?.defaultPrice ??
        15
    );
}

function handleOpenConfirm(tier: GachaTier) {
    if (isRolling.value) {
        return;
    }

    errorMessage.value = null;
    selectedTier.value = tier;
    showConfirm.value = true;
}

async function handleConfirmRoll() {
    if (isRolling.value || !selectedTier.value) {
        return;
    }

    errorMessage.value = null;

    const tier = selectedTier.value;

    try {
        const res = await rollGacha(tier.key);

        if (res.success && res.data) {
            showConfirm.value = false;
            rollResult.value = res.data;
            showReveal.value = true;
            await fetchPetData();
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
    errorMessage.value = null;

    try {
        const res = await claimGacha(skin, true);

        if (!res.success) {
            errorMessage.value =
                res.message || t('xpet.gacha.error_equip_failed');

            return;
        }

        await fetchPetData();
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.gacha.error_equip_failed');
    }
}

async function handleKeepSkin(skin: string) {
    errorMessage.value = null;

    try {
        const res = await claimGacha(skin, false);

        if (!res.success) {
            errorMessage.value =
                res.message || t('xpet.gacha.error_keep_failed');

            return;
        }

        await fetchPetData();
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.gacha.error_keep_failed');
    }
}

async function handleSellSkin(payload: { rarity: string; skin: string }) {
    errorMessage.value = null;

    try {
        const res = await sellGacha(payload.rarity, payload.skin);

        if (!res.success) {
            errorMessage.value =
                res.message || t('xpet.gacha.error_sell_failed');

            return;
        }

        await fetchPetData();
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.gacha.error_sell_failed');
    }
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Section Header -->
        <div>
            <h3 class="text-sm font-black text-foreground sm:text-base">
                {{ $t('xpet.gacha.hero_title') }}
            </h3>
        </div>

        <!-- 5-Tier Gacha Mystery Drawer Altars -->
        <div
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 lg:grid-cols-5"
        >
            <CatGachaDrawerCard
                v-for="tier in GACHA_TIERS"
                :key="tier.key"
                :tier="tier"
                :price="getTierPrice(tier.key)"
                :is-unlocked="isTierUnlocked(tier)"
                :can-afford="pet.coins >= getTierPrice(tier.key)"
                :is-rolling="isRolling"
                @open="handleOpenConfirm"
            />
        </div>

        <!-- Summon Confirmation Dialog -->
        <CatGachaConfirmDialog
            v-model:open="showConfirm"
            :tier="selectedTier"
            :price="selectedTier ? getTierPrice(selectedTier.key) : 0"
            :current-coins="pet.coins"
            :is-rolling="isRolling"
            @confirm="handleConfirmRoll"
        />

        <!-- Cinematic Unboxing Reveal Stage -->
        <CatGachaRevealDialog
            v-model:open="showReveal"
            :result="rollResult"
            :tier="selectedTier"
            :is-claiming="isClaiming"
            :is-selling="isSelling"
            @equip="handleEquipSkin"
            @keep="handleKeepSkin"
            @sell="handleSellSkin"
        />
    </div>
</template>
