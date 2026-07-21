<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import FrontHeader from '@/components/FrontHeader.vue';
import FrontSidebar from '@/components/FrontSidebar.vue';
import OfflineBanner from '@/components/OfflineBanner.vue';
import { usePlayerStore } from '@/composables/usePlayerStore';
import RadioPlayer from '@/layouts/front/RadioPlayer.vue';

const { state: playerState } = usePlayerStore();
</script>

<template>
    <AppShell variant="sidebar">
        <FrontSidebar />

        <AppContent variant="sidebar" class="relative">
            <OfflineBanner />
            <FrontHeader />

            <div class="flex flex-1 flex-col gap-6 overflow-y-auto p-6">
                <slot />
            </div>

            <!--
                RadioPlayer is pure client-side state (audio element, reactive store).
                Wrapping in a div ensures the Transition always has a stable DOM anchor,
                preventing SSR/hydration mismatches from the v-if toggling the child.
            -->
            <div class="shrink-0">
                <Transition name="player-slide">
                    <RadioPlayer v-if="playerState.station" />
                </Transition>
            </div>
        </AppContent>
    </AppShell>
</template>
