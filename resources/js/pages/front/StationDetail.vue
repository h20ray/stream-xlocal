<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import StationProfileSkeleton from '@/components/skeleton/StationProfileSkeleton.vue';
import { Card } from '@/components/ui/card';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import {
    applyAndoruInkTokens,
    resolveStationSeedColor,
} from '@/lib/andoruColorSystem';
import { getPublicStationUrl } from '@/lib/stationUrl';
import type { SocialLink } from '@/types';
import type { StationLatestNewsData } from './news/types';
import StationGalleryGrid from './station/components/StationGalleryGrid.vue';
import StationHeroHeader from './station/components/StationHeroHeader.vue';
import StationLatestNews from './station/components/StationLatestNews.vue';
import StationNetworkGrid from './station/components/StationNetworkGrid.vue';
import StationRelatedGrid from './station/components/StationRelatedGrid.vue';
import StationSocialBar from './station/components/StationSocialBar.vue';
import type {
    GalleryImage,
    RelatedStation,
    StationNetworkData,
    StationProfile,
} from './station/types';

const props = withDefaults(
    defineProps<{
        station: StationProfile;
        gallery: GalleryImage[];
        network?: StationNetworkData | null;
        related: RelatedStation[];
        isFollowing: boolean;
        editUrl: string | null;
        isLoading?: boolean;
        latestNews?: StationLatestNewsData | null;
    }>(),
    {
        network: null,
        isLoading: false,
        latestNews: null,
    },
);

const { state, play, pause, load, isStationPlaying, isStationLoading } =
    useXLocalPlayer();
const { t } = useI18n();
const isFollowed = ref(props.isFollowing);
const isCurrentPlaying = computed(() => isStationPlaying(props.station.id));

// Keep the follow state in sync when Inertia reuses this component for a
// different station (same-page navigation), so a stale "Following" flag from
// the previously viewed station does not leak onto the new one.
watch(
    () => props.isFollowing,
    (value) => {
        isFollowed.value = value;
    },
);
const isCurrentLoading = computed(() => isStationLoading(props.station.id));
const page = usePage();
const siteSettings = computed(() => (page.props.siteSettings as any) || {});
const origin = computed(() => {
    if (typeof window !== 'undefined' && window.location.origin) {
        return window.location.origin;
    }

    return (siteSettings.value?.app_url as string) || 'https://xlocal.id';
});
const canonicalUrl = computed(
    () => origin.value + getPublicStationUrl(props.station),
);
const siteTitle = computed(() => siteSettings.value.site_title || 'xLocal');

// Mirror SeoService::forStation's title priority so the SPA tab title matches
// the SSR HTML after hydration: seo_title > now-playing track > location fallback.
const seoTitle = computed(() => {
    if (props.station.seo_title) {
        return props.station.seo_title;
    }

    const trackTitle = props.station.metadata?.title;
    const isNowPlaying =
        !!trackTitle && trackTitle !== 'Offline' && trackTitle !== 'Unknown';

    if (isNowPlaying) {
        const nowPlaying = `${trackTitle} - ${props.station.metadata?.artist ?? ''}`;

        return t('front.station.seo_now_playing_title', {
            nowPlaying,
            name: props.station.name,
            site: siteTitle.value,
        });
    }

    if (props.station.city) {
        return t('front.station.seo_location_title', {
            name: props.station.name,
            city: props.station.city,
            site: siteTitle.value,
        });
    }

    return t('front.station.seo_fallback_title', {
        name: props.station.name,
        site: siteTitle.value,
    });
});

const detailContainerRef = ref<HTMLElement | null>(null);

function updateStationColor() {
    if (detailContainerRef.value) {
        const seedColor = resolveStationSeedColor(
            props.station,
            siteSettings.value?.theme_color,
        );
        applyAndoruInkTokens(detailContainerRef.value, seedColor);
    }
}

onMounted(() => {
    updateStationColor();
});

watch(
    () =>
        resolveStationSeedColor(props.station, siteSettings.value?.theme_color),
    () => {
        updateStationColor();
    },
);

const isDescriptionExpanded = ref(false);

const descriptionParagraphs = computed(() => {
    if (!props.station.description) {
        return [];
    }

    return props.station.description
        .split(/\n\s*\n/)
        .map((p) => p.trim())
        .filter(Boolean);
});

const isMultiParagraph = computed(() => {
    // Premium stations display their full description without truncation
    if (props.station.is_premium) {
        return false;
    }

    if (descriptionParagraphs.value.length > 1) {
        return true;
    }

    return (props.station.description?.length ?? 0) > 240;
});

const displayedDescription = computed(() => {
    if (!isMultiParagraph.value || isDescriptionExpanded.value) {
        return props.station.description;
    }

    return descriptionParagraphs.value[0] || props.station.description;
});

const activeListeners = computed(() => {
    const staticCount =
        props.station.metadata?.listeners ?? props.station.listeners ?? 0;

    if (
        isCurrentPlaying.value &&
        typeof state.metadata.listeners === 'number'
    ) {
        return state.metadata.listeners;
    }

    return staticCount;
});

const socialLinks = computed<SocialLink[]>(() => {
    const links = props.station.social_links;

    if (!links) {
        return [];
    }

    const list = (
        Array.isArray(links) ? links : Object.values(links)
    ) as SocialLink[];

    return list.filter((link) => link && link.label && link.url);
});

onMounted(() => {
    if (!state.isPlaying) {
        loadStationPayload();
    }
});

function getStationPayload() {
    const s = props.station;
    const sj = s.settings_json;

    return {
        id: s.id,
        name: s.name,
        slug: s.slug,
        country: s.country,
        streamUrl: s.stream_url,
        logoUrl: s.logo_url,
        coverUrl: s.cover_url,
        cachedArtworkUrl: s.metadata?.artwork_url ?? null,
        initialTitle:
            s.metadata?.title && s.metadata.title !== 'Offline'
                ? s.metadata.title
                : '',
        initialArtist:
            s.metadata?.artist && s.metadata.artist !== 'Offline'
                ? s.metadata.artist
                : '',
        listeners: s.metadata?.listeners ?? s.listeners ?? 0,
        primaryColor: s.primary_color ?? null,
        secondaryColor: s.secondary_color ?? null,
        apiBaseUrl: s.api_base_url ?? null,
        stationIdentifier: s.station_identifier ?? null,
        provider: s.provider ?? null,
        supportsRequests: s.supports_requests ?? false,
        lyricsEnabled: sj?.lyrics_enabled ?? false,
        requestLocationRestrictionEnabled:
            sj?.request_location_restriction_enabled ?? false,
        latitude: sj?.latitude != null ? Number(sj.latitude) : null,
        longitude: sj?.longitude != null ? Number(sj.longitude) : null,
        radiusMeters:
            sj?.radius_meters != null ? Number(sj.radius_meters) : null,
        isPremium: s.is_premium,
        is_premium: s.is_premium,
        isVerified: s.is_verified,
        settings_json: s.settings_json,
        route_alias: s.route_alias ?? null,
        custom_slug: s.custom_slug ?? null,
        lyricsSyncOffset:
            sj?.lyrics_sync_offset != null ? Number(sj.lyrics_sync_offset) : 0,
        metadataMethod: (sj?.metadata_method || 'auto') as
            'auto' | 'websocket' | 'sse' | 'polling',
    };
}

function loadStationPayload(): void {
    load(getStationPayload());
}

function togglePlay(): void {
    if (isCurrentPlaying.value) {
        pause();
    } else {
        play(getStationPayload());
    }
}

function toggleFollow(): void {
    router.post(
        `/radio/${props.station.id}/follow`,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                isFollowed.value = !isFollowed.value;
            },
        },
    );
}

function handleRequestClick(): void {
    const payload = getStationPayload();

    if (state.station?.id !== payload.id) {
        play(payload);
    }

    state.activeTab = 'requests';
    state.isExpanded = true;
}
</script>

<template>
    <div ref="detailContainerRef">
        <Head>
            <title>{{ seoTitle }}</title>
            <link rel="canonical" :href="canonicalUrl" />
            <meta
                name="description"
                :content="
                    station.seo_description ||
                    station.description ||
                    siteSettings.seo_default_description
                "
            />
            <meta
                property="og:title"
                :content="station.seo_title || station.name"
            />
            <meta
                property="og:description"
                :content="
                    station.seo_description ||
                    station.description ||
                    siteSettings.seo_default_description
                "
            />
            <meta
                property="og:image"
                :content="
                    station.banner_url ||
                    station.cover_url ||
                    station.logo_url ||
                    siteSettings.seo_default_og_image
                "
            />
        </Head>

        <!-- Profile loading skeleton -->
        <StationProfileSkeleton v-if="isLoading" />

        <!-- Header Banner & Mobile Header -->
        <StationHeroHeader
            v-else
            :station="station"
            :is-followed="isFollowed"
            :is-current-playing="isCurrentPlaying"
            :is-current-loading="isCurrentLoading"
            :active-listeners="activeListeners"
            :edit-url="editUrl"
            @toggle-play="togglePlay"
            @toggle-follow="toggleFollow"
            @request-click="handleRequestClick"
        />

        <!-- Content Grid -->
        <div class="-mx-6">
            <div class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6">
                <div class="grid gap-10 lg:grid-cols-3">
                    <!-- Left Column -->
                    <div class="space-y-8 lg:col-span-2">
                        <section v-if="station.description">
                            <Card class="p-6 transition-all duration-300">
                                <p
                                    class="text-sm leading-relaxed whitespace-pre-line text-muted-foreground"
                                >
                                    {{ displayedDescription }}
                                </p>

                                <div
                                    v-if="isMultiParagraph"
                                    class="mt-4 flex items-center justify-end border-t border-border/40 pt-3"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary transition-colors hover:text-primary/80 focus:outline-none"
                                        @click="
                                            isDescriptionExpanded =
                                                !isDescriptionExpanded
                                        "
                                    >
                                        <component
                                            :is="
                                                isDescriptionExpanded
                                                    ? ChevronUp
                                                    : ChevronDown
                                            "
                                            class="size-4"
                                        />
                                        <span>
                                            {{
                                                isDescriptionExpanded
                                                    ? $t(
                                                          'front.station.show_less',
                                                      )
                                                    : $t(
                                                          'front.station.read_more',
                                                      )
                                            }}
                                        </span>
                                    </button>
                                </div>
                            </Card>
                        </section>

                        <StationLatestNews
                            v-if="latestNews && latestNews.posts.length"
                            :news="latestNews"
                        />

                        <StationGalleryGrid
                            v-if="gallery.length"
                            :gallery="gallery"
                        />
                    </div>

                    <!-- Right Sidebar -->
                    <div class="space-y-8">
                        <StationSocialBar
                            v-if="socialLinks.length"
                            :station="station"
                            :social-links="socialLinks"
                        />
                        <StationNetworkGrid
                            v-if="
                                network &&
                                network.stations &&
                                network.stations.length
                            "
                            :network="network"
                        />
                        <StationRelatedGrid
                            :related="related"
                            :is-premium="station.is_premium"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
