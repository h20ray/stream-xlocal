<script setup lang="ts">
import { TrendingUp } from '@lucide/vue';

defineProps<{
    count: number;
}>();
</script>

<template>
    <header
        class="animate-header-enter relative overflow-hidden rounded-2xl border border-border bg-gradient-to-bl from-primary/15 via-card/90 to-card p-6 backdrop-blur-md sm:p-8"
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
                <TrendingUp class="size-3.5" />
                {{ $t('front.chart.badge') }}
            </div>
            <h1
                class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl"
            >
                {{ $t('front.chart.title') }}
            </h1>
            <p class="max-w-xl text-sm text-muted-foreground sm:text-base">
                {{ $t('front.chart.subtitle') }}
            </p>
            <p
                v-if="count > 0"
                class="text-xs font-medium tracking-wider text-muted-foreground/70 uppercase"
            >
                {{ $t('front.chart.tracked', { count }) }}
            </p>
        </div>
    </header>
</template>

<style scoped>
@keyframes header-enter {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.99);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.animate-header-enter {
    animation: header-enter 0.45s cubic-bezier(0.16, 1, 0.3, 1) 0.1s backwards;
}
</style>
