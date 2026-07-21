<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 512 512"
        fill="none"
        :class="className"
        v-bind="$attrs"
    >
        <g stroke="currentColor" stroke-width="28" stroke-linecap="round">
            <line x1="156" y1="200" x2="156" y2="312" />
            <line x1="206" y1="140" x2="206" y2="372" />
            <line x1="256" y1="80" x2="256" y2="432" />
            <line x1="306" y1="140" x2="306" y2="372" />
            <line x1="356" y1="200" x2="356" y2="312" />
        </g>
        <circle cx="256" cy="256" r="220" stroke="currentColor" stroke-width="16" stroke-dasharray="24 16" opacity="0.7"/>
    </svg>
</template>
