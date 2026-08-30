<script setup lang="ts">
import { computed, ref } from 'vue';
import type { BoosterPackData } from './BoosterPack.vue';
import BoosterPack from './BoosterPack.vue';

const props = defineProps<{
    packs: BoosterPackData[];
    selectedPackId: string;
    isOpening?: boolean;
}>();

const emit = defineEmits<{
    (e: 'select', packId: string): void;
    (e: 'buy', pack: BoosterPackData): void;
}>();

const currentIndex = computed(() => {
    const idx = props.packs.findIndex((p) => p.id === props.selectedPackId);

    return idx >= 0 ? idx : 0;
});

const selectPackIndex = (index: number) => {
    if (props.isOpening) {
        return;
    }

    const target = props.packs[index];

    if (target) {
        emit('select', target.id);
    }
};

const nextPack = () => {
    if (props.packs.length <= 1 || props.isOpening) {
        return;
    }

    const nextIdx = (currentIndex.value + 1) % props.packs.length;
    selectPackIndex(nextIdx);
};

const prevPack = () => {
    if (props.packs.length <= 1 || props.isOpening) {
        return;
    }

    const prevIdx =
        (currentIndex.value - 1 + props.packs.length) % props.packs.length;
    selectPackIndex(prevIdx);
};

// Calculate 3D transformation style for pack at index
const getPackStyle = (index: number) => {
    const total = props.packs.length;

    if (total === 1) {
        return {
            transform: 'translateX(0%) scale(1)',
            zIndex: 30,
            opacity: 1,
            filter: 'brightness(100%)',
            pointerEvents: 'auto' as const,
        };
    }

    let diff = index - currentIndex.value;

    // Handle wrapping for 3 or more items
    if (total >= 3) {
        if (diff < -Math.floor(total / 2)) {
            diff += total;
        }

        if (diff > Math.floor(total / 2)) {
            diff -= total;
        }
    }

    if (diff === 0) {
        // Front & Center Active Pack
        return {
            transform: 'translateX(0%) translateY(0px) scale(1)',
            zIndex: 30,
            opacity: 1,
            filter: 'brightness(100%)',
            pointerEvents: 'auto' as const,
        };
    } else if (diff === -1) {
        // Left Side Pack (Behind)
        return {
            transform: 'translateX(-62%) translateY(14px) scale(0.82)',
            zIndex: 15,
            opacity: 0.78,
            filter: 'brightness(72%)',
            pointerEvents: 'auto' as const,
        };
    } else if (diff === 1) {
        // Right Side Pack (Behind)
        return {
            transform: 'translateX(62%) translateY(14px) scale(0.82)',
            zIndex: 15,
            opacity: 0.78,
            filter: 'brightness(72%)',
            pointerEvents: 'auto' as const,
        };
    } else {
        // Far hidden packs
        const direction = diff > 0 ? 120 : -120;

        return {
            transform: `translateX(${direction}%) scale(0.65)`,
            zIndex: 5,
            opacity: 0,
            filter: 'brightness(50%)',
            pointerEvents: 'none' as const,
        };
    }
};

const getPackFloatClass = (index: number) => {
    const total = props.packs.length;

    if (total <= 1) {
        return 'pack-float-front';
    }

    let diff = index - currentIndex.value;

    if (total >= 3) {
        if (diff < -Math.floor(total / 2)) {
            diff += total;
        }

        if (diff > Math.floor(total / 2)) {
            diff -= total;
        }
    }

    if (diff === 0) {
        return 'pack-float-front';
    } else if (diff === -1) {
        return 'pack-float-back-left';
    } else if (diff === 1) {
        return 'pack-float-back-right';
    } else {
        return 'pack-float-back-far';
    }
};

const handlePackClick = (pack: BoosterPackData, index: number) => {
    if (props.isOpening) {
        return;
    }

    if (index === currentIndex.value) {
        // Clicked center front pack -> open purchase confirmation!
        emit('buy', pack);
    } else {
        // Clicked background/side pack -> smoothly rotate/bring to front!
        selectPackIndex(index);
    }
};

// Touch swipe gesture support for carousel
const touchStartX = ref<number | null>(null);

const onTouchStart = (e: TouchEvent) => {
    if (props.isOpening) {
        return;
    }

    touchStartX.value = e.touches[0].clientX;
};

const onTouchEnd = (e: TouchEvent) => {
    if (touchStartX.value === null || props.isOpening) {
        return;
    }

    const deltaX = e.changedTouches[0].clientX - touchStartX.value;

    if (deltaX > 45) {
        prevPack();
    } else if (deltaX < -45) {
        nextPack();
    }

    touchStartX.value = null;
};
</script>

<template>
    <div
        class="pack-carousel-container relative flex w-full touch-pan-y flex-col items-center justify-center py-1 select-none sm:py-2"
        @touchstart.passive="onTouchStart"
        @touchend="onTouchEnd"
    >
        <!-- 3D Carousel Stage Wrapper -->
        <div
            class="relative flex h-[280px] w-full max-w-2xl items-center justify-center sm:h-[330px] md:h-[370px] xl:h-[400px]"
        >
            <!-- Pack Items -->
            <div
                v-for="(pack, idx) in packs"
                :key="pack.id"
                class="absolute flex cursor-pointer flex-col items-center justify-center transition-all duration-400 [transition-timing-function:cubic-bezier(0.25,1,0.5,1)]"
                :style="getPackStyle(idx)"
                @click="handlePackClick(pack, idx)"
            >
                <!-- Booster Pack Graphic with Randomized Desynchronized Floating Physics -->
                <div
                    class="pack-floating-wrapper flex h-full w-full flex-col items-center justify-center"
                    :class="getPackFloatClass(idx)"
                >
                    <BoosterPack
                        :pack="pack"
                        :is-opening="idx === currentIndex && isOpening"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes floatFront {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

@keyframes floatBackLeft {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-5px);
    }
}

@keyframes floatBackRight {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-6px);
    }
}

@keyframes floatBackFar {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-4px);
    }
}

/* Front active center pack */
.pack-float-front {
    animation: floatFront 3.5s ease-in-out infinite;
    will-change: transform;
}

/* Left back pack: distinct cycle & offset phase */
.pack-float-back-left {
    animation: floatBackLeft 3.9s ease-in-out infinite;
    animation-delay: -1.3s;
    will-change: transform;
}

/* Right back pack: distinct cycle & offset phase */
.pack-float-back-right {
    animation: floatBackRight 4.4s ease-in-out infinite;
    animation-delay: -2.8s;
    will-change: transform;
}

/* Far hidden/extra back packs */
.pack-float-back-far {
    animation: floatBackFar 4.1s ease-in-out infinite;
    animation-delay: -0.7s;
    will-change: transform;
}
</style>
