<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import BannerSlider from '@/components/BannerSlider.vue';
import XLocalStationCard from '@/components/front/XLocalStationCard.vue';
import StationGridSkeleton from '@/components/skeleton/StationGridSkeleton.vue';
import type { StationLike } from '@/composables/player/stationToPlayerStation';

type Station = StationLike & {
    banner_url: string | null;
    description: string | null;
    followers_count: number;
};

const props = withDefaults(
    defineProps<{
        stations?: Station[];
        featured?: Station[];
        latest?: Station[];
        isLoading?: boolean;
    }>(),
    {
        stations: () => [],
        featured: () => [],
        latest: () => [],
        isLoading: false,
    },
);

// The grid is purely responsive via Tailwind breakpoints — every station the
// controller sends must be rendered. Never truncate to a full row here, or
// stations silently disappear.
const allStations = computed(() => {
    if (props.stations && props.stations.length > 0) {
        return props.stations;
    }

    const combined = (props.featured || []).concat(props.latest || []);
    const unique = new Map<number, Station>();

    for (const s of combined) {
        if (!unique.has(s.id)) {
            unique.set(s.id, s);
        }
    }

    return Array.from(unique.values());
});
</script>

<template>
    <Head :title="$t('front.nav.home')" />

    <div class="space-y-6">
        <!-- Banner Slider (with built-in fallback hero) -->
        <BannerSlider page="home" />

        <!-- Station Grid -->
        <section v-if="!isLoading && allStations.length">
            <h2 class="mb-4 text-lg font-semibold">
                {{ $t('front.discovery.title') }}
            </h2>
            <div
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 2xl:grid-cols-8"
            >
                <XLocalStationCard
                    v-for="station in allStations"
                    :key="station.id"
                    :station="station"
                    :show-frequency="false"
                />
            </div>
        </section>

        <!-- Station grid loading skeleton -->
        <StationGridSkeleton v-else-if="isLoading" />
    </div>
</template>
