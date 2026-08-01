<script setup lang="ts">
import { TrendingUp } from '@lucide/vue';

defineProps<{
    count: number;
}>();
</script>

<template>
    <header
        class="relative overflow-hidden rounded-2xl border border-border bg-gradient-to-br from-primary/10 via-card to-card p-6 sm:p-8"
    >
        <div
            class="pointer-events-none absolute -top-16 -right-16 size-48 rounded-full bg-primary/10 blur-3xl"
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
