<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import type { PokemonCardData } from './CardHolo.vue';

const props = withDefaults(
    defineProps<{
        cards: PokemonCardData[];
        visible?: boolean;
    }>(),
    {
        visible: true,
    },
);

// Fallback face-down placeholder cards shown while fetching or before cards load
const placeholderCards: PokemonCardData[] = Array.from(
    { length: 8 },
    (_, i) => ({
        id: `placeholder-${i}`,
        name: 'Pokémon Card',
        set_code: 'loading',
        image: '/images/card-back.jpg',
    }),
);

const shuffledCardList = ref<PokemonCardData[]>(placeholderCards);

const shuffleCards = (items: PokemonCardData[]) => {
    const list = [...items];

    for (let i = list.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [list[i], list[j]] = [list[j], list[i]];
    }

    return list;
};

watch(
    () => props.cards,
    (newCards) => {
        if (!newCards || newCards.length === 0) {
            shuffledCardList.value = placeholderCards;

            return;
        }

        shuffledCardList.value = shuffleCards(newCards);
    },
    { immediate: true },
);

// Duplicate the randomized card list so the marquee loops seamlessly without any hitch
const displayCards = computed(() => {
    const list =
        shuffledCardList.value.length > 0
            ? shuffledCardList.value
            : placeholderCards;

    // Ensure we have enough items for continuous marquee scroll
    if (list.length < 5) {
        return [...list, ...list, ...list, ...list];
    }

    return [...list, ...list];
});

const handleImageError = (e: Event) => {
    const target = e.target as HTMLImageElement;

    if (target && !target.src.endsWith('/images/card-back.jpg')) {
        target.src = '/images/card-back.jpg';
    }
};
</script>

<template>
    <div
        v-if="visible"
        class="featured-cards-callout-container pointer-events-auto relative flex flex-col items-center transition-all duration-300 select-none"
    >
        <!-- Speech Bubble Body with Framed Window Clipping -->
        <div
            class="callout-bubble group relative flex h-20 w-[280px] cursor-default items-start overflow-hidden rounded-2xl border-2 border-white/90 bg-white/85 px-0 pt-1.5 shadow-[0_10px_30px_rgba(0,0,0,0.14),0_2px_8px_rgba(0,0,0,0.06)] backdrop-blur-xl sm:h-24 sm:w-[340px] sm:pt-2 md:w-[390px] dark:border-slate-700/90 dark:bg-slate-900/90 dark:shadow-[0_12px_35px_rgba(0,0,0,0.5)]"
        >
            <!-- Edge Fade Masks (Left & Right) -->
            <div
                class="pointer-events-none absolute inset-y-0 left-0 z-10 w-6 bg-gradient-to-r from-white/95 via-white/60 to-transparent sm:w-8 dark:from-slate-900/95 dark:via-slate-900/60"
            ></div>
            <div
                class="pointer-events-none absolute inset-y-0 right-0 z-10 w-6 bg-gradient-to-l from-white/95 via-white/60 to-transparent sm:w-8 dark:from-slate-900/95 dark:via-slate-900/60"
            ></div>

            <!-- Auto-Scrolling Marquee Track -->
            <div
                class="marquee-track flex w-max items-start gap-2 group-hover:[animation-play-state:paused] sm:gap-2.5"
            >
                <div
                    v-for="(card, index) in displayCards"
                    :key="card.id + '-' + index"
                    class="card-thumb group/thumb relative aspect-[63/88] h-28 shrink-0 cursor-default overflow-hidden rounded-md bg-slate-800 bg-cover bg-center shadow-[0_4px_10px_rgba(0,0,0,0.25)] transition-all duration-200 hover:z-30 hover:scale-105 sm:h-34"
                    :style="{ backgroundImage: 'url(/images/card-back.jpg)' }"
                    :title="
                        card.name +
                        (card.rarity ? ' (' + card.rarity + ')' : '')
                    "
                >
                    <img
                        :src="
                            card.image ||
                            card.image_png ||
                            '/images/card-back.jpg'
                        "
                        :alt="card.name"
                        class="h-full w-full object-cover transition-transform duration-200 group-hover/thumb:scale-105"
                        loading="lazy"
                        @error="handleImageError"
                    />
                    <!-- Subtle holographic sheen on hover -->
                    <div
                        class="pointer-events-none absolute inset-0 bg-gradient-to-tr from-transparent via-white/30 to-transparent opacity-0 transition-opacity duration-200 group-hover/thumb:opacity-100"
                    ></div>
                </div>
            </div>
        </div>

        <!-- Speech Bubble Pointer / Downward Tail -->
        <div
            class="callout-tail relative -mt-0.5 flex h-3 w-5 items-center justify-center overflow-hidden"
        >
            <div
                class="h-3 w-3 -translate-y-1.5 rotate-45 border-r-2 border-b-2 border-white/90 bg-white/85 shadow-sm backdrop-blur-xl dark:border-slate-700/90 dark:bg-slate-900/90"
            ></div>
        </div>
    </div>
</template>

<style scoped>
@keyframes marqueeScroll {
    0% {
        transform: translateX(0);
    }
    100% {
        transform: translateX(-50%);
    }
}

.marquee-track {
    animation: marqueeScroll 24s linear infinite;
    will-change: transform;
}

/* Cards are angled/tilted from top-down so name and artwork stay anchored at top while bottom is clipped */
.card-thumb {
    transform: rotate(-6deg);
    transform-origin: top center;
}

/* Touch devices: pause on active touch */
.callout-bubble:active .marquee-track {
    animation-play-state: paused;
}
</style>
