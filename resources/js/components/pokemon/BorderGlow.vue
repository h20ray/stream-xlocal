<script setup lang="ts">
import { computed } from 'vue';

interface BorderGlowProps {
    className?: string;
    borderRadius?: number | string;
    duration?: number;
    size?: number;
    colors?: string[];
    loop?: boolean;
}

const props = withDefaults(defineProps<BorderGlowProps>(), {
    className: '',
    borderRadius: 'inherit',
    duration: 3.2,
    size: 2.5,
    colors: () => ['#fde047', '#f59e0b', '#fbbf24'],
    loop: true,
});

const borderRadiusStyle = computed(() => {
    if (typeof props.borderRadius === 'number') {
        return `${props.borderRadius}px`;
    }

    return props.borderRadius || 'inherit';
});

const beamGradient = computed(() => {
    const c0 = props.colors[0] || '#fde047';
    const c1 = props.colors[1] || '#f59e0b';
    const c2 = props.colors[2] || '#fbbf24';

    return `conic-gradient(from 0deg, transparent 0deg, transparent 50deg, ${c0} 75deg, ${c1} 90deg, ${c2} 105deg, transparent 130deg, transparent 360deg)`;
});
</script>

<template>
    <div
        class="border-glow-wrapper pointer-events-none absolute inset-0 overflow-visible transition-opacity duration-700 ease-out"
        :class="[props.className, props.loop ? 'opacity-100' : 'opacity-0']"
        :style="{
            borderRadius: borderRadiusStyle,
        }"
    >
        <!-- Sharp Laser Border Trace Line with Radiant Drop-Shadow Halo -->
        <div
            class="border-beam-mask absolute inset-0 overflow-hidden"
            :style="{
                borderRadius: borderRadiusStyle,
                padding: `${props.size}px`,
                filter: 'drop-shadow(0 0 6px rgba(253, 224, 71, 0.9)) drop-shadow(0 0 14px rgba(245, 158, 11, 0.6))',
            }"
        >
            <div
                class="border-beam-spinner absolute -inset-[150%]"
                :style="{
                    animationDuration: `${props.duration}s`,
                    background: beamGradient,
                }"
            />
        </div>

        <!-- Soft Secondary Ambient Bloom on Border -->
        <div
            class="border-beam-mask absolute inset-0 overflow-hidden"
            :style="{
                borderRadius: borderRadiusStyle,
                padding: `${props.size + 1.5}px`,
                filter: 'blur(2px)',
                opacity: 0.75,
            }"
        >
            <div
                class="border-beam-spinner absolute -inset-[150%]"
                :style="{
                    animationDuration: `${props.duration}s`,
                    background: beamGradient,
                }"
            />
        </div>

        <!-- Content slot if wrapped around an element -->
        <div
            v-if="$slots.default"
            class="relative z-[1] flex flex-col"
            :style="{ borderRadius: borderRadiusStyle }"
        >
            <slot />
        </div>
    </div>
</template>

<style scoped>
.border-beam-mask {
    mask:
        linear-gradient(#fff 0 0) content-box,
        linear-gradient(#fff 0 0);
    -webkit-mask:
        linear-gradient(#fff 0 0) content-box,
        linear-gradient(#fff 0 0);
    mask-composite: exclude;
    -webkit-mask-composite: xor;
}

.border-beam-spinner {
    animation: border-beam-spin 3.2s linear infinite;
    will-change: transform;
}

@keyframes border-beam-spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>
