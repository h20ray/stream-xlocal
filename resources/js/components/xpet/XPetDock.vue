<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import XPet from '@/components/xpet/XPet.vue';
import XPetEvolutionCelebration from '@/components/xpet/XPetEvolutionCelebration.vue';
import XPetModal from '@/components/xpet/XPetModal.vue';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { useXPetShared } from '@/composables/xpet/useXPet';
import { useXPetPhysics } from '@/composables/xpet/useXPetPhysics';
import { useXPetRhythm } from '@/composables/xpet/useXPetRhythm';

const page = usePage();
const { state: playerState } = useXLocalPlayer();
const { petData, fetchPetData, interact } = useXPetShared();
const { offsetX, startDrag, isDragging } = useXPetPhysics();

const petRef = ref<InstanceType<typeof XPet> | null>(null);
const showModal = ref(false);

// Evolution popup state
const showEvolution = ref(false);
const evolutionStage = ref('common');
const evolutionSkin = ref('Cat');
const evolutionRarity = ref('common');

const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const isDockVisible = computed(
    () =>
        Boolean(playerState.station) &&
        !playerState.isExpanded &&
        !playerState.isFullscreen,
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

onMounted(() => {
    if (shouldLoadPet.value) {
        fetchPetData();
    }
});

watch(shouldLoadPet, (active) => {
    if (active) {
        fetchPetData();
    }
});

function handlePetTap() {
    if (isAuthenticated.value) {
        interact();
    }
}

function handleOpenHub() {
    if (isAuthenticated.value && petData.value) {
        showModal.value = true;
    }
}
</script>

<template>
    <div>
        <!-- Render dock only when player is visible and xPet is enabled -->
        <div
            v-if="isDockVisible && petData?.is_enabled !== false"
            class="xpet-dock-root pointer-events-none fixed z-40 transition-all duration-300 select-none"
            :style="{
                left: `calc(50% + ${offsetX}px)`,
                bottom: '56px',
                transform: 'translateX(-50%)',
            }"
        >
            <!-- Draggable Wrapper Container -->
            <div
                class="pointer-events-auto relative flex flex-col items-center"
                :class="{
                    'cursor-grab': !isDragging,
                    'cursor-grabbing': isDragging,
                }"
                @pointerdown="startDrag"
                @dblclick="handleOpenHub"
            >
                <!-- Quick Hub Launch Trigger Button -->
                <button
                    v-if="isAuthenticated && petData"
                    type="button"
                    class="absolute -top-3 z-50 flex items-center gap-1 rounded-full border border-primary/30 bg-card/90 px-2 py-0.5 text-[9px] font-bold text-primary shadow-xs backdrop-blur-md transition-transform hover:scale-105"
                    @click.stop="handleOpenHub"
                >
                    <span>{{ petData.pet_name }}</span>
                    <span class="opacity-70">Lv.{{ petData.level }}</span>
                </button>

                <!-- Main Sprite Renderer -->
                <XPet
                    ref="petRef"
                    :skin="petData?.outfits?.skin || 'Cat'"
                    :hat="petData?.outfits?.hat || null"
                    :emote="petData?.outfits?.emote || 'SymbolSparkleEmoji'"
                    :size="100"
                    :bob="true"
                    :interactive="true"
                    :is-playing="Boolean(playerState.isPlaying)"
                    @tap="handlePetTap"
                />
            </div>
        </div>

        <!-- Master Listener Pet Hub Modal -->
        <XPetModal v-if="petData" v-model:open="showModal" :pet="petData" />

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
}
</style>
