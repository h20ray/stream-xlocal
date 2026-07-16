<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import FrontHeader from '@/components/FrontHeader.vue';
import FrontSidebar from '@/components/FrontSidebar.vue';
import { usePlayerStore } from '@/composables/usePlayerStore';
import RadioPlayer from '@/layouts/front/RadioPlayer.vue';

const { state: playerState } = usePlayerStore();
</script>

<template>
    <AppShell variant="sidebar">
        <FrontSidebar />

        <AppContent variant="sidebar">
            <FrontHeader />

            <div class="flex flex-1 flex-col gap-6 p-6">
                <slot />
            </div>

            <Transition name="player-slide">
                <RadioPlayer v-if="playerState.station" />
            </Transition>
        </AppContent>
    </AppShell>
</template>
