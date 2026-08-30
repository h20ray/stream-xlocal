<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue';
import type { PokemonCardData } from './CardHolo.vue';

export interface BoosterPackData {
    id: string;
    name: string;
    expansion_id: string;
    expansion_name?: string;
    image: string;
    total_cards?: number;
    owned_cards?: number;
    completion_pct?: number;
    featured_cards?: PokemonCardData[];
}

const props = withDefaults(
    defineProps<{
        pack: BoosterPackData;
        isOpening?: boolean;
    }>(),
    {
        isOpening: false,
    },
);

const isShaking = ref(false);
const isTorn = ref(false);
const packImageSrc = ref(
    props.pack.image || '/images/webp/packs/a1-charizard.webp',
);

let ripTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.pack,
    (newPack) => {
        packImageSrc.value =
            newPack?.image || '/images/webp/packs/a1-charizard.webp';
        isTorn.value = false;
        isShaking.value = false;
    },
    { deep: true, immediate: true },
);

// Only shake and tear when isOpening prop is explicitly set to true after purchase confirmation!
watch(
    () => props.isOpening,
    (opening) => {
        if (opening) {
            isShaking.value = true;

            if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
                try {
                    navigator.vibrate([40, 50, 70]);
                } catch {}
            }

            ripTimer = setTimeout(() => {
                isTorn.value = true;
                isShaking.value = false;
            }, 450);
        } else {
            isShaking.value = false;
            isTorn.value = false;
        }
    },
);

const handleImageError = () => {
    packImageSrc.value = '/images/webp/packs/a1-charizard.webp';
};

onUnmounted(() => {
    if (ripTimer !== null) {
        clearTimeout(ripTimer);
        ripTimer = null;
    }
});
</script>

<template>
    <div
        class="booster-pack-wrapper group relative flex h-full w-full cursor-pointer touch-manipulation flex-col items-center justify-center select-none"
    >
        <!-- Booster Pack Body Container (pure pack artwork) -->
        <div
            class="relative flex h-full w-full flex-col items-center justify-center transition-all duration-300"
            :class="{
                'animate-shake scale-105': isShaking,
                'scale-100': !isShaking && !isTorn,
                'pointer-events-none scale-110 opacity-0 transition-all duration-500':
                    isTorn,
            }"
        >
            <!-- Pack Artwork Image with true alpha silhouette drop-shadow -->
            <img
                :src="packImageSrc"
                :alt="pack.name + ' Booster Pack'"
                class="pointer-events-none h-full max-h-[310px] w-auto max-w-full object-contain drop-shadow-[0_12px_22px_rgba(0,0,0,0.6)] transition-all duration-300 select-none group-hover:drop-shadow-[0_16px_30px_rgba(0,0,0,0.75),0_0_22px_rgba(245,158,11,0.4)] sm:max-h-[360px] md:max-h-[400px]"
                @error="handleImageError"
            />
        </div>

        <!-- Rip Burst Light Flash (appears during tear) -->
        <div
            v-if="isShaking"
            class="pointer-events-none absolute inset-0 m-auto h-36 w-36 animate-ping rounded-full bg-yellow-300/40 blur-3xl sm:h-48 sm:w-48"
        ></div>
    </div>
</template>

<style scoped>
@keyframes packShake {
    0%,
    100% {
        transform: rotate(0deg) scale(1.05);
    }
    20% {
        transform: rotate(-4deg) scale(1.06);
    }
    40% {
        transform: rotate(4deg) scale(1.07);
    }
    60% {
        transform: rotate(-4deg) scale(1.06);
    }
    80% {
        transform: rotate(4deg) scale(1.07);
    }
}

.animate-shake {
    animation: packShake 0.45s ease-in-out infinite;
}
</style>
