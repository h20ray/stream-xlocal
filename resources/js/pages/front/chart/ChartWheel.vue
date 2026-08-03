<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps<{
    artworks: string[];
}>();

const containerRef = ref<HTMLElement | null>(null);
const isVisible = ref(true);
let observer: IntersectionObserver | null = null;

onMounted(() => {
    if (
        typeof window !== 'undefined' &&
        'IntersectionObserver' in window &&
        containerRef.value
    ) {
        observer = new IntersectionObserver(
            ([entry]) => {
                isVisible.value = entry.isIntersecting;
            },
            { threshold: 0 },
        );
        observer.observe(containerRef.value);
    }
});

onUnmounted(() => {
    observer?.disconnect();
});

const TOTAL_SLOTS = 20;
const RADIUS = 560;
const CONTAINER_SIZE = 1200;
const ITEM_SIZE = 88;
const CENTER = CONTAINER_SIZE / 2;

interface PositionedArtwork {
    url: string;
    angle: number;
    left: number;
    top: number;
}

const positionedArtworks = computed<PositionedArtwork[]>(() => {
    if (!props.artworks.length) {
        return [];
    }

    const filled: string[] = [];

    for (let i = 0; i < TOTAL_SLOTS; i++) {
        filled.push(props.artworks[i % props.artworks.length]);
    }

    return filled.map((url, i) => {
        const angle = i * (360 / TOTAL_SLOTS);
        const rad = (angle * Math.PI) / 180;
        const left = CENTER + RADIUS * Math.sin(rad) - ITEM_SIZE / 2;
        const top = CENTER - RADIUS * Math.cos(rad) - ITEM_SIZE / 2;

        return {
            url,
            angle,
            left,
            top,
        };
    });
});
</script>

<template>
    <div
        ref="containerRef"
        class="pointer-events-none absolute inset-x-0 top-0 block h-[240px] overflow-hidden sm:h-[290px] md:h-[340px]"
        aria-hidden="true"
    >
        <div
            class="pointer-events-none absolute top-[20px] left-1/2 -ml-[600px] size-[1200px] origin-top scale-[0.65] sm:top-[40px] sm:scale-[0.85] md:top-[56px] md:scale-100"
        >
            <div
                class="animate-wheel-spin pointer-events-none size-full"
                :class="{ 'is-paused': !isVisible }"
            >
                <img
                    v-for="(item, index) in positionedArtworks"
                    :key="`${item.url}-${index}`"
                    :src="item.url"
                    alt=""
                    loading="lazy"
                    class="pointer-events-none absolute rounded-[20px] object-cover shadow-[0_16px_34px_-16px_rgba(0,0,0,0.45)]"
                    :style="{
                        left: `${item.left}px`,
                        top: `${item.top}px`,
                        width: `${ITEM_SIZE}px`,
                        height: `${ITEM_SIZE}px`,
                        transform: `rotate(${item.angle}deg)`,
                    }"
                />
            </div>
        </div>
        <div
            class="pointer-events-none absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-background from-20% via-background/60 to-transparent"
        />
    </div>
</template>

<style scoped>
@keyframes wheel-spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.animate-wheel-spin {
    animation: wheel-spin 120s linear infinite;
    will-change: transform;
}

.animate-wheel-spin.is-paused {
    animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
    .animate-wheel-spin {
        animation-play-state: paused;
    }
}
</style>
