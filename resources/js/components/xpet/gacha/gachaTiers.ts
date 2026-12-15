import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import type { RevealSkinData } from '@/components/xpet/CatGachaRevealDialog.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import type { GachaRollResult } from '@/composables/xpet/useXPetGacha';

export const STAGE_RANKS: Record<string, number> = {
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

export const GACHA_TIERS: GachaTier[] = [
    {
        key: 'common',
        labelKey: 'xpet.gacha.rarity_common',
        requiredStageRank: 1,
        requiredStageLabelKey: 'xpet.gacha.stage_cat',
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-0.png',
        color: QUALITY_COLORS.common,
        defaultPrice: 15,
        defaultRefund: 10,
    },
    {
        key: 'uncommon',
        labelKey: 'xpet.gacha.rarity_uncommon',
        requiredStageRank: 2,
        requiredStageLabelKey: 'xpet.gacha.rarity_common',
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-1.png',
        color: QUALITY_COLORS.uncommon,
        defaultPrice: 45,
        defaultRefund: 30,
    },
    {
        key: 'rare',
        labelKey: 'xpet.gacha.rarity_rare',
        requiredStageRank: 3,
        requiredStageLabelKey: 'xpet.gacha.rarity_uncommon',
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-2.png',
        color: QUALITY_COLORS.rare,
        defaultPrice: 100,
        defaultRefund: 75,
    },
    {
        key: 'epic',
        labelKey: 'xpet.gacha.rarity_epic',
        requiredStageRank: 4,
        requiredStageLabelKey: 'xpet.gacha.rarity_rare',
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-3.png',
        color: QUALITY_COLORS.epic,
        defaultPrice: 200,
        defaultRefund: 150,
    },
    {
        key: 'legendary',
        labelKey: 'xpet.gacha.rarity_legendary',
        requiredStageRank: 5,
        requiredStageLabelKey: 'xpet.gacha.rarity_epic',
        closedAsset: '/images/xpet/ui/AdventDrawer_Closed-3-Gold.png',
        color: QUALITY_COLORS.legendary,
        defaultPrice: 400,
        defaultRefund: 300,
    },
];

export const DEFAULT_REFUNDS: Record<string, number> = {
    common: 10,
    uncommon: 30,
    rare: 75,
    epic: 150,
    legendary: 300,
};

export function getCurrentStageRank(stage?: string): number {
    const normalized = (stage || 'cat').toLowerCase();

    return STAGE_RANKS[normalized] !== undefined ? STAGE_RANKS[normalized] : 1;
}

export function computeDuplicateVault(
    dupes: Record<string, number> | undefined,
    refunds: Record<string, number> | undefined,
    findSkin: (name: string) => { rarity?: string } | undefined,
): { totalCount: number; totalCoins: number } {
    const safeDupes = dupes ?? {};
    const safeRefunds = refunds ?? DEFAULT_REFUNDS;
    let totalCount = 0;
    let totalCoins = 0;

    for (const [skinKey, rawCount] of Object.entries(safeDupes)) {
        const count = Number(rawCount) || 0;

        if (count <= 0) {
            continue;
        }

        const rarity = (findSkin(skinKey)?.rarity || 'common').toLowerCase();
        const refundRate =
            safeRefunds[rarity] ??
            DEFAULT_REFUNDS[rarity] ??
            DEFAULT_REFUNDS.common;

        totalCount += count;
        totalCoins += count * refundRate;
    }

    return { totalCount, totalCoins };
}

export function getTierPrice(
    gachaConfig: { prices?: Record<string, number> } | undefined,
    tierKey: string,
): number {
    return (
        gachaConfig?.prices?.[tierKey] ??
        GACHA_TIERS.find((tier) => tier.key === tierKey)?.defaultPrice ??
        15
    );
}

export function normalizeRollResults(
    data: GachaRollResult,
    tierKey: string,
    autoSold: boolean,
): RevealSkinData[] {
    if (Array.isArray(data.results) && data.results.length > 0) {
        return data.results.map((item) => ({
            skin: item.skin ?? item.rolled_skin ?? 'Cat',
            rarity: (
                item.rarity ??
                item.rolled_rarity ??
                tierKey
            ).toLowerCase(),
            is_new:
                typeof item.is_new === 'boolean'
                    ? item.is_new
                    : !item.is_duplicate,
            refund_coins: Number(item.refund_coins ?? 0),
            coins_spent: Number(item.coins_spent ?? 0),
            auto_sold: Boolean(item.auto_sold ?? autoSold),
            pity_triggered: Boolean(item.pity_triggered),
        }));
    }

    return [
        {
            skin: data.skin ?? data.rolled_skin ?? 'Cat',
            rarity: (
                data.rarity ??
                data.rolled_rarity ??
                tierKey
            ).toLowerCase(),
            is_new:
                typeof data.is_new === 'boolean'
                    ? data.is_new
                    : !data.is_duplicate,
            refund_coins: Number(data.refund_coins ?? 0),
            coins_spent: Number(data.coins_spent ?? data.total_cost ?? 0),
            auto_sold: autoSold,
            pity_triggered: Boolean(data.pity_triggered),
        },
    ];
}
