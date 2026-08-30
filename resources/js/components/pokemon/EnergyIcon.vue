<script setup lang="ts">
import { computed } from 'vue';
import { toEnergySlug } from '@/lib/ptcg/energy-map';

const props = withDefaults(
    defineProps<{
        type?: string | null;
        size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
        showLabel?: boolean;
    }>(),
    {
        type: 'Colorless',
        size: 'md',
        showLabel: false,
    },
);

const normalizedType = computed(() => toEnergySlug(props.type));

const iconSrc = computed(
    () => `/icons/card-aspects/${normalizedType.value}.svg`,
);

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'xs':
            return 'w-3.5 h-3.5';
        case 'sm':
            return 'w-4 h-4';
        case 'lg':
            return 'w-7 h-7';
        case 'xl':
            return 'w-8 h-8 md:w-9 md:h-9';
        default:
            return 'w-5 h-5';
    }
});
</script>

<template>
    <div class="inline-flex items-center gap-1.5">
        <img
            :src="iconSrc"
            :alt="type || 'Colorless'"
            :title="type || 'Colorless'"
            class="inline-block shrink-0 object-contain transition-transform select-none"
            :class="sizeClasses"
            loading="lazy"
            decoding="async"
        />
        <span
            v-if="showLabel"
            class="text-xs font-semibold tracking-wide text-foreground capitalize"
        >
            {{ type }}
        </span>
    </div>
</template>
