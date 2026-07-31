<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        value: number;
        duration?: number;
        class?: string;
        format?: (val: number) => string;
    }>(),
    {
        duration: 400,
        class: '',
        format: undefined,
    },
);

// Initialized directly to initial prop value — no animation on first mount
const displayValue = ref<number>(props.value);
let animationFrameId: number | null = null;

const formattedValue = computed(() => {
    if (props.format) {
        return props.format(displayValue.value);
    }

    return Math.round(displayValue.value).toLocaleString();
});

function animateTo(target: number) {
    if (animationFrameId !== null) {
        cancelAnimationFrame(animationFrameId);
        animationFrameId = null;
    }

    const start = displayValue.value;
    const diff = target - start;

    if (diff === 0) {
        return;
    }

    const startTime = performance.now();

    function step(now: number) {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / props.duration, 1);

        // Ease out cubic deceleration
        const ease = 1 - Math.pow(1 - progress, 3);

        displayValue.value = start + diff * ease;

        if (progress < 1) {
            animationFrameId = requestAnimationFrame(step);
        } else {
            displayValue.value = target;
            animationFrameId = null;
        }
    }

    animationFrameId = requestAnimationFrame(step);
}

watch(
    () => props.value,
    (newVal) => {
        animateTo(newVal);
    },
);

onUnmounted(() => {
    if (animationFrameId !== null) {
        cancelAnimationFrame(animationFrameId);
    }
});
</script>

<template>
    <span :class="props.class">
        {{ formattedValue }}
    </span>
</template>
