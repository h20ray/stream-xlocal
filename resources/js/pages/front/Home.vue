<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Radio } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import BannerSlider from '@/components/BannerSlider.vue';
import XLocalStationCard from '@/components/front/XLocalStationCard.vue';
import StationGridSkeleton from '@/components/skeleton/StationGridSkeleton.vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { Button } from '@/components/ui/button';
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

export interface NearbyMeta {
    tier?: string;
    primary_city?: string | null;
    region_name?: string | null;
    included_cities?: string[];
    browse_city?: string | null;
    count?: number;
}

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        stations?: Station[];
        featured?: Station[];
        latest?: Station[];
        nearbyStations?: Station[];
        nearbyMeta?: NearbyMeta | null;
        detectedLocation?: DetectedLocation | null;
        isLoading?: boolean;
    }>(),
    {
        stations: () => [],
        featured: () => [],
        latest: () => [],
        nearbyStations: () => [],
        nearbyMeta: null,
        detectedLocation: null,
        isLoading: false,
    },
);

const nearbySectionTitle = computed(() => {
    const meta = props.nearbyMeta;
    const city = meta?.primary_city || props.detectedLocation?.city;
    const region = meta?.region_name || props.detectedLocation?.region;

    if (meta?.tier === 'province' && region) {
        return t('front.discovery.nearby_province_title', { province: region });
    }

    if (meta?.tier === 'radius' && city) {
        return t('front.discovery.nearby_radius_title', { city });
    }

    if (city) {
        return t('front.discovery.nearby_city_title', { city });
    }

    // Pure radius fill with no resolvable city (coordinates only): use a
    // distinct label instead of the main "Discover Stations" grid heading.
    return t('front.discovery.nearby_around_you_title');
});

const nearbyDiscoveryUrl = computed(() => {
    // Server-computed browse city: for radius/province tiers it points at the
    // nearest resolved station's city so "View all" never opens an empty grid.
    const city = props.nearbyMeta?.browse_city || props.detectedLocation?.city;

    if (city) {
        return `/discover?city=${encodeURIComponent(city)}`;
    }

    return '/discover';
});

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

const page = usePage();

const origin = computed(() => {
    if (typeof window !== 'undefined' && window.location.origin) {
        return window.location.origin;
    }

    return (
        ((page.props.siteSettings as Record<string, any>)?.app_url as string) ||
        'https://xlocal.id'
    );
});

const canonicalUrl = computed(() => `${origin.value}/`);

const seoDescription = computed(
    () =>
        ((page.props.siteSettings as Record<string, any>)
            ?.seo_default_description as string) || '',
);
</script>

<template>
    <Head>
        <title>{{ $t('front.nav.home') }}</title>
        <meta name="description" :content="seoDescription" />
        <link rel="canonical" :href="canonicalUrl" />
    </Head>

    <div class="space-y-6">
        <!-- Banner Slider (with built-in fallback hero) -->
        <BannerSlider page="home" />

        <!-- Local / Nearby Stations Section (auto-filled, clean, and authentic) -->
        <section
            v-if="!isLoading && nearbyStations.length > 0"
            class="space-y-4 rounded-xl border border-primary/20 bg-primary/5 p-4 sm:p-5"
        >
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div
                        class="relative flex size-7 items-end justify-start overflow-hidden rounded-lg bg-primary/10 text-primary shadow-2xs"
                    >
                        <StationPlaceholderIcon
                            class="size-5"
                            variant="player"
                        />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold sm:text-lg">
                            {{ nearbySectionTitle }}
                        </h2>
                    </div>
                </div>
                <Link
                    :href="nearbyDiscoveryUrl"
                    class="flex items-center gap-1 text-xs font-medium text-primary transition-colors hover:underline"
                >
                    {{ $t('front.discovery.view_all') }}
                    <span>&rarr;</span>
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

    <!-- Sticky mobile CTA — sits above the docked player bar, mobile only -->
    <Button
        as-child
        size="lg"
        class="fixed right-4 bottom-24 z-30 rounded-full shadow-lg md:hidden"
    >
        <Link href="/stations">
            <Radio class="size-4" />
            {{ $t('front.hero.listen_now') }}
        </Link>
    </Button>
</template>
