<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import CatGachaRevealStage from '@/components/xpet/CatGachaRevealStage.vue';
import type { RevealPhase } from '@/components/xpet/CatGachaRevealStage.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import CatGachaRevealFooter from '@/components/xpet/gacha/CatGachaRevealFooter.vue';
import CatGachaRevealHeader from '@/components/xpet/gacha/CatGachaRevealHeader.vue';
import {
    prefersReducedMotion,
    useCeremonyTimers,
} from '@/composables/xpet/useCeremonyEffects';
import {
    fireRarityConfetti,
    getBestPullIndex,
    getShakeClass,
    readSkipAnimationPref,
    writeSkipAnimationPref,
} from '@/composables/xpet/useGachaReveal';
import { useXPetData } from '@/composables/xpet/useXPetData';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

export interface RevealSkinData {
    skin: string;
    rarity: string;
    is_new: boolean;
    refund_coins: number;
    coins_spent: number;
    auto_sold?: boolean;
    pity_triggered?: boolean;
}

const props = withDefaults(
    defineProps<{
        open?: boolean;
        results?: RevealSkinData[];
        tier?: GachaTier | null;
        pullCount?: 1 | 5;
        pullCost?: number;
        currentCoins?: number;
        isRolling?: boolean;
        isClaiming?: boolean;
        isSelling?: boolean;
        errorMessage?: string | null;
    }>(),
    {
        open: false,
        results: () => [],
        tier: null,
        pullCount: 1,
        pullCost: 0,
        currentCoins: 0,
        isRolling: false,
        isClaiming: false,
        isSelling: false,
        errorMessage: null,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'equip', skin: string): void;
    (e: 'keep', skin: string): void;
    (e: 'sell', payload: { rarity: string; skin: string }): void;
    (e: 'summon-again'): void;
}>();

const { findSkin } = useXPetData();
const { playGachaCharge, playGachaReveal, playEquip, playCoin } = useXPetSfx();
const { schedule, clearTimers } = useCeremonyTimers();

const skipAnimation = ref(readSkipAnimationPref());

function toggleSkipAnimation() {
    skipAnimation.value = !skipAnimation.value;
    writeSkipAnimationPref(skipAnimation.value);
}

const phase = ref<RevealPhase>('dropping');
const selectedIndex = ref(0);
const isFakeOutActive = ref(false);
const hasActed = ref(false);

const isMultiPull = computed(() => props.results.length > 1);

const bestPullIndex = computed(() => getBestPullIndex(props.results));

const focusedItem = computed<RevealSkinData | null>(
    () => props.results[selectedIndex.value] ?? props.results[0] ?? null,
);

const focusedSkinName = computed(() =>
    (focusedItem.value?.skin || 'Cat').replace(/\.+$/, ''),
);

const focusedRarity = computed(() =>
    (focusedItem.value?.rarity || props.tier?.key || 'common').toLowerCase(),
);

const bestRarity = computed(() =>
    (
        props.results[bestPullIndex.value]?.rarity ||
        props.tier?.key ||
        'common'
    ).toLowerCase(),
);

const stageColor = computed(() => {
    if (phase.value === 'charging' && isFakeOutActive.value) {
        return QUALITY_COLORS.rare;
    }

    const r =
        phase.value === 'revealed' ? focusedRarity.value : bestRarity.value;

    return QUALITY_COLORS[r] || props.tier?.color || '#0D9488';
});

const displayName = computed(
    () => findSkin(focusedSkinName.value)?.displayName || focusedSkinName.value,
);

const isHighRarity = computed(() =>
    ['rare', 'epic', 'legendary', 'special'].includes(bestRarity.value),
);

const shakeClass = computed(() => getShakeClass(phase.value, bestRarity.value));

const newCount = computed(() => props.results.filter((r) => r.is_new).length);

const autoRecycledCoins = computed(() =>
    props.results.reduce(
        (sum, r) => sum + (!r.is_new && r.auto_sold ? r.refund_coins : 0),
        0,
    ),
);

const canSummonAgain = computed(
    () =>
        !props.isRolling &&
        props.pullCost > 0 &&
        props.currentCoins >= props.pullCost,
);

function finishReveal() {
    clearTimers();
    phase.value = 'revealed';
    selectedIndex.value = bestPullIndex.value;
    playGachaReveal(bestRarity.value);
    fireRarityConfetti(bestRarity.value, schedule);
}

function startChoreography() {
    clearTimers();
    hasActed.value = false;
    selectedIndex.value = bestPullIndex.value;

    if (skipAnimation.value || prefersReducedMotion()) {
        finishReveal();

        return;
    }

    const canFakeOut =
        bestRarity.value === 'epic' || bestRarity.value === 'legendary';
    isFakeOutActive.value = canFakeOut && Math.random() < 0.2;
    phase.value = 'dropping';

    schedule(() => {
        phase.value = 'charging';
        playGachaCharge();

        if (isFakeOutActive.value) {
            schedule(() => {
                phase.value = 'fakeout';
                playGachaCharge();
                schedule(() => {
                    phase.value = 'flash';
                    schedule(() => finishReveal(), 240);
                }, 380);
            }, 620);
        } else {
            schedule(() => {
                phase.value = 'flash';
                schedule(() => finishReveal(), 220);
            }, 850);
        }
    }, 350);
}

watch(
    () => [props.open, props.results] as const,
    ([isOpen, res]) => {
        if (isOpen && res && res.length > 0) {
            startChoreography();
        } else {
            clearTimers();
            phase.value = 'dropping';
        }
    },
    { immediate: true },
);

function handleClose() {
    if (props.isRolling || props.isClaiming || props.isSelling) {
        return;
    }

    clearTimers();

    if (
        !hasActed.value &&
        !isMultiPull.value &&
        focusedItem.value?.is_new &&
        focusedSkinName.value
    ) {
        hasActed.value = true;
        emit('keep', focusedSkinName.value);
    }

    emit('update:open', false);
}

function handleEquip() {
    if (hasActed.value || props.isClaiming || props.isSelling) {
        return;
    }

    hasActed.value = true;
    playEquip();
    emit('equip', focusedSkinName.value);
    emit('update:open', false);
}

function handleSell() {
    if (hasActed.value || props.isClaiming || props.isSelling) {
        return;
    }

    hasActed.value = true;
    playCoin();
    emit('sell', { rarity: focusedRarity.value, skin: focusedSkinName.value });
    emit('update:open', false);
}

function handleSummonAgain() {
    if (!canSummonAgain.value) {
        return;
    }

    emit('summon-again');
}
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            (val) => {
                if (!val) {
                    handleClose();
                }
            }
        "
    >
        <DialogContent
            :show-close-button="false"
            class="flex w-[94vw] max-w-md flex-col gap-0 overflow-hidden rounded-3xl border border-border/80 bg-card p-0 shadow-2xl sm:max-w-lg"
            :class="shakeClass"
        >
            <!-- Header -->
            <CatGachaRevealHeader
                :stage-color="stageColor"
                :is-high-rarity="isHighRarity"
                :tier="tier"
                :skip-animation="skipAnimation"
                @toggle-skip="toggleSkipAnimation"
                @close="handleClose"
            />

            <!-- 5-Beat Reveal Stage -->
            <CatGachaRevealStage
                :phase="phase"
                :stage-color="stageColor"
                :tier="tier"
                :focused-item="focusedItem"
                :focused-skin-name="focusedSkinName"
                :focused-rarity="focusedRarity"
                :display-name="displayName"
                :results="results"
                :selected-index="selectedIndex"
                :is-multi-pull="isMultiPull"
                :new-count="newCount"
                :auto-recycled-coins="autoRecycledCoins"
                @stage-click="phase !== 'revealed' && finishReveal()"
                @select-index="(idx) => (selectedIndex = idx)"
            />

            <!-- Error Banner -->
            <p
                v-if="errorMessage"
                role="alert"
                class="relative z-20 mx-5 mt-3 rounded-xl border border-destructive/30 bg-destructive/10 px-3 py-1.5 text-center text-[11px] font-bold text-destructive"
            >
                {{ errorMessage }}
            </p>

            <!-- Action Footer -->
            <CatGachaRevealFooter
                v-if="phase === 'revealed' && focusedItem"
                :focused-item="focusedItem"
                :is-multi-pull="isMultiPull"
                :is-claiming="isClaiming"
                :is-selling="isSelling"
                :is-rolling="isRolling"
                :can-summon-again="canSummonAgain"
                :pull-cost="pullCost"
                :stage-color="stageColor"
                @close="handleClose"
                @sell="handleSell"
                @equip="handleEquip"
                @summon-again="handleSummonAgain"
            />
        </DialogContent>
    </Dialog>
</template>

<style scoped>
@keyframes gacha-shake-sm {
    0%,
    100% {
        transform: translate(0, 0);
    }
    25% {
        transform: translate(-2px, 2px);
    }
    75% {
        transform: translate(2px, -2px);
    }
}
@keyframes gacha-shake-md {
    0%,
    100% {
        transform: translate(0, 0);
    }
    25% {
        transform: translate(-4px, 3px);
    }
    50% {
        transform: translate(4px, -3px);
    }
    75% {
        transform: translate(-3px, -2px);
    }
}
@keyframes gacha-shake-lg {
    0%,
    100% {
        transform: translate(0, 0);
    }
    25% {
        transform: translate(-6px, 4px);
    }
    50% {
        transform: translate(6px, -4px);
    }
    75% {
        transform: translate(-5px, 3px);
    }
}
.gacha-shake-rare {
    animation: gacha-shake-sm 0.22s ease-in-out;
}
.gacha-shake-epic {
    animation: gacha-shake-md 0.28s ease-in-out;
}
.gacha-shake-legendary {
    animation: gacha-shake-lg 0.35s ease-in-out 2;
}
@media (prefers-reduced-motion: reduce) {
    .gacha-shake-rare,
    .gacha-shake-epic,
    .gacha-shake-legendary {
        animation: none !important;
    }
}
</style>
