<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import BorderGlow from './BorderGlow.vue';
import NewMedalRibbon from './NewMedalRibbon.vue';
import RarityBadge from './RarityBadge.vue';

export interface PokemonCardData {
    id: string;
    name: string;
    set_code: string;
    set_name?: string;
    pack?: string | null;
    rarity?: string | null;
    type?: string;
    subtype?: string | null;
    stage?: string | null;
    health?: number | null;
    attacks?: any;
    ability?: any;
    retreat?: number | null;
    evolves_from?: string | null;
    weakness?: string | null;
    deck_builder_nr?: string | null;
    flavour_text?: string | null;
    artist?: string | null;
    pack_points?: number | null;
    image?: string | null;
    image_png?: string | null;
    quantity?: number;
    is_new?: boolean;
    is_owned?: boolean;
    ex?: boolean;
}

const props = withDefaults(
    defineProps<{
        card: PokemonCardData;
        interactive?: boolean;
        flipped?: boolean;
        showQuantity?: boolean;
        showRarityBadge?: boolean;
        dimmedWhenUnowned?: boolean;
        enableGyroscope?: boolean;
        size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl' | 'custom';
        loopBorderGlow?: boolean;
    }>(),
    {
        interactive: true,
        flipped: true,
        showQuantity: true,
        showRarityBadge: true,
        dimmedWhenUnowned: false,
        enableGyroscope: false,
        size: 'md',
        loopBorderGlow: false,
    },
);

const emit = defineEmits<{
    (e: 'click', card: PokemonCardData): void;
}>();

// 3D Tilt & Lighting state with Spring Lerp Interpolation
const cardRef = ref<HTMLElement | null>(null);
const isHovered = ref(false);
const isTouchActive = ref(false);

const targetRotateX = ref(0);
const targetRotateY = ref(0);
const targetScale = ref(1);
const targetFlip = ref(props.flipped ? 0 : 180);

const currentRotateX = ref(0);
const currentRotateY = ref(0);
const currentScale = ref(1);
const currentFlip = ref(props.flipped ? 0 : 180);

const glareX = ref(50);
const glareY = ref(50);
const glareOpacity = ref(0);
const polarAngle = ref(135);
const edgeFactor = ref(0);
const backgroundX = ref(50);
const backgroundY = ref(50);

let animId: number | null = null;

// Watch for flipped prop changes to initiate smooth flip physics
watch(
    () => props.flipped,
    (val) => {
        targetFlip.value = val ? 0 : 180;
        startPhysicsLoop();
    },
);

const animatePhysics = () => {
    // Asymmetric spring damping: Snappy when interacted, smoother when returning/flipping
    const tiltFactor = isHovered.value || isTouchActive.value ? 0.16 : 0.08;
    const flipFactor = 0.12;
    const scaleFactor = isHovered.value || isTouchActive.value ? 0.15 : 0.09;

    currentRotateX.value +=
        (targetRotateX.value - currentRotateX.value) * tiltFactor;
    currentRotateY.value +=
        (targetRotateY.value - currentRotateY.value) * tiltFactor;
    currentScale.value +=
        (targetScale.value - currentScale.value) * scaleFactor;
    currentFlip.value += (targetFlip.value - currentFlip.value) * flipFactor;

    const isMoving =
        Math.abs(targetRotateX.value - currentRotateX.value) > 0.02 ||
        Math.abs(targetRotateY.value - currentRotateY.value) > 0.02 ||
        Math.abs(targetScale.value - currentScale.value) > 0.002 ||
        Math.abs(targetFlip.value - currentFlip.value) > 0.05;

    if (isHovered.value || isTouchActive.value || isMoving) {
        animId = requestAnimationFrame(animatePhysics);
    } else {
        currentRotateX.value = targetRotateX.value;
        currentRotateY.value = targetRotateY.value;
        currentScale.value = targetScale.value;
        currentFlip.value = targetFlip.value;
        animId = null;
    }
};

const startPhysicsLoop = () => {
    if (animId === null) {
        animId = requestAnimationFrame(animatePhysics);
    }
};

const handlePointerMove = (e: MouseEvent | TouchEvent) => {
    if (!props.interactive || !cardRef.value || currentFlip.value > 80) {
        return;
    }

    const rect = cardRef.value.getBoundingClientRect();
    const isTouch = 'touches' in e;
    const clientX = isTouch ? e.touches[0].clientX : (e as MouseEvent).clientX;
    const clientY = isTouch ? e.touches[0].clientY : (e as MouseEvent).clientY;

    if (isTouch) {
        isTouchActive.value = true;
    } else {
        isHovered.value = true;
    }

    const x = Math.max(0, Math.min(rect.width, clientX - rect.left));
    const y = Math.max(0, Math.min(rect.height, clientY - rect.top));

    const percentX = (x / rect.width) * 100;
    const percentY = (y / rect.height) * 100;

    const centerX = percentX - 50;
    const centerY = percentY - 50;

    // Intensity multiplier based on card rarity tier
    const tiltMultiplier =
        rarityTier.value === 'star_3'
            ? 1.35
            : rarityTier.value === 'crown'
              ? 1.2
              : 1.0;

    targetRotateX.value = -(centerY / 50) * 14 * tiltMultiplier;
    targetRotateY.value = (centerX / 50) * 14 * tiltMultiplier;
    targetScale.value = isTouch ? 1.03 : 1.05;

    glareX.value = percentX;
    glareY.value = percentY;
    glareOpacity.value = 0.55;

    // Calculate polar angle from center in clockwise degrees
    let deg = Math.atan2(centerY, centerX) * (180 / Math.PI) + 90;

    if (deg < 0) {
        deg += 360;
    }

    polarAngle.value = deg;

    // Edge proximity factor (0 in center, 1 near border)
    const dist = Math.hypot(centerX, centerY) / 50;
    edgeFactor.value = Math.min(1, dist);

    backgroundX.value = 50 + (centerX / 50) * 20;
    backgroundY.value = 50 + (centerY / 50) * 20;

    startPhysicsLoop();
};

const handlePointerLeave = () => {
    if (!props.interactive) {
        return;
    }

    isHovered.value = false;
    isTouchActive.value = false;
    targetRotateX.value = 0;
    targetRotateY.value = 0;
    targetScale.value = 1;
    glareOpacity.value = 0;
    edgeFactor.value = 0;
    backgroundX.value = 50;
    backgroundY.value = 50;

    startPhysicsLoop();
};

// Gyroscope / DeviceOrientation Support for Mobile & Tablet Tilt
const isOrientationAttached = ref(false);
let gyroInitialBeta: number | null = null;
let gyroInitialGamma: number | null = null;

const handleOrientation = (e: DeviceOrientationEvent) => {
    if (
        !props.enableGyroscope ||
        !props.interactive ||
        !props.flipped ||
        currentFlip.value > 60 ||
        isTouchActive.value ||
        isHovered.value
    ) {
        return;
    }

    const gamma = e.gamma; // [-90, 90] left to right tilt
    const beta = e.beta; // [-180, 180] front to back tilt

    if (gamma === null || beta === null) {
        return;
    }

    if (gyroInitialBeta === null) {
        gyroInitialBeta = beta;
    }

    if (gyroInitialGamma === null) {
        gyroInitialGamma = gamma;
    }

    const deltaX = Math.max(-30, Math.min(30, gamma - gyroInitialGamma));
    const deltaY = Math.max(-30, Math.min(30, beta - gyroInitialBeta));

    const tiltMultiplier =
        rarityTier.value === 'star_3'
            ? 1.3
            : rarityTier.value === 'crown'
              ? 1.15
              : 1.0;

    targetRotateX.value = -(deltaY / 30) * 12 * tiltMultiplier;
    targetRotateY.value = (deltaX / 30) * 12 * tiltMultiplier;

    const normX = ((deltaX + 30) / 60) * 100;
    const normY = ((deltaY + 30) / 60) * 100;

    glareX.value = normX;
    glareY.value = normY;
    glareOpacity.value = 0.45;

    let deg = Math.atan2(deltaY, deltaX) * (180 / Math.PI) + 90;

    if (deg < 0) {
        deg += 360;
    }

    polarAngle.value = deg;

    startPhysicsLoop();
};

onMounted(() => {
    if (typeof window === 'undefined' || !window.DeviceOrientationEvent) {
        return;
    }

    const orientation =
        window.DeviceOrientationEvent as typeof window.DeviceOrientationEvent & {
            requestPermission?: () => Promise<string>;
        };

    const attach = () => {
        if (props.enableGyroscope && !isOrientationAttached.value) {
            window.addEventListener('deviceorientation', handleOrientation, {
                passive: true,
            });
            isOrientationAttached.value = true;
        }
    };

    const detach = () => {
        if (isOrientationAttached.value) {
            window.removeEventListener('deviceorientation', handleOrientation);
            isOrientationAttached.value = false;
        }
    };

    watch(
        () => props.enableGyroscope,
        (enabled) => (enabled ? attach() : detach()),
    );

    const requestPermission = orientation.requestPermission;

    if (typeof requestPermission === 'function') {
        // iOS 13+: requestPermission() must be triggered from a user gesture.
        // Calling it on mount outside a gesture returns "denied" on iOS and
        // cannot be retried until the next gesture, so defer until the first
        // interaction with the card.
        const requestGyro = () => {
            requestPermission()
                .then((state) => {
                    if (state === 'granted') {
                        attach();
                    }
                })
                .catch(() => {});
        };

        if (props.enableGyroscope) {
            cardRef.value?.addEventListener('pointerdown', requestGyro, {
                once: true,
            });
        }
    } else {
        attach();
    }
});

onUnmounted(() => {
    if (typeof window !== 'undefined' && isOrientationAttached.value) {
        window.removeEventListener('deviceorientation', handleOrientation);
    }

    if (animId !== null) {
        cancelAnimationFrame(animId);
    }
});

const isCardOwned = computed(() => {
    return props.card.is_owned === true || (props.card.quantity ?? 0) > 0;
});

const isUnowned = computed(() => {
    return props.dimmedWhenUnowned && !isCardOwned.value;
});

const rarityTier = computed(() => {
    const r = (props.card.rarity || '').trim().toLowerCase();

    if (r.includes('crown') || r.includes('👑')) {
        return 'crown';
    }

    if (r === '☆☆☆' || r === '3-star') {
        return 'star_3';
    }

    if (r === '☆☆' || r === '2-star') {
        return 'star_2';
    }

    if (r === '☆' || r === '1-star') {
        return 'star_1';
    }

    if (r === '◊◊◊◊' || r === '4-diamond' || props.card.ex) {
        return 'ultra';
    }

    if (r === '◊◊◊' || r === '3-diamond') {
        return 'rare';
    }

    if (r === '◊◊' || r === '2-diamond') {
        return 'uncommon';
    }

    if (r.includes('promo')) {
        return 'promo';
    }

    return 'common';
});

// Dynamic Rarity Ambient Glow Color for Cast Shadow
const rarityGlowRgba = computed(() => {
    switch (rarityTier.value) {
        case 'crown':
            return 'rgba(250, 204, 21, 0.35)';
        case 'star_3':
            return 'rgba(217, 70, 239, 0.3)';
        case 'star_2':
            return 'rgba(251, 191, 36, 0.28)';
        case 'star_1':
            return 'rgba(56, 189, 248, 0.25)';
        case 'ultra':
            return 'rgba(129, 140, 248, 0.25)';
        case 'rare':
            return 'rgba(34, 211, 238, 0.2)';
        case 'promo':
            return 'rgba(244, 63, 94, 0.25)';
        default:
            return 'rgba(0, 0, 0, 0.4)';
    }
});

// Dynamic Directional Shadow Computation based on tilt offset
const dynamicShadow = computed(() => {
    if (!isCardOwned.value) {
        return '0 2px 8px -2px rgba(0, 0, 0, 0.35)';
    }

    if (
        !isHovered.value &&
        !isTouchActive.value &&
        Math.abs(currentRotateX.value) < 1 &&
        Math.abs(currentRotateY.value) < 1
    ) {
        return '0 8px 20px -6px rgba(0, 0, 0, 0.45)';
    }

    const shadowOffsetX = -(currentRotateY.value / 14) * 22;
    const shadowOffsetY = (currentRotateX.value / 14) * 22 + 15;

    return `${shadowOffsetX.toFixed(1)}px ${shadowOffsetY.toFixed(1)}px 32px -8px rgba(0, 0, 0, 0.55), 0 0 28px ${rarityGlowRgba.value}`;
});

// Elevation arc during 3D flip (card raises off surface at 90deg midpoint)
const flipElevationZ = computed(() => {
    const norm = 1 - Math.abs(currentFlip.value - 90) / 90;

    return norm > 0 ? Math.sin(norm * Math.PI) * 45 : 0;
});

// Front face is fully turned over and settled (flip completed)
const isFlipSettled = computed(() => props.flipped && currentFlip.value < 8);

// Card sizing classes responsive across device screen widths
const sizeClasses = computed(() => {
    switch (props.size) {
        case 'xs':
            return 'w-24 sm:w-28';
        case 'sm':
            return 'w-28 sm:w-32 md:w-36';
        case 'md':
            return 'w-36 sm:w-44 md:w-48';
        case 'lg':
            return 'w-48 sm:w-56 md:w-64';
        case 'xl':
            return 'w-56 sm:w-72 md:w-80';
        case 'custom':
            return '';
        default:
            return 'w-36 sm:w-44 md:w-48';
    }
});
</script>

<template>
    <div
        ref="cardRef"
        class="card-container group relative rounded-2xl select-none"
        :class="[
            sizeClasses,
            interactive ? 'cursor-pointer' : 'cursor-default',
            {
                'opacity-60 grayscale filter hover:opacity-90 hover:grayscale-0':
                    isUnowned,
            },
        ]"
        style="perspective: 1200px"
        @mousemove="handlePointerMove"
        @mouseleave="handlePointerLeave"
        @touchstart.passive="handlePointerMove"
        @touchmove.passive="handlePointerMove"
        @touchend="handlePointerLeave"
        @touchcancel="handlePointerLeave"
        @click="interactive && emit('click', card)"
    >
        <!-- Card 3D Rotator with Spring Physics and Dynamic Elevation Flip Arc -->
        <div
            class="card-rotator relative aspect-[63/88] w-full rounded-[4.5%] transition-shadow duration-300"
            :style="{
                transform: `rotateX(${currentRotateX}deg) rotateY(${currentRotateY + currentFlip}deg) translateZ(${flipElevationZ}px) scale3d(${currentScale}, ${currentScale}, ${currentScale})`,
                transformStyle: 'preserve-3d',
                boxShadow: dynamicShadow,
            }"
        >
            <!-- Card Front Face -->
            <div
                class="card-face card-face-front absolute inset-0 flex h-full w-full flex-col overflow-hidden rounded-[4.5%] bg-slate-900 shadow-lg"
            >
                <img
                    :src="card.image || ''"
                    :alt="card.name"
                    class="pointer-events-none h-full w-full rounded-[4.5%] object-cover"
                    loading="lazy"
                />

                <!-- 1. CROWN RARE: Subtle Liquid Gold Foil & Chromatic Sheen -->
                <div
                    v-if="rarityTier === 'crown' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-color-dodge transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.55,
                        background: `radial-gradient(circle at ${glareX}% ${glareY}%, rgba(254, 240, 138, 0.45) 0%, rgba(245, 158, 11, 0.25) 30%, rgba(217, 70, 239, 0.15) 60%, transparent 80%),
                                     linear-gradient(${polarAngle}deg, rgba(234, 179, 8, 0.22), rgba(254, 240, 138, 0.35), rgba(244, 63, 94, 0.18), rgba(59, 130, 246, 0.18), rgba(234, 179, 8, 0.22))`,
                    }"
                ></div>

                <!-- 2. IMMERSIVE RARE (☆☆☆): Soft Cosmic Galaxy Nebula Sheen -->
                <div
                    v-else-if="rarityTier === 'star_3' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-color-dodge transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.48,
                        background: `radial-gradient(circle at ${glareX}% ${glareY}%, rgba(255, 255, 255, 0.45) 0%, rgba(192, 132, 252, 0.35) 25%, rgba(56, 189, 248, 0.3) 50%, rgba(244, 63, 94, 0.15) 70%, transparent 85%),
                                     linear-gradient(${polarAngle * 1.5}deg, rgba(255, 0, 128, 0.18), rgba(0, 255, 255, 0.18), rgba(255, 255, 0, 0.18), rgba(168, 85, 247, 0.18), rgba(255, 0, 128, 0.18))`,
                    }"
                ></div>

                <!-- 3. SUPER RARE / SAR (☆☆): Soft Etched Micro-Relief Grating -->
                <div
                    v-else-if="rarityTier === 'star_2' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-color-dodge transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.45,
                        background: `repeating-linear-gradient(${polarAngle}deg, rgba(255, 255, 255, 0.12) 0px, rgba(255, 255, 255, 0.12) 1.5px, transparent 1.5px, transparent 5px),
                                     radial-gradient(circle at ${glareX}% ${glareY}%, rgba(255, 255, 255, 0.45) 0%, rgba(251, 191, 36, 0.3) 30%, rgba(236, 72, 153, 0.18) 60%, transparent 80%),
                                     linear-gradient(${polarAngle}deg, rgba(251, 191, 36, 0.18), rgba(168, 85, 247, 0.18), rgba(59, 130, 246, 0.18))`,
                    }"
                ></div>

                <!-- 4. ART RARE (☆): Soft Starlight Cosmic Iridescence -->
                <div
                    v-else-if="rarityTier === 'star_1' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-color-dodge transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.42,
                        background: `radial-gradient(circle at ${glareX}% ${glareY}%, rgba(255, 255, 255, 0.45) 0%, rgba(125, 211, 252, 0.35) 30%, rgba(167, 139, 250, 0.22) 60%, transparent 80%),
                                     linear-gradient(${polarAngle}deg, rgba(56, 189, 248, 0.18), rgba(232, 121, 249, 0.18), rgba(56, 189, 248, 0.18))`,
                    }"
                ></div>

                <!-- 5. ULTRA RARE / ex (◊◊◊◊): Gentle Prismatic Rainbow (No Texture, Regular Hover) -->
                <div
                    v-else-if="rarityTier === 'ultra' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-color-dodge transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.38,
                        background: `linear-gradient(${polarAngle}deg, rgba(255, 0, 0, 0.15), rgba(255, 255, 0, 0.15), rgba(0, 255, 0, 0.15), rgba(0, 255, 255, 0.15), rgba(0, 0, 255, 0.15), rgba(255, 0, 255, 0.15), rgba(255, 0, 0, 0.15))`,
                    }"
                ></div>

                <!-- 6. RARE (◊◊◊): Regular Holofoil Diagonal Light Beam (No Texture, Regular Hover) -->
                <div
                    v-else-if="rarityTier === 'rare' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-overlay transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.35,
                        background: `linear-gradient(${polarAngle}deg, transparent 32%, rgba(255, 255, 255, 0.5) 50%, transparent 68%)`,
                    }"
                ></div>

                <!-- 7. UNCOMMON (◊◊): Clean Diagonal Glossy Specular Sweep (No Texture, Regular Hover) -->
                <div
                    v-else-if="rarityTier === 'uncommon' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-soft-light transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.3,
                        background: `linear-gradient(${polarAngle}deg, transparent 40%, rgba(255, 255, 255, 0.35) 50%, transparent 60%)`,
                    }"
                ></div>

                <!-- 8. PROMO: Soft Rose-Gold Specular Flare (No Texture, Regular Hover) -->
                <div
                    v-else-if="rarityTier === 'promo' && isHovered"
                    class="pointer-events-none absolute inset-0 z-10 mix-blend-color-dodge transition-opacity duration-300"
                    :style="{
                        opacity: glareOpacity * 0.4,
                        background: `radial-gradient(circle at ${glareX}% ${glareY}%, rgba(255, 255, 255, 0.45) 0%, rgba(251, 113, 133, 0.25) 30%, rgba(250, 204, 21, 0.18) 60%, transparent 75%),
                                     linear-gradient(${polarAngle}deg, rgba(244, 63, 94, 0.18), rgba(234, 179, 8, 0.18), rgba(244, 63, 94, 0.18))`,
                    }"
                ></div>

                <!-- Universal Surface Spotlight Glare (Gentle, subtle soft-light reflection) -->
                <div
                    v-if="isHovered"
                    class="pointer-events-none absolute inset-0 z-20 mix-blend-soft-light"
                    :style="{
                        opacity: glareOpacity * 0.35,
                        background: `radial-gradient(circle at ${glareX}% ${glareY}%, rgba(255, 255, 255, 0.4) 0%, rgba(255, 255, 255, 0.08) 35%, transparent 65%)`,
                    }"
                ></div>
            </div>

            <!-- CROWN RARE: Looping Border Glow Directly on Card Perimeter -->
            <div
                v-if="rarityTier === 'crown' && loopBorderGlow"
                class="pointer-events-none absolute inset-0 z-30 overflow-visible rounded-[4.5%]"
                style="transform: translateZ(1px); backface-visibility: hidden"
            >
                <BorderGlow
                    :loop="true"
                    :glow-radius="24"
                    :glow-intensity="1.8"
                    :size="3"
                    :duration="3.2"
                    :colors="['#fde047', '#f59e0b', '#fbbf24']"
                    class-name="w-full h-full pointer-events-none rounded-[inherit]"
                />
            </div>

            <!-- Card Back Face (Official TCG Card Back) -->
            <div
                class="card-face card-face-back absolute inset-0 flex h-full w-full items-center justify-center overflow-hidden rounded-[4.5%] bg-slate-950 shadow-sm"
            >
                <img
                    src="/images/card-back.jpg"
                    alt="Pokémon TCG Card Back"
                    class="pointer-events-none h-full w-full rounded-[4.5%] object-cover transition-[filter,opacity] duration-300 select-none"
                    :class="{
                        'opacity-35 brightness-[0.55] contrast-[0.85] grayscale':
                            !isCardOwned,
                    }"
                    loading="lazy"
                />
            </div>
        </div>

        <!-- NEW! Ribbon Stamp (Smooth fade-in after flip settles) -->
        <Transition
            enter-active-class="transition duration-400 ease-out delay-150"
            enter-from-class="opacity-0 scale-50 -translate-y-2"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-50"
        >
            <div
                v-if="card.is_new && isFlipSettled"
                class="pointer-events-none absolute -top-2.5 -right-2 z-30"
            >
                <NewMedalRibbon />
            </div>
        </Transition>

        <!-- Owned Quantity Badge (Smooth fade-in after flip settles) -->
        <Transition
            enter-active-class="transition duration-300 ease-out delay-75"
            enter-from-class="opacity-0 scale-50 -translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-50"
        >
            <div
                v-if="showQuantity && isFlipSettled && (card.quantity ?? 0) > 0"
                class="absolute top-2 left-2 z-20 rounded-full border border-amber-500/40 bg-slate-950/85 px-2 py-0.5 text-xs font-black text-amber-300 shadow-md backdrop-blur-md select-none"
            >
                x{{ card.quantity }}
            </div>
        </Transition>

        <!-- Rarity Badge (bottom left, smooth fade-in after flip settles) -->
        <Transition
            enter-active-class="transition duration-300 ease-out delay-100"
            enter-from-class="opacity-0 scale-75 translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-75"
        >
            <div
                v-if="showRarityBadge && card.rarity && isFlipSettled"
                class="absolute bottom-2 left-2 z-20"
            >
                <RarityBadge :rarity="card.rarity" size="xs" />
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.card-rotator {
    transform-style: preserve-3d;
    will-change: transform, box-shadow;
}

.card-face {
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    transform-style: preserve-3d;
}

.card-face-front {
    transform: rotateY(0deg) translateZ(1px);
}

.card-face-back {
    transform: rotateY(180deg) translateZ(1px);
}
</style>
