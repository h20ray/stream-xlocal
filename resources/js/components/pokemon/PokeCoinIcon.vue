<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    }>(),
    {
        size: 'md',
    },
);

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'xs':
            return 'w-3.5 h-3.5';
        case 'sm':
            return 'w-4 h-4';
        case 'lg':
            return 'w-6 h-6';
        case 'xl':
            return 'w-8 h-8';
        default:
            return 'w-5 h-5';
    }
});
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center drop-shadow-[0_2px_4px_rgba(234,179,8,0.4)]"
        :class="sizeClasses"
    >
        <svg class="h-full w-full" viewBox="0 0 32 32" fill="none">
            <!-- Outer Gold Ring -->
            <circle
                cx="16"
                cy="16"
                r="14.5"
                fill="url(#coinGoldGrad)"
                stroke="#F59E0B"
                stroke-width="1.5"
            />
            <!-- Inner Ring -->
            <circle
                cx="16"
                cy="16"
                r="11"
                fill="#FEF08A"
                fill-opacity="0.3"
                stroke="#D97706"
                stroke-width="1"
                stroke-dasharray="2 1.5"
            />
            <!-- Pokéball Symbol Center -->
            <path
                d="M7 16a9 9 0 0 1 18 0H19.8a3.8 3.8 0 0 0-7.6 0H7z"
                fill="#EF4444"
                stroke="#7F1D1D"
                stroke-width="0.8"
            />
            <path
                d="M7 16a9 9 0 0 0 18 0H19.8a3.8 3.8 0 0 1-7.6 0H7z"
                fill="#F8FAFC"
                stroke="#334155"
                stroke-width="0.8"
            />
            <circle
                cx="16"
                cy="16"
                r="3.2"
                fill="#FFFFFF"
                stroke="#0F172A"
                stroke-width="1"
            />
            <circle cx="16" cy="16" r="1.4" fill="#E2E8F0" />
            <!-- Shine Highlight -->
            <ellipse
                cx="12"
                cy="10"
                rx="3.5"
                ry="1.5"
                fill="#FFFFFF"
                fill-opacity="0.6"
                transform="rotate(-30 12 10)"
            />

            <defs>
                <linearGradient
                    id="coinGoldGrad"
                    x1="4"
                    y1="4"
                    x2="28"
                    y2="28"
                    gradientUnits="userSpaceOnUse"
                >
                    <stop stop-color="#FDE047" />
                    <stop offset="0.5" stop-color="#EAB308" />
                    <stop offset="1" stop-color="#CA8A04" />
                </linearGradient>
            </defs>
        </svg>
    </span>
</template>
