<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
import ChartWheel from '@/pages/front/chart/ChartWheel.vue';

withDefaults(
    defineProps<{
        count?: number;
    }>(),
    {
        count: 10,
    },
);
</script>

<template>
    <div class="relative -mx-6 -mt-6 overflow-x-clip pt-6">
        <!-- Spinning Wheel Skeleton -->
        <ChartWheel :artworks="[]" />

        <div
            class="relative mx-auto flex w-full max-w-3xl flex-col gap-6 px-6 pb-16 md:pt-24"
        >
            <!-- Header Card Skeleton -->
            <header
                class="relative overflow-hidden rounded-2xl border border-border bg-gradient-to-bl from-primary/15 via-card/90 to-card p-6 backdrop-blur-md sm:p-8"
            >
                <div
                    class="pointer-events-none absolute -top-24 -right-24 size-64 rounded-full bg-primary/15 blur-3xl"
                />
                <div
                    class="pointer-events-none absolute -top-24 -left-24 size-64 rounded-full bg-primary/5 blur-3xl"
                />
                <div class="relative flex flex-col gap-3">
                    <div
                        class="inline-flex w-fit items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary"
                    >
                        <Skeleton shimmer class="size-3.5 rounded-full" />
                        <Skeleton shimmer class="h-3 w-20 rounded" />
                    </div>
                    <Skeleton
                        shimmer
                        class="h-8 w-44 rounded-lg sm:h-10 sm:w-52"
                    />
                    <Skeleton shimmer class="h-5 w-full max-w-xl rounded-md" />
                    <Skeleton shimmer class="h-4 w-32 rounded-md" />
                </div>
            </header>

            <!-- Chart Rows Skeleton -->
            <div class="flex flex-col gap-2">
                <div
                    v-for="i in count"
                    :key="i"
                    class="flex w-full items-center gap-3 rounded-xl border border-border/50 bg-card/50 p-2.5 sm:gap-4 sm:p-3"
                >
                    <!-- Rank badge -->
                    <div class="flex w-6 shrink-0 justify-center sm:w-8">
                        <Skeleton shimmer class="h-5 w-4 rounded" />
                    </div>
                    <!-- Movement indicator -->
                    <div class="flex w-9 shrink-0 justify-center">
                        <Skeleton shimmer class="h-4 w-6 rounded" />
                    </div>
                    <!-- Artwork thumb -->
                    <Skeleton
                        shimmer
                        class="size-11 shrink-0 rounded-md sm:size-12"
                    />
                    <!-- Title & Artist -->
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <Skeleton shimmer class="h-4 w-2/5 rounded" />
                        <Skeleton shimmer class="h-3 w-1/4 rounded" />
                    </div>
                    <!-- Play count -->
                    <div
                        class="flex shrink-0 flex-col items-end gap-1 text-right"
                    >
                        <Skeleton shimmer class="h-4 w-12 rounded" />
                        <Skeleton shimmer class="h-2.5 w-8 rounded" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

