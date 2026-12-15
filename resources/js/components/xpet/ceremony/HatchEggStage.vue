<script setup lang="ts">
defineProps<{
    currentEggSprite: string;
    tapCount: number;
    isWobbling: boolean;
    isFlashing: boolean;
    eggPrompt: string;
}>();

const emit = defineEmits<{
    (e: 'tap'): void;
}>();
</script>

<template>
    <div class="relative z-10 flex flex-col items-center gap-4">
        <button
            type="button"
            :disabled="isFlashing"
            :aria-label="$t('xpet.hatch.tap_button')"
            class="group relative flex size-44 cursor-pointer items-center justify-center rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:cursor-default"
            @click="emit('tap')"
        >
            <img
                :src="currentEggSprite"
                :alt="$t('xpet.hatch.egg_alt')"
                class="size-36 object-contain drop-shadow-xl transition-transform duration-150 group-hover:scale-105 group-active:scale-95"
                :class="{
                    'hatch-egg-idle': !isWobbling,
                    'hatch-egg-wobble': isWobbling,
                }"
            />
        </button>

        <!-- 3-Tap Progress Dots -->
        <div class="flex items-center gap-2">
            <span
                v-for="step in 3"
                :key="step"
                class="h-2 rounded-full transition-all duration-300"
                :class="
                    tapCount >= step
                        ? 'w-6 bg-primary'
                        : 'w-2 bg-muted-foreground/30'
                "
            />
        </div>

        <p class="text-sm font-extrabold tracking-tight text-foreground">
            {{ eggPrompt }}
        </p>
    </div>
</template>

<style scoped>
.hatch-egg-idle {
    animation: eggFloat 2.2s ease-in-out infinite alternate;
}

.hatch-egg-wobble {
    animation: eggWobble 0.42s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
}

@keyframes eggFloat {
    from {
        transform: translateY(0px) rotate(-1.5deg);
    }
    to {
        transform: translateY(-6px) rotate(1.5deg);
    }
}

@keyframes eggWobble {
    0%,
    100% {
        transform: rotate(0deg) scale(1);
    }
    20% {
        transform: rotate(-14deg) scale(1.06, 0.94);
    }
    45% {
        transform: rotate(12deg) scale(0.95, 1.06);
    }
    70% {
        transform: rotate(-8deg) scale(1.03, 0.97);
    }
}

@media (prefers-reduced-motion: reduce) {
    .hatch-egg-idle,
    .hatch-egg-wobble {
        animation: none;
    }
}
</style>
