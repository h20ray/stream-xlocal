<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch, watchEffect } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import CookieConsent from '@/components/CookieConsent.vue';
import FrontFooter from '@/components/front/FrontFooter.vue';
import FrontHeader from '@/components/FrontHeader.vue';
import FrontSidebar from '@/components/FrontSidebar.vue';
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import OfflineBanner from '@/components/OfflineBanner.vue';
import XPetDock from '@/components/xpet/XPetDock.vue';
import { syncPwaHead, usePwaInstall } from '@/composables/usePwaInstall';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import PlayerErrorFallbackModal from '@/layouts/front/player/PlayerErrorFallbackModal.vue';
import RadioPlayer from '@/layouts/front/RadioPlayer.vue';

const page = usePage();
const { state: playerState } = useXLocalPlayer();
const { isStandalone } = usePwaInstall();
const scrollContainerRef = ref<HTMLElement | null>(null);

function resetScroll(): void {
    if (scrollContainerRef.value) {
        scrollContainerRef.value.scrollTop = 0;
    }
}

// Reset scroll after the new page's DOM is in place. The `page.url` watcher
// with nextTick() is the reliable hook — the Inertia `navigate` event fires
// before the DOM swaps, so resetting there is immediately undone.
watch(
    () => page.url,
    () => {
        nextTick(() => {
            resetScroll();
        });
    },
);

const pageStation = computed(
    () =>
        (page.props as Record<string, unknown>).station as {
            is_premium?: boolean;
            name?: string;
        } | null,
);

// Premium station pages get a station-branded footer instead of the directory one.
const premiumStationName = computed(() =>
    pageStation.value?.is_premium ? (pageStation.value.name ?? null) : null,
);

// Premium stations get their own standalone PWA. Inside that installed app the
// web sidebar (and its toggle) would only add chrome, so hide them.
const isPremiumPwa = computed(
    () => Boolean(pageStation.value?.is_premium) && isStandalone.value,
);

const isPtcgPage = computed(() => {
    return page.url.startsWith('/ptcg');
});

watchEffect(() => {
    const props = page.props as any;
    const pwaData = props.stationPwa || props.pwa;

    if (pwaData) {
        syncPwaHead(pwaData);
    }
});
</script>

<template>
    <AppShell variant="sidebar">
        <FrontSidebar v-if="!isPremiumPwa" />

        <AppContent variant="sidebar" class="relative">
            <OfflineBanner />
            <ImpersonationBanner />
            <FrontHeader :hide-sidebar-toggle="isPremiumPwa" />

            <!-- Keep p-6 in sync with FrontFooter's -mx-6/-mb-6 edge-to-edge bleed. -->
            <div
                ref="scrollContainerRef"
                data-scroll-container
                class="flex flex-1 flex-col overflow-x-hidden overflow-y-auto"
                :class="isPtcgPage ? 'min-h-0' : 'gap-6 p-6'"
            >
                <slot />
                <FrontFooter
                    v-if="
                        !isPtcgPage &&
                        !isPremiumPwa &&
                        !page.url.startsWith('/settings')
                    "
                    :station-name="premiumStationName"
                />
            </div>

            <!--
                RadioPlayer is pure client-side state (audio element, reactive store).
                Wrapping in a div ensures the Transition always has a stable DOM anchor,
                preventing SSR/hydration mismatches from the v-if toggling the child.
            -->
            <div class="relative z-30 shrink-0">
                <Transition name="player-slide">
                    <RadioPlayer v-if="playerState.station" />
                </Transition>

                <!-- xPet Gamified Companion Dock anchored directly onto the player bar -->
                <XPetDock />
            </div>
        </AppContent>

        <!-- Error fallback modal is mounted at the layout root so it is always
             present, independent of whether the docked player (which only
             renders while a station is active) is mounted. -->
        <PlayerErrorFallbackModal />

        <!-- Cookie consent banner (gates third-party analytics scripts) -->
        <CookieConsent />
    </AppShell>
</template>
