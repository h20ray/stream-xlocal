<script setup lang="ts">
import { computed, ref, onBeforeUnmount } from 'vue';
import {
    SPRITE_SOURCE_SIZE,
    DEFAULT_HIT_DURATION,
    DEFAULT_CAT_SIZE,
} from '@/components/xpet/data/constants';
import { useXPetData } from '@/composables/xpet/useXPetData';
import { useXPetDialogue } from '@/composables/xpet/useXPetDialogue';

export interface XPetParticle {
    id: number;
    type: 'emoji' | 'chat';
    src?: string;
    text?: string;
    style: Record<string, string>;
}

const props = withDefaults(
    defineProps<{
        skin?: string;
        frames?: Record<string, number[]>;
        hat?: string | null;
        hatFrame?: number[] | null;
        emote?: string | null;
        size?: number;
        bob?: boolean;
        interactive?: boolean;
        showReactions?: boolean;
        assetBasePath?: string;
        hitDuration?: number;
        isPlaying?: boolean;
    }>(),
    {
        skin: 'Cat',
        frames: () => ({}),
        hat: null,
        hatFrame: null,
        emote: null,
        size: DEFAULT_CAT_SIZE,
        bob: true,
        interactive: true,
        showReactions: true,
        assetBasePath: '/images/xpet',
        hitDuration: DEFAULT_HIT_DURATION,
        isPlaying: false,
    },
);

const emit = defineEmits<{
    (e: 'tap', event: PointerEvent): void;
    (e: 'punch', payload: { side: 'left' | 'right' }): void;
}>();

const { findSkin, findAccessory } = useXPetData();
const { getRandomDialogue } = useXPetDialogue();

// Animation reactive states
const farHit = ref(false); // Left paw punch
const nearHit = ref(false); // Right paw punch
const wasLeft = ref(false);
const isPatted = ref(false);
const particles = ref<XPetParticle[]>([]);

let leftTimer: ReturnType<typeof setTimeout> | null = null;
let rightTimer: ReturnType<typeof setTimeout> | null = null;
let patTimer: ReturnType<typeof setTimeout> | null = null;
const particleTimeouts = new Set<ReturnType<typeof setTimeout>>();

function cleanSkinName(name?: string): string {
    return (name || 'Cat').replace(/\.+$/, '');
}

function getSkinUrl(frameName: string): string {
    const base = props.assetBasePath.replace(/\/$/, '');

    return `${base}/skins/${cleanSkinName(props.skin)}/${frameName}.png`;
}

function getHatUrl(hatName: string): string {
    const base = props.assetBasePath.replace(/\/$/, '');

    return `${base}/hats/${hatName}.png`;
}

function getEmoteUrl(emoteName: string): string {
    const base = props.assetBasePath.replace(/\/$/, '');

    return `${base}/emotes/${emoteName}.png`;
}

function getFrameCoords(frame?: number[]): number[] {
    if (Array.isArray(frame) && frame.length >= 4) {
        return frame;
    }

    return [0, 0, 256, 256];
}

const resolvedFrames = computed(() => {
    if (props.frames && Object.keys(props.frames).length > 0) {
        return props.frames;
    }

    const skinObj = findSkin(props.skin || 'Cat');

    return skinObj?.frames || {};
});

const resolvedHatFrame = computed(() => {
    if (props.hatFrame) {
        return props.hatFrame;
    }

    if (props.hat) {
        return findAccessory(props.hat)?.frame || null;
    }

    return null;
});

function computeFrameStyle(
    frame: number[],
    sourceSize = SPRITE_SOURCE_SIZE,
): Record<string, string> {
    if (!frame || !Array.isArray(frame) || frame.length < 4) {
        return {};
    }

    const [x, y, w, h] = frame;
    const cx = x + w / 2;
    const cy = y + h / 2;
    const dx = cx - sourceSize / 2;
    const dy = cy - sourceSize / 2;

    return {
        width: `${(w / sourceSize) * 100}%`,
        height: `${(h / sourceSize) * 100}%`,
        left: `${50 + (dx / sourceSize) * 100}%`,
        top: `${50 - (dy / sourceSize) * 100}%`, // Invert Y
        transform: 'translate(-50%, -50%)',
    };
}

function computeHatFrameStyle(
    frame: number[],
    sourceSize = SPRITE_SOURCE_SIZE,
): Record<string, string> | null {
    if (!frame || !Array.isArray(frame) || frame.length < 4) {
        return null;
    }

    const [x, y, w, h] = frame;
    const cx = x + w / 2;
    const cy = y + h / 2;
    const dx = cx - sourceSize / 2;
    const dy = cy - sourceSize / 2;
    const offsetX = ((10.0 - -6.3) / 128) * 100;
    const offsetY = ((45.0 - 9.8) / 128) * 100;
    const left = 50 + (dx / sourceSize) * 100 + offsetX;
    const top = 50 - (dy / sourceSize) * 100 - offsetY;

    return {
        width: `${(w / sourceSize) * 100}%`,
        height: `${(h / sourceSize) * 100}%`,
        left: `${left}%`,
        top: `${top}%`,
        transform: 'translate(-50%, -50%)',
    };
}

const bodyIdleStyle = computed(() =>
    computeFrameStyle(getFrameCoords(resolvedFrames.value?.left)),
);
const bodyPunchStyle = computed(() =>
    computeFrameStyle(getFrameCoords(resolvedFrames.value?.left_punch)),
);
const frontIdleStyle = computed(() =>
    computeFrameStyle(getFrameCoords(resolvedFrames.value?.right)),
);
const frontPunchStyle = computed(() =>
    computeFrameStyle(getFrameCoords(resolvedFrames.value?.right_punch)),
);
const hatStyle = computed(() =>
    resolvedHatFrame.value
        ? computeHatFrameStyle(resolvedHatFrame.value)
        : null,
);

const containerStyle = computed(() => ({
    '--xpet-size': `${props.size}px`,
}));

const DEFAULT_EMOTES = [
    'SymbolSparkleEmoji',
    'FaceHeartSmileEmoji',
    'FaceLoveEmoji',
    'HeartSparklingEmoji',
    'FaceCelebrateEmoji',
    'PawThumbsUpEmoji',
    'PawWaveEmoji',
];

let tapCountSinceSpeech = 0;
let nextSpeechThreshold = Math.floor(Math.random() * 4) + 3; // Speech bubble every 3-6 taps
let particleIdCounter = 0;

function spawnParticle(payload: {
    type: 'emoji' | 'chat';
    src?: string;
    text?: string;
}) {
    const id = ++particleIdCounter;
    let left: string;
    let rot: string;
    let dx: number;
    let top: string;

    if (payload.type === 'chat') {
        left = '50%';
        rot = '0deg';
        dx = (Math.random() - 0.5) * 16;
        top = '10%';
    } else {
        left = `${45 + (Math.random() - 0.5) * 15}%`;
        rot = `${(Math.random() - 0.5) * 20}deg`;
        dx = (Math.random() - 0.5) * 45;
        top = '15%';
    }

    const particle: XPetParticle = {
        id,
        type: payload.type,
        src: payload.src,
        text: payload.text,
        style: {
            '--drift-x': `${dx}px`,
            '--rot': rot,
            left,
            top,
        },
    };

    particles.value.push(particle);

    if (particles.value.length > 12) {
        particles.value.shift();
    }

    const timeoutId = setTimeout(() => {
        particles.value = particles.value.filter((p) => p.id !== id);
        particleTimeouts.delete(timeoutId);
    }, 1100);
    particleTimeouts.add(timeoutId);
}

function spawnRandomReaction() {
    if (!props.showReactions) {
        return;
    }

    tapCountSinceSpeech++;

    if (tapCountSinceSpeech >= nextSpeechThreshold) {
        const quote = getRandomDialogue();
        spawnParticle({ type: 'chat', text: quote });
        tapCountSinceSpeech = 0;
        nextSpeechThreshold = Math.floor(Math.random() * 4) + 3;
    } else {
        const randomEmote =
            props.emote ||
            DEFAULT_EMOTES[Math.floor(Math.random() * DEFAULT_EMOTES.length)];
        spawnParticle({ type: 'emoji', src: getEmoteUrl(randomEmote) });
    }
}

function triggerTap(
    side: 'left' | 'right' | null = null,
    withReaction = false,
) {
    const isLeft =
        side === 'left' ? true : side === 'right' ? false : !wasLeft.value;

    if (!isLeft) {
        farHit.value = false;

        if (leftTimer) {
            clearTimeout(leftTimer);
            leftTimer = null;
        }

        nearHit.value = true;

        if (rightTimer) {
            clearTimeout(rightTimer);
        }

        rightTimer = setTimeout(() => {
            nearHit.value = false;
        }, props.hitDuration);
    } else {
        nearHit.value = false;

        if (rightTimer) {
            clearTimeout(rightTimer);
            rightTimer = null;
        }

        farHit.value = true;

        if (leftTimer) {
            clearTimeout(leftTimer);
        }

        leftTimer = setTimeout(() => {
            farHit.value = false;
        }, props.hitDuration);
    }

    wasLeft.value = isLeft;

    if (withReaction) {
        spawnRandomReaction();
    }
}

function triggerPat() {
    isPatted.value = true;

    if (patTimer) {
        clearTimeout(patTimer);
    }

    patTimer = setTimeout(() => {
        isPatted.value = false;
    }, 600);
}

let downX = 0;
let downY = 0;
let downTime = 0;
let isPointerMoved = false;

function handlePointerDown(e: PointerEvent) {
    if (!props.interactive) {
        return;
    }

    if (e.button !== 0 && e.pointerType === 'mouse') {
        return;
    }

    downX = e.clientX;
    downY = e.clientY;
    downTime = window.performance.now();
    isPointerMoved = false;

    triggerPat();
    triggerTap(null, false);
    emit('punch', { side: farHit.value ? 'left' : 'right' });
}

function handlePointerMove(e: PointerEvent) {
    if (!props.interactive || isPointerMoved) {
        return;
    }

    const dist = Math.hypot(e.clientX - downX, e.clientY - downY);

    if (dist >= 10) {
        isPointerMoved = true;
    }
}

function handlePointerUp(e: PointerEvent) {
    if (!props.interactive) {
        return;
    }

    if (e.button !== 0 && e.pointerType === 'mouse') {
        return;
    }

    const dist = Math.hypot(e.clientX - downX, e.clientY - downY);
    const pressDuration = window.performance.now() - downTime;

    // Held for 450ms+ means a hold/long-press, not a tap
    if (!isPointerMoved && dist < 10 && pressDuration < 450) {
        spawnRandomReaction();
        emit('tap', e);
    }
}

function handlePointerCancel() {
    isPointerMoved = true;
}

function cleanup() {
    if (leftTimer) {
        clearTimeout(leftTimer);
    }

    if (rightTimer) {
        clearTimeout(rightTimer);
    }

    if (patTimer) {
        clearTimeout(patTimer);
    }

    particleTimeouts.forEach((t) => clearTimeout(t));
    particleTimeouts.clear();
}

onBeforeUnmount(() => {
    cleanup();
});

defineExpose({
    triggerTap,
    triggerPat,
    spawnParticle,
});
</script>

<template>
    <div class="xpet-container" :style="containerStyle">
        <!-- 4-Layer Sprite Renderer Box -->
        <div
            class="xpet-sprite-box"
            :class="{ bobbing: bob && !isPlaying, patted: isPatted }"
            @pointerdown="handlePointerDown"
            @pointermove="handlePointerMove"
            @pointerup="handlePointerUp"
            @pointercancel="handlePointerCancel"
        >
            <!-- Layer 1: Body Base (Idle / Punch) -->
            <img
                :src="getSkinUrl('left')"
                :style="bodyIdleStyle"
                class="xpet-layer body"
                :class="{ hidden: farHit }"
                alt=""
                loading="eager"
                decoding="async"
            />
            <img
                :src="getSkinUrl('left_punch')"
                :style="bodyPunchStyle"
                class="xpet-layer body punch"
                :class="{ hidden: !farHit }"
                alt=""
                loading="eager"
                decoding="async"
            />

            <!-- Layer 2: Hat / Accessory (Middle Layer) -->
            <img
                v-if="hat && hatStyle"
                :src="getHatUrl(hat)"
                :style="hatStyle"
                class="xpet-layer hat"
                alt=""
                loading="eager"
                decoding="async"
            />

            <!-- Layer 3: Body Front / Near Paw (Top Layer) -->
            <img
                :src="getSkinUrl('right')"
                :style="frontIdleStyle"
                class="xpet-layer front"
                :class="{ hidden: nearHit }"
                alt=""
                loading="eager"
                decoding="async"
            />
            <img
                :src="getSkinUrl('right_punch')"
                :style="frontPunchStyle"
                class="xpet-layer front punch"
                :class="{ hidden: !nearHit }"
                alt=""
                loading="eager"
                decoding="async"
            />
        </div>

        <!-- Slot for badge / overlay buttons (rendered above cat sprite) -->
        <slot />

        <!-- Floating Particles & Emoji Overlay (rendered above badge and sprite) -->
        <div class="xpet-particles">
            <div
                v-for="p in particles"
                :key="p.id"
                class="xpet-particle"
                :style="p.style"
            >
                <img
                    v-if="p.type === 'emoji' && p.src"
                    :src="p.src"
                    class="h-6 w-6 object-contain drop-shadow"
                    alt=""
                />
                <div
                    v-else-if="p.type === 'chat'"
                    class="rounded-2xl border border-primary/40 bg-card/95 px-3 py-1.5 text-xs font-bold whitespace-nowrap text-foreground shadow-lg backdrop-blur-md"
                >
                    {{ p.text }}
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.xpet-container {
    position: relative;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: var(--xpet-size, 180px);
    height: var(--xpet-size, 180px);
    user-select: none;
    -webkit-user-select: none;
    -webkit-touch-callout: none;
    touch-action: none;
}

.xpet-sprite-box {
    position: relative;
    width: 100%;
    height: 100%;
    cursor: pointer;
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    transition: transform 0.12s cubic-bezier(0.34, 1.56, 0.64, 1);
    -webkit-touch-callout: none;
    touch-action: none;
}

.xpet-sprite-box:active {
    transform: scale(0.96);
}

.xpet-layer {
    position: absolute;
    pointer-events: none;
    image-rendering: auto;
    -webkit-backface-visibility: hidden;
    backface-visibility: hidden;
    transform-origin: center center;
}

.xpet-layer.hidden {
    display: none !important;
}

.xpet-layer.body {
    z-index: 10;
}

.xpet-layer.hat {
    z-index: 20;
}

.xpet-layer.front {
    z-index: 30;
}

/* Idle Bobbing Animation (When Paused / Idle) */
.xpet-sprite-box.bobbing {
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    animation: xpet-bob 0.75s ease-in-out infinite alternate;
}

@keyframes xpet-bob {
    from {
        transform: scaleY(0.95);
    }
    to {
        transform: scaleY(1);
    }
}

/* Pet Patting / Squash Reaction */
.xpet-sprite-box.patted {
    transform: scale(1.06, 0.92);
}

.xpet-particles {
    position: absolute;
    inset: 0;
    pointer-events: none;
    overflow: visible;
    z-index: 50;
}

.xpet-particle {
    position: absolute;
    pointer-events: none;
    animation: particleBurst 1.1s cubic-bezier(0.2, 0.8, 0.25, 1) forwards;
    will-change: transform, opacity;
}

@keyframes particleBurst {
    0% {
        opacity: 0;
        transform: translate(-50%, 0) scale(0.65);
    }
    14% {
        opacity: 1;
        transform: translate(calc(-50% + var(--drift-x, 0px) * 0.15), -16px)
            scale(1);
    }
    72% {
        opacity: 1;
        transform: translate(calc(-50% + var(--drift-x, 0px) * 0.75), -68px)
            scale(1);
    }
    100% {
        opacity: 0;
        transform: translate(calc(-50% + var(--drift-x, 0px)), -92px)
            scale(0.95);
    }
}
</style>
