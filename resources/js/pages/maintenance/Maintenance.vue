<template>
    <div class="relative h-screen w-screen overflow-hidden bg-black">
        <Hyperspeed :effect-options="effectOptions" class="absolute inset-0" />

        <div
            class="pointer-events-none absolute inset-0 z-10 flex flex-col items-center justify-center text-center"
        >
            <div class="flex flex-col items-center gap-6 px-6">
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 backdrop-blur-md"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-6 w-6 text-white"
                        >
                            <path
                                d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z"
                            />
                            <path d="m14.5 12.5 2-2" />
                            <path d="m11.5 9.5 2-2" />
                            <path d="m8.5 6.5 2-2" />
                            <path d="m17.5 15.5 2-2" />
                        </svg>
                    </div>
                    <span
                        class="text-lg font-semibold tracking-tight text-white"
                        >{{ siteTitle }}</span
                    >
                </div>

                <h1
                    class="text-3xl font-bold tracking-tight text-white sm:text-4xl"
                >
                    {{ $t('common.maintenance.title') }}
                </h1>

                <p class="max-w-md text-base text-white/70">
                    {{ $t('common.maintenance.message') }}
                </p>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import Hyperspeed from './Hyperspeed.vue';

const root = document.getElementById('maintenance');
const siteTitle = root?.dataset.title ?? 'Stream xLocal';

const effectOptions = {
    onSpeedUp: () => {},
    onSlowDown: () => {},
    distortion: 'turbulentDistortion',
    length: 400,
    roadWidth: 10,
    islandWidth: 2,
    lanesPerRoad: 4,
    fov: 90,
    fovSpeedUp: 150,
    speedUp: 2,
    carLightsFade: 0.4,
    totalSideLightSticks: 20,
    lightPairsPerRoadWay: 40,
    shoulderLinesWidthPercentage: 0.05,
    brokenLinesWidthPercentage: 0.1,
    brokenLinesLengthPercentage: 0.5,
    lightStickWidth: [0.12, 0.5] as [number, number],
    lightStickHeight: [1.3, 1.7] as [number, number],
    movingAwaySpeed: [60, 80] as [number, number],
    movingCloserSpeed: [-120, -160] as [number, number],
    carLightsLength: [400 * 0.03, 400 * 0.2] as [number, number],
    carLightsRadius: [0.05, 0.14] as [number, number],
    carWidthPercentage: [0.3, 0.5] as [number, number],
    carShiftX: [-0.8, 0.8] as [number, number],
    carFloorSeparation: [0, 5] as [number, number],
    colors: {
        roadColor: 0x080808,
        islandColor: 0x0a0a0a,
        background: 0x000000,
        shoulderLines: 0xffffff,
        brokenLines: 0xffffff,
        leftCars: [0xd856bf, 0x6750a2, 0xc247ac],
        rightCars: [0x03b3c3, 0x0e5ea5, 0x324555],
        sticks: 0x03b3c3,
    },
};
</script>

<style scoped>
:deep(canvas) {
    display: block;
}
</style>
