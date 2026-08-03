<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
import { CHART_WHEEL, getWheelSlots } from '@/pages/front/chart/wheelGeometry';

withDefaults(
    defineProps<{
        count?: number;
    }>(),
    {
        count: 10,
    },
);

const { itemSize: ITEM_SIZE } = CHART_WHEEL;
const wheelSlots = getWheelSlots();
</script>

<template>
    <div class="relative -mx-6 -mt-6 overflow-x-clip pt-6">
        <!-- Spinning Wheel Skeleton -->
        <div
            class="pointer-events-none absolute inset-x-0 top-0 block h-[240px] overflow-hidden sm:h-[290px] md:h-[340px]"
            aria-hidden="true"
        >
            <div
                class="pointer-events-none absolute top-[20px] left-1/2 -ml-[600px] size-[1200px] origin-top scale-[0.65] sm:top-[40px] sm:scale-[0.85] md:top-[56px] md:scale-100"
            >
                <div class="animate-wheel-spin pointer-events-none size-full">
                    <Skeleton
                        v-for="(slot, index) in wheelSlots"
                        :key="index"
                        shimmer
                        class="pointer-events-none absolute rounded-[20px] shadow-md"
                        :style="{
                            left: `${slot.left}px`,
                            top: `${slot.top}px`,
                            width: `${ITEM_SIZE}px`,
                            height: `${ITEM_SIZE}px`,
                            transform: `rotate(${slot.angle}deg)`,
                        }"
                    />
                </div>
            </div>
            <div
                class="pointer-events-none absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-background from-20% via-background/60 to-transparent"
            />
        </div>

        <div
            class="relative mx-auto flex w-full max-w-3xl flex-col gap-6 px-6 pb-16 md:pt-24"
        >
            <!-- Header Title Skeleton -->
            <div class="flex flex-col gap-2">
                <Skeleton shimmer class="h-8 w-48 rounded-md" />
                <Skeleton shimmer class="h-4 w-72 rounded-md" />
            </div>

            <!-- Chart Rows Skeleton -->
            <div class="flex flex-col gap-3">
                <div
                    v-for="i in count"
                    :key="i"
                    class="flex items-center gap-4 rounded-xl border bg-card/60 p-3"
                >
                    <!-- Rank badge -->
                    <Skeleton shimmer class="h-6 w-6 rounded-md" />
                    <!-- Artwork thumb -->
                    <Skeleton shimmer class="size-12 rounded-lg" />
                    <!-- Title & Artist -->
                    <div class="flex-1 space-y-2">
                        <Skeleton shimmer class="h-4 w-2/5 rounded" />
                        <Skeleton shimmer class="h-3 w-1/4 rounded" />
                    </div>
                    <!-- Play button / Stat -->
                    <Skeleton shimmer class="h-8 w-16 rounded-lg" />
                </div>
            </div>
        </div>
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

@media (prefers-reduced-motion: reduce) {
    .animate-wheel-spin {
        animation-play-state: paused;
    }
}
</style>
