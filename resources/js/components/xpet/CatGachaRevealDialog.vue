<script setup lang="ts">
import { Sparkles, Coins, Check, Shirt, Zap, X } from '@lucide/vue';
import confetti from 'canvas-confetti';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import {
    QUALITY_COLORS,
    SPRITE_BASELINE_OFFSET,
    SPRITE_SOURCE_SIZE,
} from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import { useXPetData } from '@/composables/xpet/useXPetData';

export interface RevealSkinData {
    skin: string;
    rarity: string;
    is_new: boolean;
    refund_coins: number;
    coins_spent: number;
}

const props = withDefaults(
    defineProps<{
        open?: boolean;
        result?: RevealSkinData | null;
        tier?: GachaTier | null;
        isClaiming?: boolean;
        isSelling?: boolean;
    }>(),
    {
        open: false,
        result: null,
        tier: null,
        isClaiming: false,
        isSelling: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'equip', skin: string): void;
    (e: 'keep', skin: string): void;
    (e: 'sell', payload: { rarity: string; skin: string }): void;
    (e: 'confetti'): void;
}>();

const { findSkin } = useXPetData();

const REVEAL_PET_SIZE = 160;

// Baseline contact alignment lowered slightly (+4px) so paws firmly hook over the top border:
// bottomPadding = (REVEAL_PET_SIZE * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE + 4 ≈ 39px
const pedestalOverlapPx = computed(() => {
    return Math.round(
        (REVEAL_PET_SIZE * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE + 4,
    );
});

// Pedestal width computed wider than the companion sprite (140% of pet size, min 230px)
const pedestalWidthPx = computed(() => {
    return Math.max(230, Math.round(REVEAL_PET_SIZE * 1.4));
});

// Cinematic Phases: 'closed' -> 'opening' -> 'shaking' -> 'revealed'
type RevealPhase = 'closed' | 'opening' | 'shaking' | 'revealed';
const phase = ref<RevealPhase>('closed');

let timer1: ReturnType<typeof setTimeout> | null = null;
let timer2: ReturnType<typeof setTimeout> | null = null;

const cleanSkinName = computed(() =>
    (props.result?.skin || 'Cat').replace(/\.+$/, ''),
);
const rarity = computed(() =>
    (props.result?.rarity || props.tier?.key || 'common').toLowerCase(),
);
const isNew = computed(() => Boolean(props.result?.is_new));
const refundCoins = computed(() => props.result?.refund_coins || 10);
const activeColor = computed(() => {
    return QUALITY_COLORS[rarity.value] || props.tier?.color || '#0D9488';
});

const isHighRarity = computed(() =>
    ['rare', 'epic', 'legendary', 'special'].includes(rarity.value),
);

const displayName = computed(
    () => findSkin(cleanSkinName.value)?.displayName || cleanSkinName.value,
);

function triggerConfetti() {
    try {
        void confetti({
            particleCount: 85,
            spread: 75,
            origin: { y: 0.58 },
            zIndex: 99999,
            colors: [
                '#0D9488',
                '#5ACC3D',
                '#258ED4',
                '#B939DB',
                '#FFB000',
                '#F59E0B',
            ],
        });
    } catch {
        // graceful fallback if canvas is restricted
    }
}

function startCinematicSequence() {
    clearTimers();
    phase.value = 'opening';

    timer1 = setTimeout(() => {
        phase.value = 'shaking';
        timer2 = setTimeout(() => {
            finishReveal();
        }, 1100);
    }, 450);
}

function finishReveal() {
    clearTimers();
    phase.value = 'revealed';
    triggerConfetti();
    emit('confetti');
}

function handleStageClick() {
    // Tap to skip/fast-forward straight to the reveal
    if (phase.value !== 'revealed') {
        finishReveal();
    }
}

function clearTimers() {
    if (timer1) {
        clearTimeout(timer1);
        timer1 = null;
    }

    if (timer2) {
        clearTimeout(timer2);
        timer2 = null;
    }
}

const hasActed = ref(false);

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen && props.result) {
            hasActed.value = false;
            phase.value = 'closed';
            startCinematicSequence();
        } else {
            clearTimers();
            phase.value = 'closed';
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearTimers();
});

function handleClose() {
    clearTimers();

    // If dismissed/closed without explicit Equip/Save/Sell, automatically save new unlock to collection
    if (!hasActed.value && isNew.value && cleanSkinName.value) {
        hasActed.value = true;
        emit('keep', cleanSkinName.value);
    }

    emit('update:open', false);
}

function handleEquip() {
    hasActed.value = true;
    emit('equip', cleanSkinName.value);
    handleClose();
}

function handleKeep() {
    hasActed.value = true;
    emit('keep', cleanSkinName.value);
    handleClose();
}

function handleSell() {
    hasActed.value = true;
    emit('sell', { rarity: rarity.value, skin: cleanSkinName.value });
    handleClose();
}
</script>

<template>
    <Dialog :open="open" @update:open="handleClose">
        <DialogContent
            :show-close-button="false"
            class="flex w-[92vw] max-w-sm flex-col gap-0 overflow-hidden rounded-3xl border border-border/80 bg-card p-0 shadow-2xl sm:max-w-md"
        >
            <!-- HEAD Section: Solid clean header, no glow -->
            <div
                class="relative z-20 flex shrink-0 items-center justify-between border-b border-border/60 bg-card px-6 py-4"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex size-8 items-center justify-center rounded-xl shadow-xs"
                        :style="{
                            backgroundColor: `${activeColor}20`,
                            color: activeColor,
                        }"
                    >
                        <Zap v-if="isHighRarity" class="size-4 animate-pulse" />
                        <Sparkles v-else class="size-4" />
                    </div>
                    <div>
                        <DialogTitle class="text-sm font-black text-foreground">
                            {{ $t('xpet.gacha.reveal_title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-[11px] font-semibold text-muted-foreground"
                        >
                            {{
                                $t(tier?.labelKey || 'xpet.gacha.rarity_common')
                            }}
                        </DialogDescription>
                    </div>
                </div>

                <button
                    type="button"
                    class="cursor-pointer rounded-full p-1.5 text-muted-foreground transition-colors hover:bg-muted/50 hover:text-foreground"
                    @click="handleClose"
                >
                    <X class="size-4" />
                </button>
            </div>

            <!-- CONTENT Section: Glow is strictly contained within this middle stage -->
            <div
                class="relative z-10 flex min-h-[330px] w-full cursor-pointer flex-col items-center justify-center overflow-hidden px-6 py-6 text-center select-none"
                @click="handleStageClick"
            >
                <!-- Stage Ambient Radial Glow (Strictly inside CONTENT) -->
                <div
                    class="pointer-events-none absolute inset-0 transition-all duration-700"
                    :style="{
                        background: `radial-gradient(circle at 50% 50%, ${activeColor}30 0%, ${activeColor}0c 65%, transparent 100%)`,
                    }"
                />

                <!-- High-Rarity Lightning Aura Flare (Strictly inside CONTENT) -->
                <div
                    v-if="isHighRarity && phase === 'shaking'"
                    class="pointer-events-none absolute inset-0 animate-pulse bg-radial from-white/25 via-transparent to-transparent"
                />

                <!-- Phase 1: Closed Box Ready / Rumble -->
                <div
                    v-if="phase === 'closed'"
                    class="relative z-10 flex flex-col items-center justify-center py-2"
                >
                    <div
                        class="gacha-box relative flex h-[160px] w-[150px] items-end justify-center sm:h-[180px] sm:w-[170px]"
                    >
                        <img
                            src="/images/xpet/ui/AdventDrawer_Open.png"
                            class="absolute inset-x-0 bottom-0 w-full object-contain drop-shadow-md"
                            alt=""
                        />
                        <img
                            :src="
                                tier?.closedAsset ||
                                '/images/xpet/ui/AdventDrawer_Closed-0.png'
                            "
                            class="gacha-front-panel absolute inset-x-0 bottom-0 z-10 w-full object-contain"
                            alt=""
                        />
                    </div>
                    <p
                        class="mt-3 animate-pulse text-xs font-bold text-muted-foreground"
                    >
                        {{ $t('xpet.gacha.tap_to_reveal') }}
                    </p>
                </div>

                <!-- Phase 2 & 3: Sliding Front Panel & Glowing Silhouette Rumble -->
                <div
                    v-else-if="phase === 'opening' || phase === 'shaking'"
                    class="relative z-10 flex flex-col items-center justify-center py-2"
                >
                    <div
                        class="gacha-box relative flex h-[160px] w-[150px] items-end justify-center sm:h-[180px] sm:w-[170px]"
                        :class="{
                            'gacha-front-slide':
                                phase === 'opening' || phase === 'shaking',
                        }"
                    >
                        <!-- Back Layer: Open Box Interior -->
                        <img
                            src="/images/xpet/ui/AdventDrawer_Open.png"
                            class="absolute inset-x-0 bottom-0 w-full object-contain drop-shadow-md"
                            alt=""
                        />

                        <!-- Silhouette popping inside with lightweight background aura -->
                        <div
                            class="relative flex items-end justify-center pb-[15%]"
                            :class="{
                                'gacha-cat-pop': phase === 'opening',
                                'gacha-vibrate': phase === 'shaking',
                            }"
                        >
                            <div
                                class="pointer-events-none absolute bottom-4 size-20 rounded-full opacity-60 blur-md"
                                :style="{ backgroundColor: activeColor }"
                            />
                            <img
                                :src="`/images/xpet/skins/${cleanSkinName}/left.png`"
                                class="relative z-10 w-[48%] object-contain brightness-0 contrast-125"
                                alt=""
                            />
                        </div>

                        <!-- Front Layer: Closed Panel that slides upward -->
                        <img
                            :src="
                                tier?.closedAsset ||
                                '/images/xpet/ui/AdventDrawer_Closed-0.png'
                            "
                            class="gacha-front-panel absolute inset-x-0 bottom-0 z-10 w-full object-contain"
                            alt=""
                        />
                    </div>
                </div>

                <!-- Phase 4: Full Companion Emergence & Result Info -->
                <div
                    v-else-if="phase === 'revealed'"
                    class="relative z-10 flex w-full animate-in flex-col items-center duration-300 zoom-in-90"
                >
                    <!-- Status Badge (New Discovery vs Duplicate) -->
                    <div class="mb-1">
                        <span
                            v-if="isNew"
                            class="inline-flex items-center gap-1 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-black tracking-wider text-emerald-600 uppercase shadow-2xs dark:text-emerald-400"
                        >
                            <Sparkles class="size-3" />
                            <span>{{ $t('xpet.gacha.new_unlock') }}</span>
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-black tracking-wider text-amber-600 uppercase shadow-2xs dark:text-amber-400"
                        >
                            <span>{{ $t('xpet.gacha.duplicate_tag') }}</span>
                        </span>
                    </div>

                    <!-- Live Animated Bobbing & Interactive Punching Sprite on TOP LAYER (z-20) -->
                    <div
                        class="pointer-events-auto relative z-20 flex items-center justify-center"
                        :style="{
                            marginBottom: `-${pedestalOverlapPx}px`,
                        }"
                    >
                        <XPet
                            :skin="cleanSkinName"
                            :frames="findSkin(cleanSkinName)?.frames"
                            :size="REVEAL_PET_SIZE"
                            :bob="true"
                            :interactive="true"
                            :show-reactions="false"
                        />
                    </div>

                    <!-- Attached Name Pedestal Pill Box (z-10, acts as the dock surface) -->
                    <div
                        class="relative z-10 flex flex-col items-center justify-center rounded-2xl border px-6 py-3 shadow-md"
                        :style="{
                            width: `${pedestalWidthPx}px`,
                            maxWidth: '92%',
                            borderColor: `${activeColor}45`,
                            backgroundColor: `${activeColor}18`,
                        }"
                    >
                        <h3
                            class="truncate text-center text-sm font-black tracking-tight sm:text-base"
                            :style="{ color: activeColor }"
                        >
                            {{ displayName }}
                        </h3>
                        <div class="mt-1 flex items-center gap-1.5">
                            <span
                                class="rounded-full border px-2.5 py-0.5 text-[10px] font-black tracking-wider uppercase shadow-2xs"
                                :style="{
                                    color: activeColor,
                                    borderColor: `${activeColor}40`,
                                    backgroundColor: `${activeColor}20`,
                                }"
                            >
                                {{ $t(`xpet.dex.rarity_${rarity}`) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FOOT Section: Solid clean footer, no glow -->
            <div
                v-if="phase === 'revealed'"
                class="relative z-20 flex shrink-0 flex-row items-center justify-end gap-2 border-t border-border/60 bg-card px-6 py-4"
            >
                <!-- IF DUPLICATE: Recycle / Sell Button (Primary Refund Action) + Equip Option -->
                <template v-if="!isNew">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="isClaiming || isSelling"
                        class="h-9.5 rounded-xl px-3.5 text-xs font-bold"
                        @click="handleEquip"
                    >
                        <Shirt class="mr-1.5 size-3.5" />
                        {{ $t('xpet.gacha.equip_now') }}
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        :disabled="isClaiming || isSelling"
                        class="h-9.5 rounded-xl bg-amber-500 px-4 text-xs font-black text-white shadow-sm hover:bg-amber-600 active:scale-95"
                        @click="handleSell"
                    >
                        <Coins class="mr-1.5 size-3.5" />
                        {{
                            $t('xpet.gacha.recycle_duplicate', {
                                amount: refundCoins,
                            })
                        }}
                    </Button>
                </template>

                <!-- IF NEW: Save to Dex (Secondary) + Equip Now (Primary) -->
                <template v-else>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="isClaiming"
                        class="h-9.5 rounded-xl px-3.5 text-xs font-bold"
                        @click="handleKeep"
                    >
                        <Check class="mr-1.5 size-3.5" />
                        {{ $t('xpet.gacha.save_to_collection') }}
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        :disabled="isClaiming"
                        class="h-9.5 rounded-xl bg-primary px-4 text-xs font-black text-primary-foreground shadow-sm hover:bg-primary/90 active:scale-95"
                        @click="handleEquip"
                    >
                        <Sparkles class="mr-1.5 size-3.5" />
                        {{ $t('xpet.gacha.equip_now') }}
                    </Button>
                </template>
            </div>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
@keyframes gacha-shake {
    0%,
    100% {
        transform: translate3d(0, 0, 0) rotate(0deg) scale(1);
    }
    15% {
        transform: translate3d(-3px, -2px, 0) rotate(-3deg) scale(1.05);
    }
    30% {
        transform: translate3d(3px, 2px, 0) rotate(3deg) scale(1.08);
    }
    45% {
        transform: translate3d(-4px, 1px, 0) rotate(-4deg) scale(1.1);
    }
    60% {
        transform: translate3d(4px, -2px, 0) rotate(4deg) scale(1.12);
    }
    75% {
        transform: translate3d(-2px, -3px, 0) rotate(-2deg) scale(1.14);
    }
    90% {
        transform: translate3d(2px, 2px, 0) rotate(2deg) scale(1.15);
    }
}

/* Front box panel slides up smoothly to reveal the companion inside */
@keyframes gacha-front-slide-up {
    0% {
        transform: translateY(0);
    }
    100% {
        transform: translateY(-108%);
    }
}

/* Companion silhouette pops into place */
@keyframes gacha-cat-pop {
    0% {
        transform: scale(0.4);
        opacity: 0;
    }
    55% {
        transform: scale(1.08);
        opacity: 1;
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
}

.gacha-box {
    perspective: 400px;
}

.gacha-front-panel {
    transform-origin: bottom center;
    transition: transform 0.5s cubic-bezier(0.34, 1.3, 0.64, 1);
}

.gacha-box.gacha-front-slide .gacha-front-panel {
    animation: gacha-front-slide-up 0.55s cubic-bezier(0.22, 1, 0.36, 1)
        forwards;
}

.gacha-cat-pop {
    animation: gacha-cat-pop 0.45s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}

.gacha-vibrate {
    animation: gacha-shake 0.16s infinite ease-in-out;
    will-change: transform;
}
</style>
