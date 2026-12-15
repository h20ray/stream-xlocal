<script setup lang="ts">
import {
    DEFAULT_CAT_SIZE,
    DEFAULT_HIT_DURATION,
} from '@/components/xpet/data/constants';
import { useXPetParticles } from '@/composables/xpet/useXPetParticles';
import type { XPetPopupVariant } from '@/composables/xpet/useXPetParticles';
import { cleanSkinName, useXPetSprite } from '@/composables/xpet/useXPetSprite';

export type {
    XPetParticle,
    XPetPopupVariant,
} from '@/composables/xpet/useXPetParticles';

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
        ambientMode?: 'none' | 'grooving' | 'sleeping';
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
        ambientMode: 'none',
    },
);

const emit = defineEmits<{
    (e: 'tap', event?: PointerEvent | KeyboardEvent): void;
    (e: 'punch', payload: { side: 'left' | 'right' }): void;
}>();

const { particles, spawnParticle, spawnPopup } = useXPetParticles();

const {
    farHit,
    nearHit,
    isPatted,
    assetUrl,
    bodyIdleStyle,
    bodyPunchStyle,
    frontIdleStyle,
    frontPunchStyle,
    hatStyle,
    containerStyle,
    triggerTap,
    triggerPat,
    handlePointerDown,
    handlePointerMove,
    handlePointerUp,
    handlePointerCancel,
    handleKeyActivate,
} = useXPetSprite(props, {
    spawnParticle,
    spawnPopup,
    onTap: (e) => emit('tap', e),
    onPunch: (payload) => emit('punch', payload),
});

function popupClasses(variant?: XPetPopupVariant): string {
    switch (variant) {
        case 'coins':
            return 'rounded-full border border-amber-400/60 bg-amber-500/95 px-2 py-0.5 text-[11px] font-black text-white shadow-md';
        case 'exp':
            return 'rounded-full border border-primary/50 bg-primary/95 px-2 py-0.5 text-[11px] font-black text-primary-foreground shadow-md';
        case 'combo':
            return 'rounded-full border border-rose-400/60 bg-gradient-to-r from-rose-500 to-amber-500 px-2.5 py-0.5 text-[11px] font-black tracking-tight text-white shadow-lg';
        case 'heart':
            return 'text-base font-black text-rose-500 drop-shadow-sm';
        case 'note':
            return 'text-sm font-black text-primary drop-shadow-sm';
        case 'zzz':
            return 'text-xs font-extrabold tracking-wide text-indigo-400/90 drop-shadow-xs';
        default:
            return 'rounded-full border border-border bg-card/95 px-2 py-0.5 text-[11px] font-bold text-foreground shadow-md';
    }
}

defineExpose({
    triggerTap,
    triggerPat,
    spawnParticle,
    spawnPopup,
});
</script>

<template>
    <div class="xpet-container" :style="containerStyle">
        <div
            class="xpet-sprite-box"
            :class="{
                bobbing: bob && !isPlaying && ambientMode !== 'sleeping',
                sleeping: ambientMode === 'sleeping',
                patted: isPatted,
                'cursor-pointer': interactive,
            }"
            :role="interactive ? 'button' : undefined"
            :tabindex="interactive ? 0 : undefined"
            :aria-label="interactive ? cleanSkinName(skin) : undefined"
            @pointerdown="handlePointerDown"
            @pointermove="handlePointerMove"
            @pointerup="handlePointerUp"
            @pointercancel="handlePointerCancel"
            @keydown.enter.prevent="handleKeyActivate"
            @keydown.space.prevent="handleKeyActivate"
        >
            <img
                :src="assetUrl(`skins/${cleanSkinName(skin)}`, 'left.png')"
                :style="bodyIdleStyle"
                class="xpet-layer body"
                :class="{ hidden: farHit }"
                alt=""
                loading="eager"
                decoding="async"
            />
            <img
                :src="
                    assetUrl(`skins/${cleanSkinName(skin)}`, 'left_punch.png')
                "
                :style="bodyPunchStyle"
                class="xpet-layer body punch"
                :class="{ hidden: !farHit }"
                alt=""
                loading="eager"
                decoding="async"
            />
            <img
                v-if="hat && hatStyle"
                :src="assetUrl('hats', `${hat}.png`)"
                :style="hatStyle"
                class="xpet-layer hat"
                alt=""
                loading="eager"
                decoding="async"
            />
            <img
                :src="assetUrl(`skins/${cleanSkinName(skin)}`, 'right.png')"
                :style="frontIdleStyle"
                class="xpet-layer front"
                :class="{ hidden: nearHit }"
                alt=""
                loading="eager"
                decoding="async"
            />
            <img
                :src="
                    assetUrl(`skins/${cleanSkinName(skin)}`, 'right_punch.png')
                "
                :style="frontPunchStyle"
                class="xpet-layer front punch"
                :class="{ hidden: !nearHit }"
                alt=""
                loading="eager"
                decoding="async"
            />
        </div>

        <slot />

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
                <span
                    v-else-if="p.type === 'popup'"
                    class="inline-block whitespace-nowrap"
                    :class="popupClasses(p.variant)"
                >
                    {{ p.text }}
                </span>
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
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    transition:
        filter 0.35s ease,
        opacity 0.35s ease;
    -webkit-touch-callout: none;
    touch-action: none;
}

.xpet-sprite-box.sleeping {
    filter: brightness(0.92) saturate(0.88);
    animation: xpet-sleep 2.8s ease-in-out infinite alternate;
}

.xpet-sprite-box.bobbing {
    animation: xpet-bob 0.75s ease-in-out infinite alternate;
}

.xpet-sprite-box.patted {
    animation: xpet-squash-spring 0.32s cubic-bezier(0.34, 1.56, 0.64, 1)
        forwards;
}

.xpet-layer {
    position: absolute;
    pointer-events: none;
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
    animation: particleBurst 1.05s cubic-bezier(0.2, 0.8, 0.25, 1) forwards;
    will-change: transform, opacity;
}

@keyframes xpet-bob {
    from {
        transform: scaleY(0.95);
    }
    to {
        transform: scaleY(1);
    }
}

@keyframes xpet-sleep {
    from {
        transform: scale(1.02, 0.94);
    }
    to {
        transform: scale(0.99, 0.98);
    }
}

@keyframes xpet-squash-spring {
    0% {
        transform: scale(1.16, 0.84);
    }
    55% {
        transform: scale(0.94, 1.06);
    }
    100% {
        transform: scale(1, 1);
    }
}

@keyframes particleBurst {
    0% {
        opacity: 0;
        transform: translate(-50%, 0) rotate(var(--rot, 0deg)) scale(0.65);
    }
    16% {
        opacity: 1;
        transform: translate(calc(-50% + var(--drift-x, 0px) * 0.2), -16px)
            rotate(var(--rot, 0deg)) scale(1.04);
    }
    72% {
        opacity: 1;
        transform: translate(calc(-50% + var(--drift-x, 0px) * 0.78), -66px)
            rotate(var(--rot, 0deg)) scale(1);
    }
    100% {
        opacity: 0;
        transform: translate(calc(-50% + var(--drift-x, 0px)), -90px)
            rotate(var(--rot, 0deg)) scale(0.92);
    }
}

@media (prefers-reduced-motion: reduce) {
    .xpet-sprite-box.bobbing,
    .xpet-sprite-box.sleeping,
    .xpet-sprite-box.patted,
    .xpet-particle {
        animation: none;
    }
}
</style>
