<script setup lang="ts">
import {
    FastForward,
    RotateCw,
    Sparkles,
    Volume2,
    VolumeX,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import CardHolo from './CardHolo.vue';
import type { PokemonCardData } from './CardHolo.vue';
import RarityBadge from './RarityBadge.vue';

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        cards: PokemonCardData[];
        isGodPack?: boolean;
    }>(),
    {
        isGodPack: false,
    },
);

const emit = defineEmits<{
    (e: 'completed', details: { skipped: boolean }): void;
    (e: 'inspect', card: PokemonCardData): void;
    (e: 'card-revealed', card: PokemonCardData, index: number): void;
    (
        e: 'card-change',
        payload: { card: PokemonCardData | null; isFlipped: boolean },
    ): void;
}>();

// Sound effects state
const isMuted = ref(false);
let audioCtx: AudioContext | null = null;

const getAudioContext = () => {
    if (typeof window === 'undefined') {
        return null;
    }

    if (!audioCtx) {
        const AudioCtxClass =
            window.AudioContext ||
            (window as unknown as { webkitAudioContext: typeof AudioContext })
                .webkitAudioContext;

        if (AudioCtxClass) {
            audioCtx = new AudioCtxClass();
        }
    }

    if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }

    return audioCtx;
};

// Web Audio sound synthesizer
const playSwipeSound = () => {
    if (isMuted.value) {
        return;
    }

    try {
        const ctx = getAudioContext();

        if (!ctx) {
            return;
        }

        const now = ctx.currentTime;

        // Soft air whoosh
        const bufferSize = ctx.sampleRate * 0.18;
        const noiseBuffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
        const output = noiseBuffer.getChannelData(0);

        for (let i = 0; i < bufferSize; i++) {
            output[i] = Math.random() * 2 - 1;
        }

        const whiteNoise = ctx.createBufferSource();
        whiteNoise.buffer = noiseBuffer;

        const filter = ctx.createBiquadFilter();
        filter.type = 'bandpass';
        filter.frequency.setValueAtTime(600, now);
        filter.frequency.exponentialRampToValueAtTime(2400, now + 0.05);
        filter.frequency.exponentialRampToValueAtTime(300, now + 0.16);
        filter.Q.setValueAtTime(2.0, now);

        const gainNode = ctx.createGain();
        gainNode.gain.setValueAtTime(0.01, now);
        gainNode.gain.linearRampToValueAtTime(0.35, now + 0.03);
        gainNode.gain.exponentialRampToValueAtTime(0.001, now + 0.17);

        whiteNoise.connect(filter);
        filter.connect(gainNode);
        gainNode.connect(ctx.destination);

        whiteNoise.start(now);
        whiteNoise.stop(now + 0.18);
    } catch {}
};

const playFlipSound = (isRare = false) => {
    if (isMuted.value) {
        return;
    }

    try {
        const ctx = getAudioContext();

        if (!ctx) {
            return;
        }

        const now = ctx.currentTime;

        // Card snap click
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(800, now);
        osc.frequency.exponentialRampToValueAtTime(180, now + 0.08);

        gain.gain.setValueAtTime(0.25, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.08);

        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now);
        osc.stop(now + 0.09);

        // Rare shimmer sparkle chime
        if (isRare) {
            const freqs = [587.33, 880, 1174.66, 1760];
            freqs.forEach((freq, idx) => {
                const sOsc = ctx.createOscillator();
                const sGain = ctx.createGain();
                sOsc.type = 'sine';
                sOsc.frequency.setValueAtTime(freq, now + idx * 0.04);

                sGain.gain.setValueAtTime(0.12, now + idx * 0.04);
                sGain.gain.exponentialRampToValueAtTime(
                    0.001,
                    now + idx * 0.04 + 0.25,
                );

                sOsc.connect(sGain);
                sGain.connect(ctx.destination);
                sOsc.start(now + idx * 0.04);
                sOsc.stop(now + idx * 0.04 + 0.26);
            });
        }
    } catch {}
};

// State of cards
const currentIndex = ref(0);
// Card flipped state for each card (false = face-down, true = face-up / revealed)
const cardFlipped = ref<boolean[]>(props.cards.map(() => false));
const isDismissing = ref(false);
const dismissDirection = ref<'left' | 'right' | 'up'>('right');

// Dragging / Gesture state
const isDragging = ref(false);
const dragStartX = ref(0);
const dragStartY = ref(0);
const dragOffsetX = ref(0);
const dragOffsetY = ref(0);
const lastMoveTime = ref(0);
const velocityX = ref(0);
const velocityY = ref(0);

// Dismiss/complete timeouts, tracked so they can be cleared on unmount
let dismissTimer: ReturnType<typeof setTimeout> | null = null;
let completeTimer: ReturnType<typeof setTimeout> | null = null;

// Active card
const currentCard = computed(() => props.cards[currentIndex.value] || null);
const isCurrentFlipped = computed(
    () => cardFlipped.value[currentIndex.value] ?? false,
);
const totalCards = computed(() => props.cards.length);
const isLastCard = computed(() => currentIndex.value >= totalCards.value - 1);

// High rarity check for premium aura and breathing effects
const isCardHighRarity = (card: PokemonCardData | null) => {
    if (!card) {
        return false;
    }

    const r = (card.rarity || '').trim().toLowerCase();

    return (
        r.includes('crown') ||
        r.includes('☆☆') ||
        r.includes('☆') ||
        r.includes('◊◊◊◊') ||
        !!card.ex
    );
};

// Primary button action (flips card open if face-down, advances to next if revealed)
const handlePrimaryAction = () => {
    if (!isCurrentFlipped.value) {
        toggleFlip();
    } else {
        dismissCurrentCard('right');
    }
};

// Transform calculation for the active dragging card or stack cards
const getStackCardStyle = (index: number) => {
    if (index < currentIndex.value) {
        // Already dismissed
        return {
            display: 'none',
        };
    }

    const stackOffset = index - currentIndex.value;

    if (stackOffset === 0) {
        // Active top card
        const zIndex = 30;

        if (isDismissing.value) {
            // Dismiss fly-away animation
            const dirMultiplier =
                dismissDirection.value === 'left'
                    ? -1
                    : dismissDirection.value === 'right'
                      ? 1
                      : 0;
            const transY =
                dismissDirection.value === 'up' ? -450 : dragOffsetY.value * 2;
            const transX = dirMultiplier * 550;
            const rotZ = dirMultiplier * 28;

            return {
                transform: `translate3d(${transX}px, ${transY}px, 0px) rotateZ(${rotZ}deg) scale(0.92)`,
                transformOrigin: '50% 90%',
                opacity: 0,
                transition:
                    'transform 0.42s cubic-bezier(0.2, 0.9, 0.3, 1), opacity 0.38s ease-in',
                zIndex,
                pointerEvents: 'none' as const,
            };
        }

        if (isDragging.value) {
            const rotZ = (dragOffsetX.value / 18).toFixed(2);

            return {
                transform: `translate3d(${dragOffsetX.value}px, ${dragOffsetY.value}px, 0px) rotateZ(${rotZ}deg) scale(1.03)`,
                transformOrigin: '50% 90%',
                transition: 'none',
                zIndex,
                cursor: 'grabbing',
            };
        }

        // Settled top card
        return {
            transform: 'translate3d(0px, 0px, 0px) rotateZ(0deg) scale(1)',
            transformOrigin: '50% 90%',
            transition: 'transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1)',
            zIndex,
        };
    }

    // Background cards in the fanned stack (Pokéos 3D Fan layout)
    // Staggered rightward horizontal offset and slight positive rotation
    const baseOffsetX = Math.min(stackOffset * 14, 56); // 14px, 28px, 42px, 56px
    const baseRotateZ = Math.min(stackOffset * 2.5, 10); // 2.5deg, 5.0deg, 7.5deg, 10deg
    const baseScale = 1 - stackOffset * 0.015;
    const zIndex = 25 - stackOffset;

    return {
        transform: `translate3d(${baseOffsetX}px, 0px, 0px) rotateZ(${baseRotateZ}deg) scale(${baseScale})`,
        transformOrigin: '50% 90%',
        transition: 'transform 0.35s cubic-bezier(0.25, 1, 0.5, 1)',
        zIndex,
        pointerEvents: 'none' as const,
    };
};

// Flip action on top card
const toggleFlip = () => {
    if (isDismissing.value || !currentCard.value) {
        return;
    }

    const isNowFlipped = !cardFlipped.value[currentIndex.value];
    cardFlipped.value[currentIndex.value] = isNowFlipped;

    if (isNowFlipped) {
        const isRare = isCardHighRarity(currentCard.value);
        playFlipSound(isRare);
        emit('card-revealed', currentCard.value, currentIndex.value);
    }
};

// Dismiss / swipe to next card
const dismissCurrentCard = (direction: 'left' | 'right' | 'up' = 'right') => {
    if (isDismissing.value || currentIndex.value >= totalCards.value) {
        return;
    }

    // If discarding while not yet flipped, mark as revealed
    if (currentCard.value && !cardFlipped.value[currentIndex.value]) {
        cardFlipped.value[currentIndex.value] = true;
        emit('card-revealed', currentCard.value, currentIndex.value);
    }

    isDismissing.value = true;
    dismissDirection.value = direction;
    playSwipeSound();

    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        try {
            navigator.vibrate(20);
        } catch {}
    }

    dismissTimer = setTimeout(() => {
        dismissTimer = null;
        currentIndex.value++;
        isDismissing.value = false;
        dragOffsetX.value = 0;
        dragOffsetY.value = 0;

        if (currentIndex.value >= totalCards.value) {
            completeTimer = setTimeout(() => {
                completeTimer = null;
                emit('completed', { skipped: false });
            }, 300);
        }
    }, 380);
};

// Fast Reveal All / Skip
const revealAll = () => {
    emit('completed', { skipped: true });
};

// Pointer / Mouse / Touch Gestures Engine
const handlePointerDown = (e?: MouseEvent | TouchEvent) => {
    if (!e || isDismissing.value || currentIndex.value >= totalCards.value) {
        return;
    }

    getAudioContext();
    const isTouch = 'touches' in e;
    const clientX = isTouch
        ? (e.touches[0]?.clientX ?? 0)
        : (e as MouseEvent).clientX;
    const clientY = isTouch
        ? (e.touches[0]?.clientY ?? 0)
        : (e as MouseEvent).clientY;

    isDragging.value = true;
    dragStartX.value = clientX;
    dragStartY.value = clientY;
    dragOffsetX.value = 0;
    dragOffsetY.value = 0;
    lastMoveTime.value = performance.now();
    velocityX.value = 0;
    velocityY.value = 0;
};

const handlePointerMove = (e?: MouseEvent | TouchEvent) => {
    if (!e || !isDragging.value || isDismissing.value) {
        return;
    }

    const isTouch = 'touches' in e;
    const clientX = isTouch
        ? (e.touches[0]?.clientX ?? 0)
        : (e as MouseEvent).clientX;
    const clientY = isTouch
        ? (e.touches[0]?.clientY ?? 0)
        : (e as MouseEvent).clientY;

    const now = performance.now();
    const dt = Math.max(1, now - lastMoveTime.value);

    const deltaX = clientX - dragStartX.value;
    const deltaY = clientY - dragStartY.value;

    velocityX.value = (deltaX - dragOffsetX.value) / dt;
    velocityY.value = (deltaY - dragOffsetY.value) / dt;

    dragOffsetX.value = deltaX;
    dragOffsetY.value = deltaY;
    lastMoveTime.value = now;
};

const handlePointerUp = () => {
    if (!isDragging.value || isDismissing.value) {
        return;
    }

    isDragging.value = false;

    const absX = Math.abs(dragOffsetX.value);
    const absY = Math.abs(dragOffsetY.value);
    const flickSpeedX = Math.abs(velocityX.value);

    // When on back position (face-down), any swipe or tap flips it open to reveal
    if (!isCurrentFlipped.value) {
        dragOffsetX.value = 0;
        dragOffsetY.value = 0;
        toggleFlip();

        return;
    }

    // When card is already revealed:
    // 1. Click / Tap detection (minimal movement under 8px) -> Enlarge and show detailed card
    if (absX < 8 && absY < 8) {
        dragOffsetX.value = 0;
        dragOffsetY.value = 0;
        inspectCurrent();

        return;
    }

    // 2. Swipe / Drag threshold check -> Discard card and advance to next card
    const swipeThreshold = 75; // px
    const isFlick = flickSpeedX > 0.45;

    if (
        absX > swipeThreshold ||
        isFlick ||
        dragOffsetY.value < -swipeThreshold
    ) {
        if (dragOffsetY.value < -swipeThreshold && absX < swipeThreshold) {
            dismissCurrentCard('up');
        } else {
            const dir = dragOffsetX.value < 0 ? 'left' : 'right';
            dismissCurrentCard(dir);
        }
    } else {
        // Snap back to center
        dragOffsetX.value = 0;
        dragOffsetY.value = 0;
    }
};

const inspectCurrent = () => {
    if (currentCard.value) {
        emit('inspect', currentCard.value);
    }
};

onMounted(() => {
    window.addEventListener('pointerup', handlePointerUp);
    window.addEventListener('touchend', handlePointerUp);
});

onUnmounted(() => {
    window.removeEventListener('pointerup', handlePointerUp);
    window.removeEventListener('touchend', handlePointerUp);

    if (dismissTimer !== null) {
        clearTimeout(dismissTimer);
        dismissTimer = null;
    }

    if (completeTimer !== null) {
        clearTimeout(completeTimer);
        completeTimer = null;
    }

    if (audioCtx) {
        audioCtx.close().catch(() => {});
        audioCtx = null;
    }
});

// Auto-advance guard & card change emission
watch(currentIndex, (idx) => {
    if (idx >= totalCards.value) {
        emit('completed', { skipped: false });
    }
});

watch(
    [currentIndex, () => cardFlipped.value[currentIndex.value]],
    () => {
        emit('card-change', {
            card: currentCard.value || null,
            isFlipped: isCurrentFlipped.value,
        });
    },
    { immediate: true },
);
</script>

<template>
    <div
        class="relative flex w-full flex-col items-center justify-center py-2 select-none"
    >
        <!-- Top Toolbar: Progress, God Pack callout, Sound toggle, and Skip -->
        <div
            class="mb-4 flex w-full max-w-lg items-center justify-between px-3 sm:mb-6 sm:px-0"
        >
            <!-- God Pack or Pack Counter Pill -->
            <div class="flex items-center gap-2">
                <div
                    v-if="isGodPack"
                    class="inline-flex animate-bounce items-center gap-1.5 rounded-full bg-gradient-to-r from-amber-500 via-fuchsia-500 to-yellow-400 px-3 py-1 text-[10px] font-black tracking-widest text-yellow-950 uppercase shadow-md sm:text-xs"
                >
                    <Sparkles class="h-3 w-3 animate-spin" />
                    <span>{{ t('ptcg.card_stack.god_pack') }}</span>
                </div>

                <div
                    class="flex items-center gap-1.5 rounded-full border border-border/80 bg-card/70 px-3 py-1 text-xs font-bold text-foreground shadow-sm backdrop-blur-md"
                >
                    <span class="text-amber-400">{{
                        t('ptcg.card_stack.card_label')
                    }}</span>
                    <span>{{ Math.min(currentIndex + 1, totalCards) }}</span>
                    <span class="text-muted-foreground">/</span>
                    <span class="text-muted-foreground">{{ totalCards }}</span>
                </div>
            </div>

            <!-- Dots Indicator -->
            <div class="flex items-center gap-1.5">
                <div
                    v-for="(_, idx) in cards"
                    :key="idx"
                    class="h-2 rounded-full transition-all duration-300"
                    :class="[
                        idx === currentIndex
                            ? 'w-6 bg-amber-400 shadow-[0_0_8px_rgba(251,191,36,0.8)]'
                            : idx < currentIndex
                              ? 'w-2 bg-emerald-400/80'
                              : 'w-2 bg-muted-foreground/30',
                    ]"
                ></div>
            </div>

            <!-- Quick Skip & Mute Buttons -->
            <div class="flex items-center gap-1.5">
                <Button
                    variant="ghost"
                    size="icon"
                    class="h-8 w-8 rounded-full text-muted-foreground hover:text-foreground"
                    :title="
                        isMuted
                            ? t('ptcg.card_stack.unmute_audio')
                            : t('ptcg.card_stack.mute_audio')
                    "
                    @click="isMuted = !isMuted"
                >
                    <VolumeX v-if="isMuted" class="h-4 w-4" />
                    <Volume2 v-else class="h-4 w-4" />
                </Button>

                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1 rounded-full border-border/80 bg-card/60 px-3 text-xs font-semibold text-muted-foreground shadow-sm backdrop-blur-md hover:bg-accent hover:text-foreground"
                    @click="revealAll"
                >
                    <FastForward class="h-3.5 w-3.5" />
                    <span>{{ t('ptcg.card_stack.skip') }}</span>
                </Button>
            </div>
        </div>

        <!-- 3D Fanned Stack Presentation Arena -->
        <div
            class="relative flex h-[420px] w-full max-w-sm items-center justify-center sm:h-[480px] sm:max-w-md"
            style="perspective: 1200px; touch-action: none"
        >
            <!-- Background Radial Glow Aura (Changes color dynamically if active card is rare) -->
            <div
                class="pointer-events-none absolute -inset-8 -z-10 rounded-full blur-3xl transition-all duration-700"
                :class="[
                    isCardHighRarity(currentCard)
                        ? 'scale-110 bg-gradient-to-tr from-amber-500/35 via-fuchsia-500/25 to-yellow-400/35 opacity-90'
                        : 'scale-100 bg-gradient-to-tr from-amber-500/20 via-primary/10 to-indigo-500/20 opacity-60',
                ]"
            ></div>

            <!-- The Stack of Cards (Rendered back-to-front by index) -->
            <div
                v-for="(card, index) in cards"
                :key="card.id + index"
                class="absolute inset-0 m-auto flex h-fit w-fit items-center justify-center select-none"
                :style="getStackCardStyle(index)"
                @mousedown.prevent="
                    index === currentIndex ? handlePointerDown($event) : null
                "
                @mousemove.prevent="
                    index === currentIndex ? handlePointerMove($event) : null
                "
                @touchstart.passive="
                    index === currentIndex ? handlePointerDown($event) : null
                "
                @touchmove.passive="
                    index === currentIndex ? handlePointerMove($event) : null
                "
            >
                <div
                    class="relative transition-all duration-300"
                    :class="[
                        index === currentIndex
                            ? 'cursor-grab active:cursor-grabbing'
                            : '',
                        index === currentIndex &&
                        cardFlipped[index] &&
                        isCardHighRarity(card)
                            ? 'animate-premium-breathe'
                            : '',
                    ]"
                >
                    <!-- Front card breathing premium aurora flare when high rarity -->
                    <div
                        v-if="
                            index === currentIndex &&
                            cardFlipped[index] &&
                            isCardHighRarity(card)
                        "
                        class="animate-premium-glow pointer-events-none absolute -inset-6 -z-10 rounded-3xl bg-gradient-to-tr from-amber-400/40 via-fuchsia-400/35 to-yellow-300/40 blur-xl"
                    ></div>

                    <!-- Holographic 3D Card (Clean static display in stack without hover tilt/glare) -->
                    <CardHolo
                        :card="card"
                        size="custom"
                        class="h-[340px] w-[244px] sm:h-[400px] sm:w-[286px]"
                        :interactive="false"
                        :flipped="cardFlipped[index]"
                        :show-quantity="false"
                        :show-rarity-badge="false"
                        :enable-gyroscope="false"
                    />
                </div>
            </div>
        </div>

        <!-- Dynamic Gesture Guide & Bottom Action Bar -->
        <div class="mt-4 flex flex-col items-center space-y-3 sm:mt-6">
            <!-- Active Card Rarity and Name (if revealed) -->
            <div class="flex h-7 items-center justify-center gap-2">
                <Transition name="fade" mode="out-in">
                    <div
                        v-if="currentCard && isCurrentFlipped"
                        :key="currentCard.id"
                        class="flex items-center gap-2"
                    >
                        <RarityBadge
                            v-if="currentCard.rarity"
                            :rarity="currentCard.rarity"
                            size="sm"
                        />
                        <span class="text-sm font-bold text-foreground">{{
                            currentCard.name
                        }}</span>
                        <span
                            class="text-[11px] font-semibold text-amber-400/80"
                            >{{ t('ptcg.card_stack.enlarge_hint') }}</span
                        >
                    </div>
                    <div
                        v-else
                        class="flex animate-pulse items-center gap-1.5 text-xs font-semibold text-amber-400/90"
                    >
                        <span>{{ t('ptcg.card_stack.flip_hint') }}</span>
                    </div>
                </Transition>
            </div>

            <!-- Bottom Interactive Controls -->
            <div class="flex items-center gap-3">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-9 gap-1.5 rounded-full border-border/80 bg-card/70 px-4 text-xs font-bold text-foreground shadow-sm backdrop-blur-md hover:bg-accent"
                    @click="toggleFlip"
                >
                    <RotateCw class="h-3.5 w-3.5 text-amber-400" />
                    <span>{{
                        isCurrentFlipped
                            ? t('ptcg.card_stack.flip_back')
                            : t('ptcg.card_stack.flip_face')
                    }}</span>
                </Button>

                <Button
                    size="sm"
                    class="h-9 gap-1.5 rounded-full bg-gradient-to-r from-amber-500 to-yellow-400 px-5 text-xs font-black text-amber-950 shadow-md hover:from-amber-400 hover:to-yellow-300 active:scale-95"
                    @click="handlePrimaryAction"
                >
                    <template v-if="!isCurrentFlipped">
                        <Sparkles
                            class="h-3.5 w-3.5 animate-pulse text-amber-950"
                        />
                        <span>{{ t('ptcg.card_stack.reveal_card') }}</span>
                        <span>✨</span>
                    </template>
                    <template v-else-if="isLastCard">
                        <span>{{ t('ptcg.card_stack.view_summary') }}</span>
                        <span>✨</span>
                    </template>
                    <template v-else>
                        <span>{{ t('ptcg.card_stack.next_card') }}</span>
                        <span>👉</span>
                    </template>
                </Button>
            </div>

            <!-- Helpful swipe gesture hint text -->
            <p class="text-[11px] text-muted-foreground/80">
                {{ t('ptcg.card_stack.swipe_hint') }}
            </p>
        </div>
    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition:
        opacity 0.2s ease,
        transform 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
    transform: translateY(4px);
}

.fade-prism-enter-active,
.fade-prism-leave-active {
    transition: opacity 1.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.fade-prism-enter-from,
.fade-prism-leave-to {
    opacity: 0;
}

@keyframes premiumBreathe {
    0%,
    100% {
        transform: scale(1) translateY(0px);
        filter: drop-shadow(0 14px 28px rgba(0, 0, 0, 0.5));
    }
    50% {
        transform: scale(1.03) translateY(-6px);
        filter: drop-shadow(0 20px 36px rgba(251, 191, 36, 0.45));
    }
}

@keyframes premiumGlow {
    0%,
    100% {
        opacity: 0.5;
        transform: scale(0.96);
    }
    50% {
        opacity: 0.95;
        transform: scale(1.12);
    }
}

.animate-premium-breathe {
    animation: premiumBreathe 3.2s ease-in-out infinite;
}

.animate-premium-glow {
    animation: premiumGlow 3.2s ease-in-out infinite;
}
</style>
