<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { MapPin } from '@lucide/vue';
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

export interface DetectedLocation {
    city?: string | null;
    region?: string | null;
    country?: string | null;
}

const props = withDefaults(
    defineProps<{
        stations?: Station[];
        featured?: Station[];
        latest?: Station[];
        nearbyStations?: Station[];
        detectedLocation?: DetectedLocation | null;
        isLoading?: boolean;
    }>(),
    {
        stations: () => [],
        featured: () => [],
        latest: () => [],
        nearbyStations: () => [],
        detectedLocation: null,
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

        <!-- Local / Nearby Stations Section (rendered when visitor location matches stations) -->
        <section
            v-if="
                !isLoading &&
                nearbyStations.length > 0 &&
                detectedLocation?.city
            "
            class="space-y-4 rounded-xl border border-primary/20 bg-primary/5 p-4 sm:p-5"
        >
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-sm"
                    >
                        <MapPin class="size-4" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold sm:text-lg">
                            {{
                                $t('front.discovery.nearby_stations_title', {
                                    city: detectedLocation.city,
                                })
                            }}
                        </h2>
                        <p
                            v-if="detectedLocation.region"
                            class="text-xs text-muted-foreground"
                        >
                            {{ detectedLocation.region }},
                            {{ detectedLocation.country }}
                        </p>
                    </div>
                </div>
                <Link
                    :href="`/discover?city=${encodeURIComponent(detectedLocation.city)}`"
                    class="text-xs font-medium text-primary transition-colors hover:underline"
                >
                    {{
                        $t('front.discovery.view_all_in_city', {
                            city: detectedLocation.city,
                        })
                    }}
                    &rarr;
                </Link>
            </div>
            <div
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 2xl:grid-cols-8"
            >
                <XLocalStationCard
                    v-for="station in nearbyStations"
                    :key="`nearby-${station.id}`"
                    :station="station"
                    :show-frequency="false"
                />
            </div>
        </section>

        <!-- Main Discovery Station Grid -->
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
