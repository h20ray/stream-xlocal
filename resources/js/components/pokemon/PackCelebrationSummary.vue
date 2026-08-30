<script setup lang="ts">
import {
    BookOpen,
    Check,
    PackageOpen,
    RotateCcw,
    Sparkles,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { PokemonCardData } from './CardHolo.vue';
import CardHolo from './CardHolo.vue';
import PokeCoinIcon from './PokeCoinIcon.vue';

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        cards: PokemonCardData[];
        isGodPack: boolean;
        remainingCoins: number;
        newCardsCount: number;
        packName: string;
        packCost: number;
        autoReveal?: boolean;
    }>(),
    {
        autoReveal: false,
    },
);

const emit = defineEmits<{
    (e: 'openAgain'): void;
    (e: 'changePack'): void;
    (e: 'viewBinder'): void;
    (e: 'inspect', card: PokemonCardData): void;
}>();

const canAffordAnother = computed(() => props.remainingCoins >= props.packCost);

// Card flip states: if autoReveal is true (skipped), start face-down; if manually revealed, start face-up!
const cardFlipped = ref<boolean[]>(props.cards.map(() => !props.autoReveal));
let revealTimers: number[] = [];

const isAboveFourDiamond = (card: PokemonCardData) => {
    const r = (card.rarity || '').trim().toLowerCase();

    return (
        r.includes('crown') ||
        r.includes('👑') ||
        r === '☆☆☆' ||
        r === '3-star' ||
        r === '☆☆' ||
        r === '2-star' ||
        r === '☆' ||
        r === '1-star' ||
        !!card.ex
    );
};

// Web Audio API for smooth card flips and rare shimmer chimes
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

const playFlipAudio = (isRare = false) => {
    try {
        const ctx = getAudioContext();

        if (!ctx) {
            return;
        }

        const now = ctx.currentTime;

        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(450, now);
        osc.frequency.exponentialRampToValueAtTime(180, now + 0.08);

        gain.gain.setValueAtTime(0.18, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.08);

        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now);
        osc.stop(now + 0.09);

        // High grade magical chime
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
                    now + idx * 0.04 + 0.28,
                );
                sOsc.connect(sGain);
                sGain.connect(ctx.destination);
                sOsc.start(now + idx * 0.04);
                sOsc.stop(now + idx * 0.04 + 0.29);
            });
        }
    } catch {}
};

const flipCard = (index: number) => {
    if (cardFlipped.value[index]) {
        return;
    }

    cardFlipped.value[index] = true;
    const card = props.cards[index];
    const isRare = card ? isAboveFourDiamond(card) : false;
    playFlipAudio(isRare);
};

const handleCardClick = (card: PokemonCardData, idx: number) => {
    if (!cardFlipped.value[idx]) {
        flipCard(idx);
    } else {
        emit('inspect', card);
    }
};

const startAutoRevealSequence = () => {
    let accumulatedDelay = 350; // Initial entrance delay

    props.cards.forEach((card, idx) => {
        const isRare = isAboveFourDiamond(card);
        // Extra suspense delay before high-grade cards
        const stepDelay = isRare ? 560 : 380;
        accumulatedDelay += stepDelay;

        const timer = window.setTimeout(() => {
            flipCard(idx);
        }, accumulatedDelay);
        revealTimers.push(timer);
    });
};

onMounted(() => {
    // Only run the timed flip sequence when the user skipped the manual reveal
    // (cards start face-down). When cards were revealed one-by-one they are
    // already face-up, so scheduling no-op timers would be pure waste.
    if (props.autoReveal) {
        startAutoRevealSequence();
    }
});

onUnmounted(() => {
    revealTimers.forEach((t) => clearTimeout(t));
    revealTimers = [];
});

const allCardsRevealed = computed(() => {
    return cardFlipped.value.length > 0 && cardFlipped.value.every((f) => f);
});

const getBreathGlowStyle = (card: PokemonCardData) => {
    const r = (card.rarity || '').trim().toLowerCase();

    if (r.includes('crown')) {
        return {
            '--breath-glow-color': 'rgba(250, 204, 21, 0.45)',
            '--breath-glow-color-intense': 'rgba(250, 204, 21, 0.8)',
        };
    }

    if (r === '☆☆☆' || r === '3-star') {
        return {
            '--breath-glow-color': 'rgba(217, 70, 239, 0.4)',
            '--breath-glow-color-intense': 'rgba(56, 189, 248, 0.75)',
        };
    }

    if (r === '☆☆' || r === '2-star') {
        return {
            '--breath-glow-color': 'rgba(251, 191, 36, 0.4)',
            '--breath-glow-color-intense': 'rgba(236, 72, 153, 0.7)',
        };
    }

    if (r === '☆' || r === '1-star') {
        return {
            '--breath-glow-color': 'rgba(56, 189, 248, 0.4)',
            '--breath-glow-color-intense': 'rgba(167, 139, 250, 0.7)',
        };
    }

    return {};
};
</script>

<template>
    <div
        class="mx-auto flex w-full max-w-5xl animate-in flex-col items-center pb-24 duration-500 zoom-in-95 fade-in md:pb-0"
    >
        <!-- Celebration Header -->
        <div class="mb-4 px-2 text-center sm:mb-6">
            <div
                v-if="isGodPack"
                class="mb-2 inline-flex animate-pulse items-center gap-1.5 rounded-full border border-yellow-400/90 bg-gradient-to-r from-amber-500/25 via-fuchsia-500/30 to-yellow-500/25 px-4 py-1.5 text-xs font-black tracking-widest text-yellow-300 uppercase shadow-[0_0_25px_rgba(250,204,21,0.55)] sm:mb-3 sm:gap-2 sm:px-5 sm:py-2 sm:text-sm"
            >
                <Sparkles class="h-4 w-4 fill-yellow-400 text-yellow-300" />
                <span>{{ t('ptcg.summary.god_pack_pull') }}</span>
                <Sparkles class="h-4 w-4 fill-yellow-400 text-yellow-300" />
            </div>

            <h2
                class="text-2xl font-black tracking-tight text-foreground sm:text-3xl md:text-4xl"
            >
                {{
                    isGodPack
                        ? t('ptcg.summary.ultra_rare_pull')
                        : t('ptcg.summary.pack_summary')
                }}
            </h2>
            <p
                class="mt-1 flex flex-wrap items-center justify-center gap-1.5 text-xs text-muted-foreground sm:text-sm"
            >
                <span>{{
                    t('ptcg.summary.from_pack', {
                        name: packName,
                    })
                }}</span>
                <template v-if="allCardsRevealed">
                    <span>•</span>
                    <Badge
                        v-if="newCardsCount > 0"
                        variant="outline"
                        class="animate-in gap-1 border-emerald-500/30 bg-emerald-500/15 text-xs text-emerald-300 duration-300 zoom-in-95 fade-in"
                    >
                        <Check class="h-3 w-3 text-emerald-400" />
                        <span>{{
                            t('ptcg.summary.new_cards_added', {
                                count: newCardsCount,
                                name: t(
                                    newCardsCount === 1
                                        ? 'ptcg.summary.new_cards_singular'
                                        : 'ptcg.summary.new_cards_plural',
                                ),
                            })
                        }}</span>
                    </Badge>
                    <span v-else class="animate-in duration-300 fade-in">{{
                        t('ptcg.summary.collection_updated')
                    }}</span>
                </template>
            </p>
        </div>

        <!-- Pulled Cards Display Grid -->
        <div
            class="mb-6 grid w-full justify-items-center gap-3 px-2 sm:mb-8 md:gap-5"
            :class="
                cards.length === 4
                    ? 'max-w-3xl grid-cols-2 sm:grid-cols-4 md:grid-cols-4'
                    : 'grid-cols-2 sm:grid-cols-3 md:grid-cols-5'
            "
        >
            <div
                v-for="(c, idx) in cards"
                :key="idx"
                class="flex flex-col items-center"
                :class="
                    cards.length === 5 && idx === 4
                        ? 'col-span-2 min-[640px]:col-span-1'
                        : ''
                "
                :style="{
                    animation: `cardEntrance 0.5s cubic-bezier(0.16, 1, 0.3, 1) ${idx * 70}ms both`,
                }"
            >
                <!-- Card Container with Breathing Animation for Cards Above 4-Diamond when revealed -->
                <div
                    class="relative transition-all duration-300"
                    :class="[
                        cardFlipped[idx] && isAboveFourDiamond(c)
                            ? 'card-breathing z-10'
                            : 'hover:scale-105',
                        !cardFlipped[idx] ? 'cursor-pointer' : '',
                    ]"
                    :style="
                        cardFlipped[idx] && isAboveFourDiamond(c)
                            ? getBreathGlowStyle(c)
                            : {}
                    "
                >
                    <!-- High-Rarity Ambient Pulsating Halo once flipped -->
                    <div
                        v-if="cardFlipped[idx] && isAboveFourDiamond(c)"
                        class="pointer-events-none absolute -inset-3 -z-10 animate-pulse rounded-3xl bg-gradient-to-r from-amber-400/35 via-fuchsia-400/30 to-sky-400/35 blur-lg"
                    ></div>

                    <CardHolo
                        :card="c"
                        size="sm"
                        :interactive="cardFlipped[idx]"
                        :flipped="cardFlipped[idx]"
                        :loop-border-glow="cardFlipped[idx]"
                        :show-quantity="cardFlipped[idx]"
                        :show-rarity-badge="false"
                        @click="handleCardClick(c, idx)"
                    />
                </div>
                <span
                    class="mt-2 max-w-[120px] truncate text-center text-[11px] font-bold transition-all duration-300 sm:max-w-[130px] sm:text-xs"
                    :class="[
                        !cardFlipped[idx]
                            ? 'translate-y-1 opacity-0'
                            : 'translate-y-0 opacity-100',
                        isAboveFourDiamond(c)
                            ? 'font-black text-amber-400'
                            : 'text-foreground',
                    ]"
                >
                    {{ c.name }}
                </span>
            </div>
        </div>

        <!-- Action Control Bar (Fixed Bottom on Mobile, Centered Inline on Desktop) -->
        <div
            class="pb-safe fixed inset-x-0 bottom-0 z-40 flex flex-wrap items-center justify-center gap-2 border-t border-border/80 bg-background/95 p-3 shadow-2xl backdrop-blur-xl sm:gap-3 md:relative md:inset-auto md:z-auto md:gap-3 md:rounded-2xl md:border md:bg-card/80 md:p-3"
        >
            <!-- Open Another Pack Button -->
            <Button
                size="default"
                class="gap-2 bg-gradient-to-r from-amber-500 via-yellow-400 to-amber-500 text-xs font-black tracking-wider text-amber-950 uppercase shadow-md hover:from-amber-400 hover:to-yellow-300 active:scale-95"
                :disabled="!canAffordAnother"
                @click="emit('openAgain')"
            >
                <PackageOpen class="h-4 w-4 text-amber-950" />
                <span>{{ t('ptcg.summary.open_another') }}</span>
                <div
                    class="flex items-center gap-1 rounded-full bg-amber-950/20 px-2 py-0.5 text-xs font-black"
                >
                    <PokeCoinIcon size="xs" />
                    <span>{{ packCost }}</span>
                </div>
            </Button>

            <!-- Change Booster Pack -->
            <Button
                variant="outline"
                size="default"
                class="gap-1.5 text-xs font-semibold"
                @click="emit('changePack')"
            >
                <RotateCcw class="h-3.5 w-3.5" />
                <span>{{ t('ptcg.summary.change_booster') }}</span>
            </Button>

            <!-- View Binder Button -->
            <Button
                variant="secondary"
                size="default"
                class="gap-1.5 text-xs font-semibold"
                @click="emit('viewBinder')"
            >
                <BookOpen class="h-3.5 w-3.5" />
                <span>{{ t('ptcg.summary.view_binder') }}</span>
            </Button>
        </div>
    </div>
</template>

<style scoped>
@keyframes cardEntrance {
    0% {
        opacity: 0;
        transform: translateY(20px) scale(0.9);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.card-breathing {
    animation: cardBreath 3.2s ease-in-out infinite;
    transform-origin: center center;
}

@keyframes cardBreath {
    0%,
    100% {
        transform: scale(1.02) translateY(0);
        filter: drop-shadow(
            0 2px 10px var(--breath-glow-color, rgba(245, 158, 11, 0.35))
        );
    }
    50% {
        transform: scale(1.06) translateY(-3px);
        filter: drop-shadow(
            0 6px 18px var(--breath-glow-color-intense, rgba(245, 158, 11, 0.6))
        );
    }
}
</style>
