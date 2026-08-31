<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        frequency?: string | null;
        size?: 'sm' | 'default';
    }>(),
    {
        frequency: null,
        size: 'default',
    },
);

type BandType = 'fm' | 'am' | 'online';

const band = computed<BandType>(() => {
    if (!props.frequency) {
        return 'online';
    }

    const upper = props.frequency.toUpperCase();

    if (upper.includes('FM') || upper.includes('MHZ')) {
        return 'fm';
    }

    if (
        upper.includes('AM') ||
        upper.includes('KHZ') ||
        upper.includes('MW') ||
        upper.includes('SW')
    ) {
        return 'am';
    }

    // Bare numeric frequency (e.g. "95.6") defaults to FM.
    if (/^[\d.]+$/.test(upper.trim())) {
        return 'fm';
    }

    return 'online';
});

const badgeClasses = computed(() => {
    switch (band.value) {
        case 'fm':
            return 'border-sky-500/25 bg-sky-500/10 text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300';
        case 'am':
            return 'border-amber-500/25 bg-amber-500/10 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300';
        case 'online':
        default:
            return 'border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300';
    }
});

const sizeClasses = computed(() => {
    return props.size === 'sm'
        ? 'px-1.5 py-0.5 text-[10px] tracking-wide'
        : 'px-2 py-0.5 text-xs';
});
</script>

<template>
    <span
        v-if="frequency"
        class="inline-flex items-center justify-center rounded-full border font-medium whitespace-nowrap transition-colors"
        :class="[badgeClasses, sizeClasses]"
    >
        {{ frequency }}
    </span>
</template>
