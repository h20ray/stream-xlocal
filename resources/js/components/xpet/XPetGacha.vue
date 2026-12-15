<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CatGachaConfirmDialog from '@/components/xpet/CatGachaConfirmDialog.vue';
import type { GachaConfirmPayload } from '@/components/xpet/CatGachaConfirmDialog.vue';
import CatGachaDrawerCard from '@/components/xpet/CatGachaDrawerCard.vue';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import CatGachaRevealDialog from '@/components/xpet/CatGachaRevealDialog.vue';
import type { RevealSkinData } from '@/components/xpet/CatGachaRevealDialog.vue';
import GachaDuplicateVaultBanner from '@/components/xpet/gacha/GachaDuplicateVaultBanner.vue';
import {
    GACHA_TIERS,
    computeDuplicateVault,
    getCurrentStageRank,
    getTierPrice,
    normalizeRollResults,
} from '@/components/xpet/gacha/gachaTiers';
import {
    safeConfetti,
    useCeremonyTimers,
} from '@/composables/xpet/useCeremonyEffects';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';
import { useXPetGacha } from '@/composables/xpet/useXPetGacha';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { fetchPetData } = useXPetShared();
const { findSkin } = useXPetData();
const {
    roll,
    claim,
    sell,
    sellAllDuplicates,
    isRolling,
    isClaiming,
    isSelling,
} = useXPetGacha();
const { playCoin } = useXPetSfx();
const { schedule, clearTimers } = useCeremonyTimers();

const showConfirm = ref(false);
const showReveal = ref(false);
const selectedTier = ref<GachaTier | null>(null);
const lastPullCount = ref<1 | 5>(1);
const lastAutoSell = ref(false);
const rollResults = ref<RevealSkinData[]>([]);
const errorMessage = ref<string | null>(null);
const recycleToast = ref<{ count: number; coins: number } | null>(null);
let isUnmounted = false;
let toastTimer: ReturnType<typeof setTimeout> | null = null;

const currentStageRank = computed(() => getCurrentStageRank(props.pet.stage));

const duplicateVault = computed(() =>
    computeDuplicateVault(
        props.pet.gacha_duplicates,
        props.pet.gacha_config?.refunds,
        findSkin,
    ),
);

function isTierUnlocked(tier: GachaTier): boolean {
    return currentStageRank.value >= tier.requiredStageRank;
}

function tierPrice(tierKey: string): number {
    return getTierPrice(props.pet.gacha_config, tierKey);
}

function handleOpenConfirm(tier: GachaTier) {
    if (isRolling.value) {
        return;
    }

    errorMessage.value = null;
    selectedTier.value = tier;
    showConfirm.value = true;
}

async function executeRoll(
    tier: GachaTier,
    count: 1 | 5,
    autoSellDuplicates: boolean,
) {
    if (isRolling.value) {
        return;
    }

    errorMessage.value = null;
    lastPullCount.value = count;
    lastAutoSell.value = autoSellDuplicates;

    try {
        const res = await roll(tier.key, count, autoSellDuplicates);

        if (isUnmounted) {
            return;
        }

        if (res.success && res.data) {
            showConfirm.value = false;
            rollResults.value = normalizeRollResults(
                res.data,
                tier.key,
                autoSellDuplicates,
            );
            showReveal.value = true;
            await fetchPetData();

            if (!isUnmounted) {
                emit('updated');
            }
        } else {
            errorMessage.value =
                res.message || t('xpet.gacha.error_adopt_failed');
        }
    } catch (e: unknown) {
        if (!isUnmounted) {
            errorMessage.value =
                e instanceof Error
                    ? e.message
                    : t('xpet.gacha.error_adopt_failed');
        }
    }
}

function handleConfirmRoll(payload: GachaConfirmPayload) {
    if (!selectedTier.value) {
        return;
    }

    void executeRoll(
        selectedTier.value,
        payload.count,
        payload.autoSellDuplicates,
    );
}

function handleSummonAgain() {
    if (!selectedTier.value) {
        return;
    }

    void executeRoll(
        selectedTier.value,
        lastPullCount.value,
        lastAutoSell.value,
    );
}

async function handleSellAllDuplicates() {
    if (isSelling.value || duplicateVault.value.totalCount <= 0) {
        return;
    }

    errorMessage.value = null;

    const res = await sellAllDuplicates();

    if (isUnmounted) {
        return;
    }

    if (res.success) {
        playCoin();
        safeConfetti({
            particleCount: 55,
            spread: 70,
            origin: { y: 0.45 },
            zIndex: 99999,
            colors: ['#F59E0B', '#FBBF24', '#FDE047', '#FFFFFF'],
        });

        recycleToast.value = {
            count: res.sold_count ?? duplicateVault.value.totalCount,
            coins: res.coins_refunded ?? duplicateVault.value.totalCoins,
        };

        if (toastTimer) {
            clearTimeout(toastTimer);
        }

        toastTimer = schedule(() => {
            if (!isUnmounted) {
                recycleToast.value = null;
            }
        }, 3500);

        await fetchPetData();

        if (!isUnmounted) {
            emit('updated');
        }
    } else {
        errorMessage.value = res.message || t('xpet.gacha.error_sell_failed');
    }
}

async function handleEquipSkin(skin: string) {
    errorMessage.value = null;

    const res = await claim(skin, true);

    if (isUnmounted) {
        return;
    }

    if (!res.success) {
        errorMessage.value = res.message || t('xpet.gacha.error_equip_failed');

        return;
    }

    await fetchPetData();

    if (!isUnmounted) {
        emit('updated');
    }
}

async function handleKeepSkin(skin: string) {
    errorMessage.value = null;

    const res = await claim(skin, false);

    if (isUnmounted) {
        return;
    }

    if (!res.success) {
        errorMessage.value = res.message || t('xpet.gacha.error_keep_failed');

        return;
    }

    await fetchPetData();

    if (!isUnmounted) {
        emit('updated');
    }
}

async function handleSellSkin(payload: { rarity: string; skin: string }) {
    errorMessage.value = null;

    const res = await sell(payload.rarity, payload.skin);

    if (isUnmounted) {
        return;
    }

    if (!res.success) {
        errorMessage.value = res.message || t('xpet.gacha.error_sell_failed');

        return;
    }

    await fetchPetData();

    if (!isUnmounted) {
        emit('updated');
    }
}

const activePullCost = computed(() =>
    selectedTier.value
        ? tierPrice(selectedTier.value.key) * lastPullCount.value
        : 0,
);

onBeforeUnmount(() => {
    isUnmounted = true;
    clearTimers();
});
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            role="alert"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Recycle Toast -->
        <Transition
            enter-active-class="transition duration-250 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="recycleToast"
                role="status"
                aria-live="polite"
                class="flex items-center gap-2 rounded-2xl border border-amber-500/35 bg-amber-500/15 px-4 py-2.5 text-xs font-extrabold text-amber-700 dark:text-amber-300"
            >
                <Sparkles class="size-4 shrink-0 text-amber-500" />
                <span>
                    {{
                        $t('xpet.gacha.recycle_all_toast', {
                            count: recycleToast.count,
                            coins: recycleToast.coins,
                        })
                    }}
                </span>
            </div>
        </Transition>

        <!-- Section Header + Stage & Coin Status Pill -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-gradient-to-r from-teal-500/[0.08] via-card/80 to-amber-500/[0.08] px-4 py-3"
        >
            <div>
                <h3 class="text-sm font-black text-foreground sm:text-base">
                    {{ $t('xpet.gacha.hero_title') }}
                </h3>
                <p class="text-xs font-medium text-muted-foreground">
                    {{ $t('xpet.gacha.hero_subtitle') }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span
                    class="rounded-full border border-teal-400/30 bg-teal-500/15 px-2.5 py-1 text-[10px] font-black tracking-wider text-teal-300 uppercase"
                >
                    {{
                        $t(
                            `xpet.dex.rarity_${(pet.stage || 'cat').toLowerCase() === 'cat' ? 'common' : (pet.stage || 'common').toLowerCase()}`,
                        )
                    }}
                </span>
            </div>
        </div>

        <!-- Duplicate Vault Banner -->
        <GachaDuplicateVaultBanner
            :total-count="duplicateVault.totalCount"
            :total-coins="duplicateVault.totalCoins"
            :is-selling="isSelling"
            @sell-all="handleSellAllDuplicates"
        />

        <!-- 5-Tier Gacha Mystery Drawer Altars -->
        <div
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-5"
        >
            <CatGachaDrawerCard
                v-for="tier in GACHA_TIERS"
                :key="tier.key"
                :tier="tier"
                :price="tierPrice(tier.key)"
                :is-unlocked="isTierUnlocked(tier)"
                :can-afford="pet.coins >= tierPrice(tier.key)"
                :is-rolling="isRolling"
                :pity-count="pet.gacha_config?.pity?.[tier.key] ?? 0"
                :pity-threshold="
                    pet.gacha_config?.pity_thresholds?.[tier.key] ?? 0
                "
                :weights="pet.gacha_config?.weights?.[tier.key] ?? null"
                @open="handleOpenConfirm"
            />
        </div>

        <!-- Summon Confirmation Dialog -->
        <CatGachaConfirmDialog
            v-model:open="showConfirm"
            :tier="selectedTier"
            :price="selectedTier ? tierPrice(selectedTier.key) : 0"
            :current-coins="pet.coins"
            :is-rolling="isRolling"
            :pity-count="
                selectedTier
                    ? (pet.gacha_config?.pity?.[selectedTier.key] ?? 0)
                    : 0
            "
            :pity-threshold="
                selectedTier
                    ? (pet.gacha_config?.pity_thresholds?.[selectedTier.key] ??
                      0)
                    : 0
            "
            :error-message="errorMessage"
            @confirm="handleConfirmRoll"
        />

        <!-- Cinematic 5-Beat Unboxing Reveal Stage -->
        <CatGachaRevealDialog
            v-model:open="showReveal"
            :results="rollResults"
            :tier="selectedTier"
            :pull-count="lastPullCount"
            :pull-cost="activePullCost"
            :current-coins="pet.coins"
            :is-rolling="isRolling"
            :is-claiming="isClaiming"
            :is-selling="isSelling"
            :error-message="errorMessage"
            @equip="handleEquipSkin"
            @keep="handleKeepSkin"
            @sell="handleSellSkin"
            @summon-again="handleSummonAgain"
        />
    </div>
</template>
