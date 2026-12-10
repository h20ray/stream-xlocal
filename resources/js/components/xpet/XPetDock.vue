<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue';
import {
    DESKTOP_PLAYER_BOTTOM_OFFSET,
    DOCKED_PLAYER_BAR_HEIGHT,
    EXPANDED_PLAYER_HEIGHT,
    SPRITE_BASELINE_OFFSET,
    SPRITE_SOURCE_SIZE,
} from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import XPetContextMenu from '@/components/xpet/XPetContextMenu.vue';
import XPetEvolutionCelebration from '@/components/xpet/XPetEvolutionCelebration.vue';
import XPetModal from '@/components/xpet/XPetModal.vue';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { useXPetShared } from '@/composables/xpet/useXPet';
import { useXPetPhysics } from '@/composables/xpet/useXPetPhysics';
import { useXPetRhythm } from '@/composables/xpet/useXPetRhythm';

const page = usePage();
const { state: playerState } = useXLocalPlayer();
const { petData, fetchPetData, interact } = useXPetShared();
const {
    offsetX,
    startDrag,
    cancelDrag,
    isDragging,
    isSlimeBouncing,
    slimeTransformStyle,
    resetPosition,
} = useXPetPhysics();

const isDesktop = useMediaQuery('(min-width: 768px)');

const PET_DOCK_SIZE = 100;
const PAW_OVERLAP_PX = 6;

const activePlayerHeight = computed(() => {
    if (playerState.isExpanded) {
        return EXPANDED_PLAYER_HEIGHT;
    }

    return DOCKED_PLAYER_BAR_HEIGHT;
});

// Player bar bottom elevation: 8px on desktop (from SidebarInset's md:peer-data-[variant=inset]:m-2), 0px on mobile
const playerBottomElevation = computed(() =>
    isDesktop.value ? DESKTOP_PLAYER_BOTTOM_OFFSET : 0,
);

// Automatically compute exact baseline alignment so paws rest and tap ON TOP of player bar:
// Note: On desktop (>=768px), the player bar is elevated by DESKTOP_PLAYER_BOTTOM_OFFSET (8px) via SidebarInset m-2.
// On mobile (<768px), SidebarInset has no margin (0px) and the player bar rests flush against the bottom edge.
const dockBottomPosition = computed(() => {
    const bottomPadding =
        (PET_DOCK_SIZE * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE;
    const calculatedPx = Math.round(
        activePlayerHeight.value +
            playerBottomElevation.value -
            bottomPadding +
            PAW_OVERLAP_PX -
            DESKTOP_PLAYER_BOTTOM_OFFSET,
    );

    return `${calculatedPx}px`;
});

const petRef = ref<InstanceType<typeof XPet> | null>(null);
const contextMenuRef = ref<InstanceType<typeof XPetContextMenu> | null>(null);
const isContextMenuOpen = ref(false);
const showModal = ref(false);
const selectedHubTab = ref<'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden'>(
    'wardrobe',
);

// Evolution popup state
const showEvolution = ref(false);
const evolutionStage = ref('common');
const evolutionSkin = ref('Cat');
const evolutionRarity = ref('common');

const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const isXPetEnabled = computed(() => {
    const sharedXPet = page.props.xpet as { enabled?: boolean } | undefined;

    if (sharedXPet?.enabled === false) {
        return false;
    }

    return petData.value?.is_enabled !== false;
});
const isDockVisible = computed(
    () => Boolean(playerState.station) && !playerState.isFullscreen,
);

// Auto neutral BPM drum rhythm
useXPetRhythm({
    isPlaying: () => Boolean(playerState.isPlaying && isDockVisible.value),
    onStrike: (side) => {
        if (petRef.value) {
            petRef.value.triggerTap(side, false);
        }
    },
});

// The dock is mounted at the layout root so it is always present (avoiding the
// CSS-clipping issue when nested inside the docked player), but it only ever
// needs pet data once a station is actually loaded — the dock is invisible
// otherwise. Fetching eagerly on every authenticated front page would issue a
// (DB-writing) /api/v1/xpet/me call even for users who never play a station,
// so we defer the fetch until a station is active.
const shouldLoadPet = computed(
    () => isAuthenticated.value && Boolean(playerState.station),
);

const isElevatorBouncing = ref(false);
const elevatorDirection = ref<'up' | 'down'>('up');
const elevatorKey = ref(0);
let elevatorTimer: ReturnType<typeof setTimeout> | null = null;

function preloadDefaultCatSprites() {
    if (typeof window === 'undefined') {
        return;
    }

    const frames = ['left', 'left_punch', 'right', 'right_punch'];

    for (const frame of frames) {
        const img = new Image();
        img.src = `/images/xpet/skins/Cat/${frame}.png`;
    }
}

watch(
    () => playerState.isExpanded,
    (expanded, oldExpanded) => {
        if (oldExpanded === undefined) {
            return;
        }

        elevatorDirection.value = expanded ? 'up' : 'down';
        elevatorKey.value++;
        isElevatorBouncing.value = true;

        if (elevatorTimer) {
            clearTimeout(elevatorTimer);
        }

        elevatorTimer = setTimeout(() => {
            isElevatorBouncing.value = false;
            elevatorTimer = null;
        }, 650);
    },
);

onMounted(() => {
    preloadDefaultCatSprites();

    if (shouldLoadPet.value) {
        fetchPetData();
    }
});

watch(shouldLoadPet, (active) => {
    if (active) {
        fetchPetData();
    }
});

const isBadgeVisible = ref(false);
let badgeTimer: ReturnType<typeof setTimeout> | null = null;

function showBadgeTemporarily() {
    isBadgeVisible.value = true;

    if (badgeTimer) {
        clearTimeout(badgeTimer);
    }

    badgeTimer = setTimeout(() => {
        isBadgeVisible.value = false;
        badgeTimer = null;
    }, 2800);
}

function handlePointerEnter(e: PointerEvent) {
    if (e.pointerType === 'mouse') {
        isBadgeVisible.value = true;
    }
}

function handlePointerLeave(e: PointerEvent) {
    if (e.pointerType === 'mouse') {
        isBadgeVisible.value = false;
    }
}

const LONG_PRESS_DURATION = 400;
const LONG_PRESS_SLOP = 18;
let longPressTimer: ReturnType<typeof setTimeout> | null = null;
let touchDownX = 0;
let touchDownY = 0;
const didLongPress = ref(false);

function cancelLongPress() {
    if (longPressTimer) {
        clearTimeout(longPressTimer);
        longPressTimer = null;
    }
}

function handlePointerDown(e: PointerEvent) {
    cancelLongPress();
    didLongPress.value = false;

    // Show badge stably on touch start and refresh inactivity timer
    if (e.pointerType !== 'mouse') {
        showBadgeTemporarily();
    }

    startDrag(e);

    // On touch/pen, detect touch-and-hold (long-press) to reveal context menu
    if (e.pointerType !== 'mouse' && isAuthenticated.value) {
        touchDownX = e.clientX;
        touchDownY = e.clientY;

        longPressTimer = setTimeout(() => {
            longPressTimer = null;

            if (!isDragging.value) {
                didLongPress.value = true;
                cancelDrag();

                if (
                    typeof navigator !== 'undefined' &&
                    'vibrate' in navigator
                ) {
                    try {
                        navigator.vibrate(40);
                    } catch {
                        // ignore vibration errors
                    }
                }

                if (contextMenuRef.value) {
                    contextMenuRef.value.openMenu({
                        clientX: touchDownX,
                        clientY: touchDownY,
                    });
                }
            }
        }, LONG_PRESS_DURATION);
    }
}

function handlePointerMove(e: PointerEvent) {
    if (longPressTimer) {
        const dist = Math.hypot(e.clientX - touchDownX, e.clientY - touchDownY);

        if (dist > LONG_PRESS_SLOP) {
            cancelLongPress();
        }
    }
}

function handlePointerUp() {
    cancelLongPress();
}

function handleContextMenu(e: MouseEvent) {
    e.preventDefault();
    e.stopPropagation();
    cancelLongPress();

    if (!isAuthenticated.value || isDragging.value) {
        return;
    }

    didLongPress.value = true;
    cancelDrag();

    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        try {
            navigator.vibrate(40);
        } catch {
            // ignore vibration errors
        }
    }

    if (contextMenuRef.value) {
        contextMenuRef.value.openMenu({
            clientX: e.clientX,
            clientY: e.clientY,
        });
    }
}

function handlePetTap() {
    if (didLongPress.value) {
        didLongPress.value = false;

        return;
    }

    if (isAuthenticated.value) {
        interact();
        showBadgeTemporarily();
    }
}

onBeforeUnmount(() => {
    cancelLongPress();

    if (elevatorTimer) {
        clearTimeout(elevatorTimer);
        elevatorTimer = null;
    }

    if (badgeTimer) {
        clearTimeout(badgeTimer);
        badgeTimer = null;
    }
});

function handleOpenHubTab(
    tab: 'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden',
) {
    if (isAuthenticated.value && petData.value) {
        selectedHubTab.value = tab;
        showModal.value = true;
    }
}

function handleOpenHub() {
    handleOpenHubTab('wardrobe');
}
</script>

<template>
    <div>
        <!-- Render dock only when player is visible and xPet is enabled, sliding in synchronously with player -->
        <Transition name="xpet-dock-slide">
            <div
                v-if="isDockVisible && isXPetEnabled"
                class="xpet-dock-root pointer-events-none fixed z-40 select-none"
                :class="{ 'is-dragging': isDragging }"
                :style="{
                    right: `calc(1.75rem - ${offsetX}px)`,
                    bottom: dockBottomPosition,
                }"
            >
                <XPetContextMenu
                    ref="contextMenuRef"
                    :disabled="!isAuthenticated || isDragging"
                    :has-custom-offset="Math.abs(offsetX) > 5"
                    @open-tab="handleOpenHubTab"
                    @reset-position="resetPosition"
                    @open="
                        isContextMenuOpen = true;
                        isBadgeVisible = false;
                    "
                    @close="
                        isContextMenuOpen = false;
                        didLongPress = false;
                    "
                >
                    <!-- Draggable Wrapper Container -->
                    <div
                        class="group pointer-events-auto relative flex flex-col items-center select-none"
                        :class="{
                            'cursor-grab': !isDragging,
                            'cursor-grabbing': isDragging,
                        }"
                        style="touch-action: none; -webkit-touch-callout: none"
                        @pointerdown="handlePointerDown"
                        @pointermove="handlePointerMove"
                        @pointerup="handlePointerUp"
                        @pointercancel="handlePointerUp"
                        @pointerenter="handlePointerEnter"
                        @pointerleave="handlePointerLeave"
                        @contextmenu="handleContextMenu"
                    >
                        <!-- Elastic Jelly Physics Sprite Wrapper -->
                        <div
                            :key="`elevator-${elevatorKey}`"
                            class="relative flex flex-col items-center justify-center select-none"
                            :class="{
                                'animate-xpet-jelly-wobble': isSlimeBouncing,
                                'animate-xpet-elevator-up':
                                    isElevatorBouncing &&
                                    elevatorDirection === 'up',
                                'animate-xpet-elevator-down':
                                    isElevatorBouncing &&
                                    elevatorDirection === 'down',
                            }"
                            :style="slimeTransformStyle"
                        >
                            <!-- Main Sprite Renderer -->
                            <XPet
                                ref="petRef"
                                :skin="petData?.outfits?.skin || 'Cat'"
                                :hat="petData?.outfits?.hat || null"
                                :emote="
                                    petData?.outfits?.emote ||
                                    'SymbolSparkleEmoji'
                                "
                                :size="PET_DOCK_SIZE"
                                :bob="
                                    !isDragging &&
                                    !isSlimeBouncing &&
                                    !isElevatorBouncing
                                "
                                :interactive="true"
                                :is-playing="Boolean(playerState.isPlaying)"
                                @tap="handlePetTap"
                            >
                                <!-- Quick Hub Launch Trigger Button (Fades out when inactive, sits below floating chat/emojis) -->
                                <button
                                    v-if="isAuthenticated && petData"
                                    type="button"
                                    class="absolute -top-3.5 z-[35] flex items-center gap-1 rounded-full border border-primary/30 bg-card/90 px-2 py-0.5 text-[9px] font-bold text-primary shadow-xs backdrop-blur-md transition-all duration-300 hover:scale-105"
                                    :class="[
                                        isBadgeVisible && !isContextMenuOpen
                                            ? 'pointer-events-auto translate-y-0 scale-100 opacity-100'
                                            : 'pointer-events-none -translate-y-1 scale-95 opacity-0 group-hover:pointer-events-auto group-hover:translate-y-0 group-hover:scale-100 group-hover:opacity-100',
                                    ]"
                                    @pointerdown.stop
                                    @click.stop="handleOpenHub"
                                >
                                    <span>{{ petData.pet_name }}</span>
                                    <span class="opacity-70"
                                        >Lv.{{ petData.level }}</span
                                    >
                                </button>
                            </XPet>
                        </div>
                    </div>
                </XPetContextMenu>
            </div>
        </Transition>

        <!-- Master Listener Pet Hub Modal -->
        <XPetModal
            v-if="petData"
            v-model:open="showModal"
            :initial-tab="selectedHubTab"
            :pet="petData"
        />

        <!-- Evolution Celebration Modal -->
        <XPetEvolutionCelebration
            v-model:open="showEvolution"
            :new-stage="evolutionStage"
            :new-skin="evolutionSkin"
            :rarity="evolutionRarity"
        />
    </div>
</template>

<style scoped>
.xpet-dock-root {
    touch-action: none;
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    transition: bottom 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.xpet-dock-root.is-dragging {
    transition: none !important;
}

/* Elastic entrance with stretch launch, impact landing squash, and spring wobble */
.xpet-dock-slide-enter-active {
    animation: xpetElasticLand 0.65s cubic-bezier(0.2, 0.9, 0.3, 1) forwards;
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    will-change: transform, opacity;
}

.xpet-dock-slide-leave-active {
    animation: xpetElasticExit 0.28s cubic-bezier(0.4, 0, 1, 1) forwards;
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    will-change: transform, opacity;
}

@keyframes xpetElasticLand {
    0% {
        opacity: 0;
        transform: translateY(calc(100% + 56px)) scale(0.82, 1.3);
    }
    35% {
        opacity: 1;
        transform: translateY(-12px) scale(0.88, 1.18);
    }
    55% {
        opacity: 1;
        transform: translateY(2px) scale(1.22, 0.82);
    }
    72% {
        opacity: 1;
        transform: translateY(-4px) scale(0.94, 1.08);
    }
    86% {
        opacity: 1;
        transform: translateY(0px) scale(1.04, 0.97);
    }
    100% {
        opacity: 1;
        transform: translateY(0px) scale(1, 1);
    }
}

@keyframes xpetElasticExit {
    0% {
        opacity: 1;
        transform: translateY(0px) scale(1, 1);
    }
    25% {
        opacity: 1;
        transform: translateY(-6px) scale(1.08, 0.92);
    }
    100% {
        opacity: 0;
        transform: translateY(calc(100% + 56px)) scale(0.85, 1.25);
    }
}

/* Elevator ride physics: stretch, impact squash on land, and spring wobble */
.animate-xpet-elevator-up {
    animation: xpetElevatorUp 0.65s cubic-bezier(0.2, 0.9, 0.3, 1) forwards;
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    will-change: transform;
}

.animate-xpet-elevator-down {
    animation: xpetElevatorDown 0.65s cubic-bezier(0.2, 0.9, 0.3, 1) forwards;
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    will-change: transform;
}

@keyframes xpetElevatorUp {
    0% {
        transform: scale(1.15, 0.85); /* Anticipation crouch before lift */
    }
    30% {
        transform: scale(0.86, 1.22) translateY(-8px); /* Upward acceleration stretch */
    }
    60% {
        transform: scale(1.22, 0.82) translateY(2px); /* Impact squash on expanded panel top */
    }
    78% {
        transform: scale(0.93, 1.08) translateY(-4px); /* Spring jiggle bounce */
    }
    90% {
        transform: scale(1.04, 0.98) translateY(0px); /* Secondary settle */
    }
    100% {
        transform: scale(1, 1) translateY(0px);
    }
}

@keyframes xpetElevatorDown {
    0% {
        transform: scale(
            0.92,
            1.14
        ); /* Upward float anticipation before drop */
    }
    35% {
        transform: scale(1.08, 0.92) translateY(4px); /* Downward drop */
    }
    60% {
        transform: scale(1.24, 0.8) translateY(2px); /* Impact squash landing on docked bar */
    }
    78% {
        transform: scale(0.94, 1.07) translateY(-3px); /* Spring rebound */
    }
    90% {
        transform: scale(1.03, 0.98) translateY(0px);
    }
    100% {
        transform: scale(1, 1) translateY(0px);
    }
}

.animate-xpet-jelly-wobble {
    animation: xpetJellyWobble 0.65s cubic-bezier(0.25, 1.4, 0.5, 1) forwards;
    transform-origin: 50% calc(100% * (1 - 59 / 256));
    will-change: transform;
}

@keyframes xpetJellyWobble {
    0% {
        transform: scale(1.24, 0.8) skewX(0deg);
    }
    20% {
        transform: scale(0.82, 1.2) translateY(-5px);
    }
    40% {
        transform: scale(1.14, 0.88) translateY(0px);
    }
    60% {
        transform: scale(0.93, 1.07) translateY(-2px);
    }
    80% {
        transform: scale(1.04, 0.97) translateY(0px);
    }
    100% {
        transform: scale(1, 1) skewX(0deg) translateY(0px);
    }
}
</style>
