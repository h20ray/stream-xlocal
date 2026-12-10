<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import type { BoosterPackData } from './BoosterPack.vue';
import type { PokemonCardData } from './CardHolo.vue';

const props = withDefaults(
    defineProps<{
        pack: BoosterPackData;
        cards?: PokemonCardData[];
        isGodPack?: boolean;
        disabled?: boolean;
    }>(),
    {
        cards: () => [],
        isGodPack: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    (
        e: 'sliced',
        details: { angle: number; yLeft: number; yRight: number },
    ): void;
    (e: 'slice-start'): void;
}>();

const arenaRef = ref<HTMLDivElement | null>(null);
const packContainerRef = ref<HTMLDivElement | null>(null);
const canvasRef = ref<HTMLCanvasElement | null>(null);

const packImageSrc = ref(
    props.pack?.image || '/images/webp/packs/a1-charizard.webp',
);

// Slicing State
const isSliced = ref(false);
const isHovering = ref(false);
const hasInteracted = ref(false);

// Pack Rarity Tier calculation for slice climax
const packTier = computed<'god' | 'rare' | 'normal'>(() => {
    if (props.isGodPack) {
        return 'god';
    }

    if (!props.cards || props.cards.length === 0) {
        return 'normal';
    }

    const hasGodOrCrown = props.cards.some((c) => {
        const r = (c.rarity || '').trim().toLowerCase();

        return (
            r.includes('crown') || r.includes('☆☆☆') || r.includes('immersive')
        );
    });

    if (hasGodOrCrown) {
        return 'god';
    }

    const hasRare = props.cards.some((c) => {
        const r = (c.rarity || '').trim().toLowerCase();

        return (
            r.includes('☆☆') || r.includes('☆') || r.includes('◊◊◊◊') || !!c.ex
        );
    });

    if (hasRare) {
        return 'rare';
    }

    return 'normal';
});

// Dynamic Polygon Clip-Paths for Upper and Lower Pack Halves
const topClipPath = ref('polygon(0 0, 100% 0, 100% 25%, 0 25%)');
const bottomClipPath = ref('polygon(0 25%, 100% 25%, 100% 100%, 0 100%)');
const cutAngle = ref(-5);
const sliceCenterYPct = ref(25);
const topTransformStyle = ref('');
const cutLineStyle = ref<{
    top: string;
    left: string;
    width: string;
    transform: string;
    opacity: number;
}>({
    top: '25%',
    left: '0%',
    width: '100%',
    transform: 'rotate(-5deg)',
    opacity: 0,
});

// Pointer & Blade Trail Points
interface TrailPoint {
    x: number;
    y: number;
    time: number;
    speed: number;
}

const currentPointer = ref<{ x: number; y: number }>({ x: -100, y: -100 });
const isPointerDown = ref(false);
let trailPoints: TrailPoint[] = [];
let animFrameId: number | null = null;

// Sound Effects via Web Audio API
let audioCtx: AudioContext | null = null;

const getAudioContext = () => {
    if (typeof window === 'undefined') {
        return null;
    }

    if (!audioCtx) {
        const AudioCtxClass =
            window.AudioContext ||
            (window as unknown as { webkitAudioContext: typeof AudioContext })
                .webkitAudioContext;

        if (AudioCtxClass) {
            audioCtx = new AudioCtxClass();
        }
    }

    if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }

    return audioCtx;
};

const playSliceSound = (tier: 'god' | 'rare' | 'normal' = 'normal') => {
    try {
        const ctx = getAudioContext();

        if (!ctx) {
            return;
        }

        const now = ctx.currentTime;

        // 1. Blade Swoosh (White noise with bandpass sweep)
        const bufferSize = ctx.sampleRate * 0.25;
        const noiseBuffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
        const output = noiseBuffer.getChannelData(0);

        for (let i = 0; i < bufferSize; i++) {
            output[i] = Math.random() * 2 - 1;
        }

        const whiteNoise = ctx.createBufferSource();
        whiteNoise.buffer = noiseBuffer;

        const filter = ctx.createBiquadFilter();
        filter.type = 'bandpass';
        filter.frequency.setValueAtTime(800, now);
        filter.frequency.exponentialRampToValueAtTime(3200, now + 0.08);
        filter.frequency.exponentialRampToValueAtTime(400, now + 0.22);
        filter.Q.setValueAtTime(3.5, now);

        const gainNode = ctx.createGain();
        gainNode.gain.setValueAtTime(0.01, now);
        gainNode.gain.linearRampToValueAtTime(0.45, now + 0.04);
        gainNode.gain.exponentialRampToValueAtTime(0.001, now + 0.24);

        whiteNoise.connect(filter);
        filter.connect(gainNode);
        gainNode.connect(ctx.destination);

        whiteNoise.start(now);
        whiteNoise.stop(now + 0.25);

        // 2. Metallic Foil Tear Snip (Oscillator chord transient)
        const osc = ctx.createOscillator();
        const oscGain = ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(1400, now + 0.02);
        osc.frequency.exponentialRampToValueAtTime(350, now + 0.18);

        oscGain.gain.setValueAtTime(0.3, now + 0.02);
        oscGain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);

        osc.connect(oscGain);
        oscGain.connect(ctx.destination);

        osc.start(now + 0.02);
        osc.stop(now + 0.2);

        // 3. Tier-specific sound enhancements
        if (tier === 'god') {
            // Celestial Chords + Sub-bass rumble
            const chord = [440, 554.37, 659.25, 880, 1108.73, 1318.51, 1760];
            chord.forEach((freq, idx) => {
                const sOsc = ctx.createOscillator();
                const sGain = ctx.createGain();
                sOsc.type = 'sine';
                sOsc.frequency.setValueAtTime(freq, now + idx * 0.035);
                sGain.gain.setValueAtTime(0.14, now + idx * 0.035);
                sGain.gain.exponentialRampToValueAtTime(
                    0.0001,
                    now + idx * 0.035 + 0.65,
                );
                sOsc.connect(sGain);
                sGain.connect(ctx.destination);
                sOsc.start(now + idx * 0.035);
                sOsc.stop(now + idx * 0.035 + 0.7);
            });

            // Sub-bass impact
            const bass = ctx.createOscillator();
            const bassGain = ctx.createGain();
            bass.type = 'sine';
            bass.frequency.setValueAtTime(120, now);
            bass.frequency.exponentialRampToValueAtTime(32, now + 0.45);
            bassGain.gain.setValueAtTime(0.35, now);
            bassGain.gain.exponentialRampToValueAtTime(0.001, now + 0.5);
            bass.connect(bassGain);
            bassGain.connect(ctx.destination);
            bass.start(now);
            bass.stop(now + 0.55);
        } else if (tier === 'rare') {
            // Super Rare Synth Shimmer
            const freqs = [659.25, 880, 1318.51, 1760];
            freqs.forEach((freq, idx) => {
                const sOsc = ctx.createOscillator();
                const sGain = ctx.createGain();
                sOsc.type = 'triangle';
                sOsc.frequency.setValueAtTime(freq, now + idx * 0.04);
                sGain.gain.setValueAtTime(0.12, now + idx * 0.04);
                sGain.gain.exponentialRampToValueAtTime(
                    0.001,
                    now + idx * 0.04 + 0.35,
                );
                sOsc.connect(sGain);
                sGain.connect(ctx.destination);
                sOsc.start(now + idx * 0.04);
                sOsc.stop(now + idx * 0.04 + 0.38);
            });
        }
    } catch {}
};

// Canvas Trail Renderer
const renderBladeTrail = () => {
    const canvas = canvasRef.value;

    if (!canvas) {
        return;
    }

    const ctx = canvas.getContext('2d');

    if (!ctx) {
        return;
    }

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    const now = performance.now();
    const maxAge = 180; // Trail fades after 180ms

    // Remove old points
    trailPoints = trailPoints.filter((p) => now - p.time < maxAge);

    if (trailPoints.length > 1) {
        for (let i = 1; i < trailPoints.length; i++) {
            const p1 = trailPoints[i - 1];
            const p2 = trailPoints[i];
            const age = now - p2.time;
            const progress = 1 - age / maxAge; // 1 (new) -> 0 (old)

            if (progress <= 0) {
                continue;
            }

            ctx.beginPath();
            ctx.moveTo(p1.x, p1.y);
            ctx.lineTo(p2.x, p2.y);

            // Outer Glow Ribbon
            ctx.strokeStyle = `rgba(250, 204, 21, ${progress * 0.85})`;
            ctx.lineWidth = Math.max(2, 14 * progress);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.shadowColor = '#fbbf24';
            ctx.shadowBlur = 16 * progress;
            ctx.stroke();

            // Inner Bright Blade Core
            ctx.beginPath();
            ctx.moveTo(p1.x, p1.y);
            ctx.lineTo(p2.x, p2.y);
            ctx.strokeStyle = `rgba(255, 255, 255, ${progress * 0.95})`;
            ctx.lineWidth = Math.max(1, 5 * progress);
            ctx.lineCap = 'round';
            ctx.shadowBlur = 0;
            ctx.stroke();
        }
    }

    animFrameId = requestAnimationFrame(renderBladeTrail);
};

const updateCanvasDimensions = () => {
    const canvas = canvasRef.value;
    const arena = arenaRef.value;

    if (!canvas || !arena) {
        return;
    }

    const rect = arena.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;
    canvas.width = rect.width * dpr;
    canvas.height = rect.height * dpr;

    const ctx = canvas.getContext('2d');

    if (ctx) {
        ctx.scale(dpr, dpr);
    }
};

// Pointer event handlers with +20% safe zone detection
const handlePointerDown = (e: MouseEvent | TouchEvent) => {
    if (props.disabled || isSliced.value) {
        return;
    }

    isPointerDown.value = true;
    hasInteracted.value = true;
    getAudioContext();

    const clientX = 'touches' in e ? e.touches[0].clientX : e.clientX;
    const clientY = 'touches' in e ? e.touches[0].clientY : e.clientY;

    const arena = arenaRef.value;

    if (!arena) {
        return;
    }

    const rect = arena.getBoundingClientRect();

    const x = clientX - rect.left;
    const y = clientY - rect.top;

    currentPointer.value = { x, y };
    trailPoints = [{ x, y, time: performance.now(), speed: 0 }];
};

const handlePointerMove = (e: MouseEvent | TouchEvent) => {
    const arena = arenaRef.value;

    if (!arena) {
        return;
    }

    const rect = arena.getBoundingClientRect();

    const clientX = 'touches' in e ? e.touches[0].clientX : e.clientX;
    const clientY = 'touches' in e ? e.touches[0].clientY : e.clientY;

    const x = clientX - rect.left;
    const y = clientY - rect.top;

    currentPointer.value = { x, y };
    isHovering.value = x >= 0 && x <= rect.width && y >= 0 && y <= rect.height;

    if (!isPointerDown.value || isSliced.value || props.disabled) {
        return;
    }

    const now = performance.now();
    const lastPoint = trailPoints[trailPoints.length - 1];
    let speed = 0;

    if (lastPoint) {
        const dist = Math.hypot(x - lastPoint.x, y - lastPoint.y);
        const dt = Math.max(1, now - lastPoint.time);
        speed = dist / dt;
    }

    trailPoints.push({ x, y, time: now, speed });

    checkSliceIntersection();
};

const handlePointerUp = () => {
    if (isPointerDown.value && !isSliced.value && trailPoints.length > 0) {
        // If user tapped or made a quick flick across the pack
        const first = trailPoints[0];
        const last = trailPoints[trailPoints.length - 1];
        const dist = Math.hypot(last.x - first.x, last.y - first.y);

        if (dist > 30) {
            checkSliceIntersection(true);
        }
    }

    isPointerDown.value = false;
};

// Dynamic Slicing Calculation Across Pack
const checkSliceIntersection = (force = false) => {
    if (
        isSliced.value ||
        !packContainerRef.value ||
        !arenaRef.value ||
        trailPoints.length < 2
    ) {
        return;
    }

    const arenaRect = arenaRef.value.getBoundingClientRect();
    const packRect = packContainerRef.value.getBoundingClientRect();

    // Pack bounds relative to arena
    const packLeft = packRect.left - arenaRect.left;
    const packRight = packRect.right - arenaRect.left;
    const packTop = packRect.top - arenaRect.top;
    const packBottom = packRect.bottom - arenaRect.top;
    const packWidth = packRect.width;
    const packHeight = packRect.height;

    // Analyze recent trajectory points in the stroke
    const recent = trailPoints.slice(-12);

    if (recent.length < 2) {
        return;
    }

    const first = recent[0];
    const last = recent[recent.length - 1];

    const dx = last.x - first.x;
    const dy = last.y - first.y;
    const totalDistance = Math.hypot(dx, dy);

    // Require a forgiving slice distance
    const minSliceDistance = force ? 30 : Math.min(packWidth * 0.2, 50);

    if (totalDistance < minSliceDistance) {
        return;
    }

    // Check if stroke crosses or is within the pack vertical bounds
    const avgY = (first.y + last.y) / 2;

    if (
        !force &&
        (avgY < packTop - packHeight * 0.25 ||
            avgY > packBottom + packHeight * 0.25)
    ) {
        return;
    }

    const minX = Math.min(first.x, last.x);
    const maxX = Math.max(first.x, last.x);

    const spansPack =
        force ||
        (minX <= packLeft + packWidth * 0.45 &&
            maxX >= packRight - packWidth * 0.45) ||
        totalDistance >= Math.min(packWidth * 0.25, 60);

    if (spansPack) {
        executeSlice(first, last, packLeft, packTop, packWidth, packHeight);
    }
};

const triggerAutoSlice = () => {
    if (isSliced.value) {
        return;
    }

    isSliced.value = true;
    playSliceSound();

    topClipPath.value = 'polygon(0 0, 100% 0, 100% 28%, 0 22%)';
    bottomClipPath.value = 'polygon(0 22%, 100% 28%, 100% 100%, 0 100%)';
    cutAngle.value = -6;
    sliceCenterYPct.value = 25;
    topTransformStyle.value =
        'translate(20px, -80px) rotate(10deg) scale(0.96)';

    cutLineStyle.value = {
        top: '25%',
        left: '-10%',
        width: '120%',
        transform: 'rotate(-6deg)',
        opacity: 1,
    };

    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        try {
            navigator.vibrate([30, 45, 75]);
        } catch {}
    }

    if (sliceEmitTimer !== null) {
        clearTimeout(sliceEmitTimer);
    }

    sliceEmitTimer = setTimeout(() => {
        sliceEmitTimer = null;
        emit('sliced', { angle: -6, yLeft: 22, yRight: 28 });
    }, 480);
};

defineExpose({
    triggerAutoSlice,
});

const executeSlice = (
    p1: TrailPoint,
    p2: TrailPoint,
    packLeft: number,
    packTop: number,
    packWidth: number,
    packHeight: number,
) => {
    isSliced.value = true;
    isPointerDown.value = false;

    // Compute stroke line equation: y = m * x + c in pack coordinate space
    const x1 = p1.x - packLeft;
    const y1 = p1.y - packTop;
    const x2 = p2.x - packLeft;
    const y2 = p2.y - packTop;

    const dx = x2 - x1 === 0 ? 0.0001 : x2 - x1;
    const m = (y2 - y1) / dx;
    const c = y1 - m * x1;

    // Calculate Y percentage at left edge (x=0) and right edge (x=packWidth)
    const yLeftPx = c;
    const yRightPx = m * packWidth + c;

    let yLeftPct = Math.round((yLeftPx / packHeight) * 100);
    let yRightPct = Math.round((yRightPx / packHeight) * 100);

    // Keep within reasonable pack boundaries (10% to 85% of pack height)
    yLeftPct = Math.max(10, Math.min(85, yLeftPct));
    yRightPct = Math.max(10, Math.min(85, yRightPct));

    // Dynamic polygon clip paths for the 2 halves
    topClipPath.value = `polygon(0 0, 100% 0, 100% ${yRightPct}%, 0 ${yLeftPct}%)`;
    bottomClipPath.value = `polygon(0 ${yLeftPct}%, 100% ${yRightPct}%, 100% 100%, 0 100%)`;

    // Angle of slice
    const angleRad = Math.atan2(y2 - y1, x2 - x1);
    const angleDeg = (angleRad * 180) / Math.PI;
    cutAngle.value = angleDeg;

    // Top piece dynamic transform: fly upward & rotate along swipe momentum
    const swipeDirX = dx > 0 ? 1 : -1;
    const upwardDist = -80;
    const tiltDeg = angleDeg * 0.4 + swipeDirX * 12;
    topTransformStyle.value = `translate(${swipeDirX * 24}px, ${upwardDist}px) rotate(${tiltDeg}deg) scale(0.96)`;

    // Visual Cut Laser Line
    const avgYPct = (yLeftPct + yRightPct) / 2;
    sliceCenterYPct.value = avgYPct;
    cutLineStyle.value = {
        top: `${avgYPct}%`,
        left: '-10%',
        width: '120%',
        transform: `rotate(${angleDeg}deg)`,
        opacity: 1,
    };

    // Play Sound & Haptics
    playSliceSound(packTier.value);
    emit('slice-start');

    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        try {
            if (packTier.value === 'god') {
                navigator.vibrate([40, 60, 100, 50, 150]);
            } else if (packTier.value === 'rare') {
                navigator.vibrate([30, 50, 80]);
            } else {
                navigator.vibrate([30, 45, 75]);
            }
        } catch {}
    }

    // Emit event after rip animation (fast, responsive, smooth transition)
    const transitionDelay =
        packTier.value === 'god' ? 550 : packTier.value === 'rare' ? 450 : 380;

    if (sliceEmitTimer !== null) {
        clearTimeout(sliceEmitTimer);
    }

    sliceEmitTimer = setTimeout(() => {
        sliceEmitTimer = null;
        emit('sliced', { angle: angleDeg, yLeft: yLeftPct, yRight: yRightPct });
    }, transitionDelay);
};

let sliceEmitTimer: ReturnType<typeof setTimeout> | null = null;

const handleImageError = () => {
    packImageSrc.value = '/images/webp/packs/a1-charizard.webp';
};

onMounted(() => {
    updateCanvasDimensions();
    window.addEventListener('resize', updateCanvasDimensions);
    window.addEventListener('pointerup', handlePointerUp);
    animFrameId = requestAnimationFrame(renderBladeTrail);
});

onUnmounted(() => {
    window.removeEventListener('resize', updateCanvasDimensions);
    window.removeEventListener('pointerup', handlePointerUp);

    if (animFrameId !== null) {
        cancelAnimationFrame(animFrameId);
    }

    if (sliceEmitTimer !== null) {
        clearTimeout(sliceEmitTimer);
        sliceEmitTimer = null;
    }
});
</script>

<template>
    <div
        ref="arenaRef"
        class="slicer-arena relative flex w-full flex-col items-center justify-center p-6 select-none sm:p-10"
        style="touch-action: none; cursor: default"
        @mousedown="handlePointerDown"
        @mousemove="handlePointerMove"
        @touchstart="handlePointerDown"
        @touchmove="handlePointerMove"
        @mouseleave="isHovering = false"
    >
        <!-- Canvas for Smooth Fruit Ninja Blade Trail Rendering -->
        <canvas
            ref="canvasRef"
            class="pointer-events-none absolute inset-0 z-40 h-full w-full"
        ></canvas>

        <!-- Glowing Pointer Halo (Follows mouse cursor on PC / touch without changing system cursor) -->
        <div
            v-if="isHovering && !isSliced"
            class="pointer-events-none absolute z-50 -translate-x-1/2 -translate-y-1/2 transition-opacity duration-150"
            :style="{
                left: `${currentPointer.x}px`,
                top: `${currentPointer.y}px`,
            }"
        >
            <div class="relative flex items-center justify-center">
                <!-- Inner Glowing Ring -->
                <div
                    class="animate-spin-slow h-9 w-9 rounded-full border border-amber-300/80 bg-amber-400/20 shadow-[0_0_15px_rgba(251,191,36,0.8)] backdrop-blur-[1px]"
                ></div>
                <!-- Center Energy Bead -->
                <div
                    class="absolute h-2 w-2 rounded-full bg-white shadow-[0_0_8px_#ffffff]"
                ></div>
                <!-- Sparkle Pulse -->
                <div
                    class="absolute h-14 w-14 animate-ping rounded-full bg-amber-400/15"
                ></div>
            </div>
        </div>

        <!-- Slicing Stage Header & Guidance Hint -->
        <div
            class="pointer-events-none mb-3 flex flex-col items-center space-y-1 text-center transition-all duration-300 sm:mb-5"
            :class="isSliced ? 'scale-95 opacity-0' : 'scale-100 opacity-100'"
        >
            <div
                class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-amber-500/10 px-3.5 py-1 text-xs font-black tracking-wider text-amber-300 shadow-[0_0_15px_rgba(245,158,11,0.2)]"
            >
                <span class="animate-pulse">✨</span>
                <span class="uppercase">Ready to Open</span>
                <span class="animate-pulse">✨</span>
            </div>
            <h2
                class="text-xl font-black tracking-tight text-foreground sm:text-3xl"
            >
                Slice Across Pack to Tear
            </h2>
            <p class="text-xs font-medium text-muted-foreground sm:text-sm">
                Drag from outside across the pack like Fruit Ninja to cut it
                open
            </p>
        </div>

        <!-- Booster Pack Hero Slicing Sandbox -->
        <div class="relative flex items-center justify-center py-2 sm:py-4">
            <!-- Safe Margin Visual Ambient Glow Ring (Tier-based ambient background explosion) -->
            <div
                class="pointer-events-none absolute -inset-8 -z-10 rounded-[3rem] blur-3xl transition-all duration-700 sm:-inset-12"
                :class="[
                    isSliced
                        ? packTier === 'god'
                            ? 'scale-150 bg-gradient-to-b from-amber-200/40 via-yellow-300/30 to-amber-500/20 opacity-100'
                            : packTier === 'rare'
                              ? 'scale-140 bg-gradient-to-tr from-sky-400/40 via-amber-400/30 to-indigo-500/30 opacity-90'
                              : 'scale-125 bg-gradient-to-tr from-amber-500/25 via-yellow-400/15 to-indigo-500/20 opacity-80'
                        : 'bg-gradient-to-tr from-amber-500/25 via-yellow-400/15 to-indigo-500/20 opacity-60',
                ]"
            ></div>

            <!-- Pack Outer Hitbox Container -->
            <div
                ref="packContainerRef"
                class="relative flex h-[390px] w-[240px] items-center justify-center transition-transform duration-500 sm:h-[480px] sm:w-[290px] md:h-[530px] md:w-[320px]"
                :class="{
                    'scale-105': isPointerDown && !isSliced,
                    'scale-100': !isPointerDown && !isSliced,
                }"
            >
                <!-- 1. Lower Pack Half (Stays or drops slightly) -->
                <div
                    class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center transition-all duration-500"
                    :style="{
                        clipPath: isSliced ? bottomClipPath : 'none',
                        transform: isSliced ? 'translateY(12px)' : 'none',
                    }"
                >
                    <img
                        :src="packImageSrc"
                        :alt="pack.name + ' Booster Pack'"
                        class="h-full w-full object-contain drop-shadow-[0_16px_30px_rgba(0,0,0,0.7)] select-none"
                        @error="handleImageError"
                    />
                </div>

                <!-- 2. Upper Pack Half (Tears and flies upward on slice) -->
                <div
                    class="pointer-events-none absolute inset-0 z-20 flex items-center justify-center transition-all duration-700 ease-out"
                    :style="{
                        clipPath: isSliced ? topClipPath : 'none',
                        transform: isSliced ? topTransformStyle : 'none',
                        opacity: isSliced ? 0 : 1,
                    }"
                >
                    <img
                        :src="packImageSrc"
                        :alt="pack.name + ' Booster Pack'"
                        class="h-full w-full object-contain drop-shadow-[0_16px_30px_rgba(0,0,0,0.7)] select-none"
                        @error="handleImageError"
                    />
                </div>

                <!-- Dynamic Cut Flash Laser Line on Slice -->
                <div
                    v-if="isSliced"
                    class="pointer-events-none absolute z-30 rounded-full transition-all duration-300"
                    :class="[
                        packTier === 'god'
                            ? 'h-2.5 bg-gradient-to-r from-amber-100 via-white to-amber-100 shadow-[0_0_30px_#ffffff,0_0_60px_#fef08a,0_0_90px_#fde047]'
                            : packTier === 'rare'
                              ? 'h-2 bg-gradient-to-r from-sky-200 via-white to-amber-200 shadow-[0_0_20px_#38bdf8,0_0_40px_#fbbf24]'
                              : 'h-1 bg-white shadow-[0_0_15px_#fef08a,0_0_30px_#eab308]',
                    ]"
                    :style="cutLineStyle"
                ></div>

                <!-- Tier 3: God Pack Floating Stardust Motes Rising From Cut Opening -->
                <div
                    v-if="isSliced && packTier === 'god'"
                    class="pointer-events-none absolute inset-x-0 z-35 flex justify-center overflow-visible"
                    :style="{
                        top: `${sliceCenterYPct}%`,
                    }"
                >
                    <div
                        class="pointer-events-none absolute inset-x-0 bottom-0 h-[350px] overflow-visible"
                    >
                        <div
                            v-for="i in 12"
                            :key="i"
                            class="stardust-mote absolute rounded-full bg-white shadow-[0_0_8px_#ffffff]"
                            :style="{
                                width: `${(i % 3) + 3}px`,
                                height: `${(i % 3) + 3}px`,
                                left: `${12 + ((i * 27) % 76)}%`,
                                bottom: `${(i * 8) % 25}px`,
                                animationDelay: `${i * 0.02}s`,
                            }"
                        ></div>
                    </div>
                </div>

                <!-- Tier 2: Super Rare Energy Shockwave & Cyan-Amber Pulse -->
                <div
                    v-if="isSliced && packTier === 'rare'"
                    class="pointer-events-none absolute inset-0 z-35 flex items-center justify-center overflow-visible"
                >
                    <div
                        class="h-80 w-80 animate-ping rounded-full border-2 border-sky-400 bg-gradient-to-r from-sky-400/30 to-amber-400/30 blur-xl"
                    ></div>
                    <div
                        class="absolute h-48 w-48 animate-pulse rounded-full bg-amber-400/40 blur-2xl"
                    ></div>
                </div>

                <!-- Tier 1: Standard Light Burst Flash on Rip -->
                <div
                    v-if="isSliced && packTier === 'normal'"
                    class="pointer-events-none absolute inset-0 z-30 m-auto h-48 w-48 animate-ping rounded-full bg-yellow-300/60 blur-2xl"
                ></div>
            </div>
        </div>

        <!-- Animated Swipe Gesture Guide (Fades once user interacts) -->
        <div
            v-if="!hasInteracted && !isSliced"
            class="pointer-events-none mt-2 flex animate-pulse items-center gap-2 text-xs font-semibold text-amber-300/80"
        >
            <span>👈</span>
            <span class="border-b border-dashed border-amber-400/60 px-2 py-0.5"
                >Swipe horizontally or diagonally</span
            >
            <span>👉</span>
        </div>
    </div>
</template>

<style scoped>
@keyframes spinSlow {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

@keyframes auroraEruptFast {
    0% {
        transform: translate3d(0, 0, 0) scaleY(0.05) scaleX(0.5);
        opacity: 0;
    }
    20% {
        transform: translate3d(0, 0, 0) scaleY(0.85) scaleX(0.95);
        opacity: 1;
    }
    50% {
        transform: translate3d(0, 0, 0) scaleY(1.02) scaleX(1.03);
        opacity: 0.95;
    }
    100% {
        transform: translate3d(0, 0, 0) scaleY(1.08) scaleX(1.06);
        opacity: 0;
    }
}

@keyframes auroraEruptAltFast {
    0% {
        transform: translate3d(0, 0, 0) scaleY(0.02) scaleX(0.4);
        opacity: 0;
    }
    25% {
        transform: translate3d(0, 0, 0) scaleY(0.9) scaleX(1);
        opacity: 0.9;
    }
    55% {
        transform: translate3d(0, 0, 0) scaleY(1.03) scaleX(1.05);
        opacity: 0.8;
    }
    100% {
        transform: translate3d(0, 0, 0) scaleY(1.1) scaleX(1.08);
        opacity: 0;
    }
}

@keyframes skyBloomFast {
    0% {
        opacity: 0;
        transform: translate3d(0, 0, 0) scale(0.7);
    }
    25% {
        opacity: 0.9;
        transform: translate3d(0, 0, 0) scale(1);
    }
    100% {
        opacity: 0;
        transform: translate3d(0, 0, 0) scale(1.08);
    }
}

@keyframes coreSeamFast {
    0% {
        transform: translate3d(0, -50%, 0) scale(0.3);
        opacity: 0;
    }
    15% {
        transform: translate3d(0, -50%, 0) scale(1.3);
        opacity: 1;
    }
    60% {
        transform: translate3d(0, -50%, 0) scale(1);
        opacity: 0.9;
    }
    100% {
        transform: translate3d(0, -50%, 0) scale(0.5);
        opacity: 0;
    }
}

@keyframes stardustSurgeFast {
    0% {
        transform: translate3d(0, 0, 0) scale(0.4);
        opacity: 0;
    }
    25% {
        opacity: 1;
        transform: translate3d(0, -120px, 0) scale(1);
    }
    100% {
        opacity: 0;
        transform: translate3d(0, -420px, 0) scale(0.8);
    }
}

.animate-spin-slow {
    animation: spinSlow 5s linear infinite;
}

.aurora-beam-primary {
    animation: auroraEruptFast 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    transform-origin: bottom center;
    will-change: transform, opacity;
    backface-visibility: hidden;
}

.aurora-beam-secondary {
    animation: auroraEruptAltFast 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    transform-origin: bottom center;
    will-change: transform, opacity;
    backface-visibility: hidden;
}

.aurora-sky-bloom {
    animation: skyBloomFast 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    transform-origin: bottom center;
    will-change: transform, opacity;
    backface-visibility: hidden;
}

.core-seam-glow {
    animation: coreSeamFast 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    will-change: transform, opacity;
    backface-visibility: hidden;
}

.stardust-mote {
    animation: stardustSurgeFast 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    will-change: transform, opacity;
    backface-visibility: hidden;
}
</style>
