<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    class?: HTMLAttributes['class'];
    variant?: 'player' | 'muted' | 'subtle';
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'muted',
});
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        xml:space="preserve"
        viewBox="0 0 19843.74 19843.74"
        :class="
            cn(
                'size-full',
                props.variant === 'player'
                    ? 'text-foreground/75 dark:text-foreground/80'
                    : 'text-muted-foreground/35 dark:text-muted-foreground/40',
                props.class,
            )
        "
        fill="currentColor"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="m10072.53 14131.21 5698.18-5950.91-6653.29 1256.22-2518.7 2779.05-2086.76-1909.49L0 11158v2399.81l2388.37 2080.1L0 17961.7v1882.04h3971.54l1919.91-2096.45 2318.24 2096.45h8756.08z"
        />
    </svg>
</template>
