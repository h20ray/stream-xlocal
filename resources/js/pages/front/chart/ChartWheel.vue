<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import type { WheelSlot } from '@/pages/front/chart/wheelGeometry';
import { CHART_WHEEL, getWheelSlots } from '@/pages/front/chart/wheelGeometry';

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

const { itemSize: ITEM_SIZE } = CHART_WHEEL;

interface PositionedArtwork extends WheelSlot {
    url: string;
}

const hasArtworks = computed(() => props.artworks.length > 0);

const positionedArtworks = computed<PositionedArtwork[]>(() => {
    const slots = getWheelSlots();
    const filled: string[] = [];

    for (let i = 0; i < CHART_WHEEL.totalSlots; i++) {
        filled.push(
            props.artworks.length
                ? props.artworks[i % props.artworks.length]
                : '',
        );
    }

    return slots.map((slot, i) => ({ ...slot, url: filled[i] }));
});
</script>

<template>
    <div
        ref="containerRef"
        class="pointer-events-none absolute inset-x-0 top-0 block h-[240px] sm:h-[290px] md:h-[340px]"
        aria-hidden="true"
    >
        <div class="wheel-mask size-full overflow-hidden">
            <div
                class="pointer-events-none absolute top-[20px] left-1/2 -ml-[600px] size-[1200px] origin-top scale-[0.65] sm:top-[40px] sm:scale-[0.85] md:top-[56px] md:scale-100"
            >
                <div
                    class="animate-wheel-spin pointer-events-none size-full"
                    :class="{ 'is-paused': !isVisible }"
                >
                    <Transition name="wheel-fade" mode="out-in">
                        <div
                            v-if="hasArtworks"
                            key="artworks"
                            class="size-full"
                        >
                            <img
                                v-for="(item, index) in positionedArtworks"
                                :key="`${item.url}-${index}`"
                                :src="item.url"
                                alt=""
                                :loading="isVisible ? 'eager' : 'lazy'"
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
                        <div v-else key="skeleton" class="size-full">
                            <div
                                v-for="(item, index) in positionedArtworks"
                                :key="index"
                                class="pointer-events-none absolute animate-pulse overflow-hidden rounded-[20px] border border-border/40 bg-muted/90 shadow-md backdrop-blur-md dark:border-white/10 dark:bg-neutral-800/90 dark:shadow-lg"
                                :style="{
                                    left: `${item.left}px`,
                                    top: `${item.top}px`,
                                    width: `${ITEM_SIZE}px`,
                                    height: `${ITEM_SIZE}px`,
                                    transform: `rotate(${item.angle}deg)`,
                                }"
                            >
                                <div
                                    class="flex size-full items-center justify-center bg-foreground/5"
                                >
                                    <AppLogoIcon
                                        class="size-7 text-foreground/30"
                                    />
                                </div>
                            </div>
                        </div>
                    </Transition>
                </div>
            </div>
        </div>
        <div
            class="pointer-events-none absolute inset-x-0 -bottom-1 h-32 bg-gradient-to-t from-background from-25% via-background/80 to-transparent"
        />
    </div>
</template>

<style scoped>
.wheel-mask {
    -webkit-mask-image: linear-gradient(
        to right,
        transparent 0px,
        black 28px,
        black calc(100% - 28px),
        transparent 100%
    );
    mask-image: linear-gradient(
        to right,
        transparent 0px,
        black 28px,
        black calc(100% - 28px),
        transparent 100%
    );
}

.wheel-fade-enter-active,
.wheel-fade-leave-active {
    transition: opacity 0.4s ease;
}

.wheel-fade-enter-from,
.wheel-fade-leave-to {
    opacity: 0;
}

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
