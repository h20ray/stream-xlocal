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
        viewBox="8320 12680 4340 4340"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="M9584.73 12786.59h-855.06l1338.61 1981.38v11.8l-1474.24 2134.7h896.34l996.58-1533.21h23.59l1014.28 1533.21h866.86zm1633.46 1627.56 1043.76-1627.56h-843.26l-625.08 1020.18z"
        />
    </svg>
</template>
