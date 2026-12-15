<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    DESKTOP_PLAYER_BOTTOM_OFFSET,
    DOCKED_PLAYER_BAR_HEIGHT,
    EXPANDED_PLAYER_HEIGHT,
    SPRITE_BASELINE_OFFSET,
    SPRITE_SOURCE_SIZE,
} from '@/components/xpet/data/constants';
import XPetDockPill from '@/components/xpet/dock/XPetDockPill.vue';
import XPet from '@/components/xpet/XPet.vue';
import XPetContextMenu from '@/components/xpet/XPetContextMenu.vue';
import XPetEvolutionCelebration from '@/components/xpet/XPetEvolutionCelebration.vue';
import XPetHatchCeremony from '@/components/xpet/XPetHatchCeremony.vue';
import XPetModal from '@/components/xpet/XPetModal.vue';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetPendingEvolution } from '@/composables/xpet/useXPet';
import {
    fireDockLevelUpBurst,
    useXPetDockGestures,
} from '@/composables/xpet/useXPetDockGestures';
import { useXPetLiveSync } from '@/composables/xpet/useXPetLiveSync';
import { useXPetPhysics } from '@/composables/xpet/useXPetPhysics';
import { useXPetRhythm } from '@/composables/xpet/useXPetRhythm';

const PET_DOCK_SIZE = 100;
const PAW_OVERLAP_PX = 6;

const { t } = useI18n();
const page = usePage();
const { state: playerState } = useXLocalPlayer();
const { petData, fetchPetData, interact, acknowledgeEvolution } =
    useXPetShared();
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
const petRef = ref<InstanceType<typeof XPet> | null>(null);
const contextMenuRef = ref<InstanceType<typeof XPetContextMenu> | null>(null);
const isContextMenuOpen = ref(false);
const showModal = ref(false);
const selectedHubTab = ref<'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden'>(
    'wardrobe',
);
const showEvolution = ref(false);
const activeEvolution = ref<XPetPendingEvolution | null>(null);
const showHatch = ref(false);
const hatchDismissed = ref(false);

const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const isXPetEnabled = computed(() => {
    const sharedXPet = page.props.xpet as { enabled?: boolean } | undefined;

    return sharedXPet?.enabled !== false && petData.value?.is_enabled !== false;
});
const isDockVisible = computed(
    () => Boolean(playerState.station) && !playerState.isFullscreen,
);
const shouldLoadPet = computed(
    () => isAuthenticated.value && Boolean(playerState.station),
);

const dockBottomPosition = computed(() => {
    const activeHeight = playerState.isExpanded
        ? EXPANDED_PLAYER_HEIGHT
        : DOCKED_PLAYER_BAR_HEIGHT;
    const elevation = isDesktop.value ? DESKTOP_PLAYER_BOTTOM_OFFSET : 0;
    const bottomPadding =
        (PET_DOCK_SIZE * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE;

    return `${Math.round(activeHeight + elevation - bottomPadding + PAW_OVERLAP_PX)}px`;
});

const dailyProgressPercent = computed(() => {
    const q = petData.value?.daily_quest;

    return Math.max(
        0,
        Math.min(100, q?.percentage ?? q?.progress_percentage ?? 0),
    );
});
const needsHatch = computed(() =>
    Boolean(petData.value && petData.value.has_hatched === false),
);
const hasPendingNotification = computed(() => {
    const pet = petData.value;

    if (!pet) {
        return false;
    }

    const q = pet.daily_quest;
    const questReady =
        (q?.claimable_count ?? 0) > 0 ||
        Boolean(q?.milestones?.some((m) => m.can_claim)) ||
        Boolean(
            (q?.can_claim || q?.is_achieved || q?.is_completed) &&
            !q?.is_claimed,
        );
    const patReady =
        pet.can_interact_today ||
        (pet.interaction_count_today ?? 0) < (pet.max_rewarded_pats ?? 3);

    return questReady || patReady || Boolean(pet.pending_evolution);
});

const {
    isElevatorBouncing,
    elevatorDirection,
    elevatorKey,
    didLongPress,
    cancelLongPress,
    handlePointerDown,
    handlePointerMove,
    handleContextMenu,
    handlePetTap,
} = useXPetDockGestures({
    isAuthenticated: () => isAuthenticated.value,
    isExpanded: () => playerState.isExpanded,
    isDragging,
    needsHatch: () => needsHatch.value,
    petData,
    startDrag,
    cancelDrag,
    interact,
    openContextMenu: (coords) => contextMenuRef.value?.openMenu(coords),
    openHatch: () => {
        showHatch.value = true;
    },
    spawnPopup: (text, variant) => petRef.value?.spawnPopup(text, variant),
    spawnChat: (text) => petRef.value?.spawnParticle({ type: 'chat', text }),
});

useXPetRhythm({
    isPlaying: () => Boolean(playerState.isPlaying && isDockVisible.value),
    onStrike: (side) => petRef.value?.triggerTap(side, false),
});

useXPetLiveSync({
    isEnabled: () =>
        isAuthenticated.value && isXPetEnabled.value && isDockVisible.value,
    onPopup: (text, variant) => petRef.value?.spawnPopup(text, variant),
    onSpeech: (text) => petRef.value?.spawnParticle({ type: 'chat', text }),
    onLevelUp: () => fireDockLevelUpBurst(),
    onEvolution: (evo) => {
        activeEvolution.value = evo;
        showEvolution.value = true;
    },
});

watch(
    () => petData.value?.pending_evolution,
    (evo) => {
        if (evo && isDockVisible.value && !showEvolution.value) {
            activeEvolution.value = evo;
            showEvolution.value = true;
        }
    },
    { immediate: true },
);

watch(
    [needsHatch, isDockVisible],
    ([pendingHatch, visible]) => {
        if (
            pendingHatch &&
            visible &&
            !hatchDismissed.value &&
            !showHatch.value
        ) {
            showHatch.value = true;
        }
    },
    { immediate: true },
);

function handleOpenHubTab(
    tab: 'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden',
): void {
    if (isAuthenticated.value && petData.value) {
        selectedHubTab.value = tab;
        showModal.value = true;
    }
}

async function handleEvolutionClose(): Promise<void> {
    showEvolution.value = false;
    activeEvolution.value = null;
    await acknowledgeEvolution();
}

function handleHatched(payload: { welcomeCoins: number }): void {
    hatchDismissed.value = false;

    if (payload.welcomeCoins > 0) {
        petRef.value?.spawnPopup(
            t('xpet.live_sync.coins_popup', { amount: payload.welcomeCoins }),
            'coins',
        );
    }
}

onMounted(() => {
    if (typeof window !== 'undefined') {
        ['left', 'left_punch', 'right', 'right_punch'].forEach((frame) => {
            const img = new Image();
            img.src = `/images/xpet/skins/Cat/${frame}.png`;
        });
    }

    if (shouldLoadPet.value) {
        fetchPetData();
    }
});

watch(shouldLoadPet, (active) => {
    if (active) {
        fetchPetData();
    }
});
</script>

<template>
    <div>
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
                    @open="isContextMenuOpen = true"
                    @close="
                        isContextMenuOpen = false;
                        didLongPress = false;
                    "
                >
                    <div
                        class="group pointer-events-auto relative flex flex-col items-center select-none"
                        :class="isDragging ? 'cursor-grabbing' : 'cursor-grab'"
                        style="touch-action: none; -webkit-touch-callout: none"
                        @pointerdown="handlePointerDown"
                        @pointermove="handlePointerMove"
                        @pointerup="cancelLongPress"
                        @pointercancel="cancelLongPress"
                        @contextmenu="handleContextMenu"
                    >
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
                                :ambient-mode="
                                    playerState.isPlaying
                                        ? 'grooving'
                                        : 'sleeping'
                                "
                                @tap="handlePetTap"
                            >
                                <XPetDockPill
                                    :is-authenticated="isAuthenticated"
                                    :needs-hatch="needsHatch"
                                    :is-context-menu-open="isContextMenuOpen"
                                    :pet-data="petData"
                                    :daily-progress-percent="
                                        dailyProgressPercent
                                    "
                                    :has-pending-notification="
                                        hasPendingNotification
                                    "
                                    @open-hatch="showHatch = true"
                                    @open-hub="handleOpenHubTab('wardrobe')"
                                />
                            </XPet>
                        </div>
                    </div>
                </XPetContextMenu>
            </div>
        </Transition>

        <XPetModal
            v-if="petData"
            v-model:open="showModal"
            :initial-tab="selectedHubTab"
            :pet="petData"
        />

        <XPetEvolutionCelebration
            v-model:open="showEvolution"
            :from-stage="activeEvolution?.from_stage || 'cat'"
            :new-stage="activeEvolution?.to_stage || 'common'"
            :new-skin="activeEvolution?.unlocked_skin || 'Cat'"
            :rarity="activeEvolution?.to_stage || 'common'"
            :coins-awarded="activeEvolution?.bonus_coins ?? 50"
            :exp-awarded="activeEvolution?.bonus_exp ?? 100"
            @close="handleEvolutionClose"
        />

        <XPetHatchCeremony
            v-model:open="showHatch"
            :starter-skin="petData?.outfits?.skin || 'Cat'"
            :initial-name="petData?.pet_name || ''"
            @hatched="handleHatched"
            @dismiss="hatchDismissed = true"
        />
    </div>
</template>

<style scoped src="./dock/xpet-dock.css" />
