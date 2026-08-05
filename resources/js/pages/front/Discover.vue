<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BadgeCheck, Gem, Loader2, Pause, Play, Radio } from '@lucide/vue';
import BannerSlider from '@/components/BannerSlider.vue';
import StationGridSkeleton from '@/components/skeleton/StationGridSkeleton.vue';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import type { PlayerStation } from '@/composables/useXLocalPlayer';
import { getPublicStationUrl } from '@/lib/stationUrl';

interface Station {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    genre: string | null;
    language: string | null;
    stream_url: string;
    logo_url: string | null;
    cover_url: string | null;
    primary_color: string | null;
    secondary_color: string | null;
    api_base_url: string | null;
    station_identifier: string | null;
    provider?: string | null;
    followers_count: number;
    supports_requests?: boolean;
    is_premium?: boolean;
    is_verified?: boolean;
    custom_slug?: string | null;
    route_alias?: string | null;
    settings_json?: {
        lyrics_enabled?: boolean;
        request_location_restriction_enabled?: boolean;
        latitude?: string | number | null;
        longitude?: string | number | null;
        radius_meters?: string | number | null;
        lyrics_sync_offset?: string | number | null;
        pwa_icon_url?: string | null;
        metadata_method?: string | null;
    };
    metadata: {
        title: string;
        artist: string;
        listeners: number;
        artwork_url: string | null;
    };
}

withDefaults(
    defineProps<{
        stations: { data: Station[] };
        filters: Record<string, string>;
        isLoading?: boolean;
    }>(),
    {
        isLoading: false,
    },
);

const { play, isStationPlaying, isStationLoading } = useXLocalPlayer();

function stationUrl(station: Station): string {
    return getPublicStationUrl(station);
}

function playStation(station: Station): void {
    const ps: PlayerStation = {
        id: station.id,
        name: station.name,
        slug: station.slug,
        country: station.country,
        streamUrl: station.stream_url,
        logoUrl: station.logo_url,
        coverUrl: station.cover_url,
        cachedArtworkUrl: station.metadata?.artwork_url ?? null,
        initialTitle:
            station.metadata?.title && station.metadata.title !== 'Offline'
                ? station.metadata.title
                : '',
        initialArtist:
            station.metadata?.artist && station.metadata.artist !== 'Offline'
                ? station.metadata.artist
                : '',
        primaryColor: station.primary_color ?? null,
        secondaryColor: station.secondary_color ?? null,
        apiBaseUrl: station.api_base_url ?? null,
        stationIdentifier: station.station_identifier ?? null,
        provider: station.provider ?? null,
        supportsRequests: station.supports_requests ?? false,
        lyricsEnabled: station.settings_json?.lyrics_enabled ?? false,
        requestLocationRestrictionEnabled:
            station.settings_json?.request_location_restriction_enabled ??
            false,
        latitude:
            station.settings_json?.latitude !== undefined &&
            station.settings_json?.latitude !== null
                ? Number(station.settings_json.latitude)
                : null,
        longitude:
            station.settings_json?.longitude !== undefined &&
            station.settings_json?.longitude !== null
                ? Number(station.settings_json.longitude)
                : null,
        radiusMeters:
            station.settings_json?.radius_meters !== undefined &&
            station.settings_json?.radius_meters !== null
                ? Number(station.settings_json.radius_meters)
                : null,
        isPremium: station.is_premium,
        isVerified: station.is_verified,
        route_alias: station.route_alias ?? null,
        custom_slug: station.custom_slug ?? null,
        lyricsSyncOffset:
            station.settings_json?.lyrics_sync_offset !== undefined &&
            station.settings_json?.lyrics_sync_offset !== null
                ? Number(station.settings_json.lyrics_sync_offset)
                : 0,
        metadataMethod: (station.settings_json?.metadata_method || 'auto') as
            'auto' | 'websocket' | 'sse' | 'polling',
    };
    play(ps);
}
</script>

<template>
    <Head :title="$t('front.discovery.title')" />

    <!-- Banner Slider -->
    <BannerSlider page="discover" />

    <h1 class="text-2xl font-bold">{{ $t('front.discovery.title') }}</h1>

    <StationGridSkeleton v-if="isLoading" />

    <div
        v-else
        class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
    >
        <div
            v-for="station in stations.data"
            :key="station.id"
            class="group flex flex-col items-center gap-3 rounded-xl border bg-card p-4 transition-colors hover:border-primary/30"
        >
            <!-- Artwork with play button -->
            <div class="relative size-20 overflow-hidden rounded-lg bg-muted">
                <img
                    v-if="station.logo_url"
                    :src="station.logo_url"
                    :alt="station.name"
                    class="size-full object-cover transition-transform group-hover:scale-110"
                />
                <div v-else class="flex size-full items-center justify-center">
                    <Radio class="size-8 text-muted-foreground/30" />
                </div>
                <!-- Play button: bottom-right -->
                <div
                    class="absolute right-3 bottom-3 opacity-0 transition-all duration-200 group-hover:opacity-100"
                    :class="{
                        'opacity-100':
                            isStationPlaying(station.id) ||
                            isStationLoading(station.id),
                    }"
                >
                    <button
                        type="button"
                        class="flex size-10 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-xl transition-transform hover:scale-105"
                        :aria-label="
                            isStationPlaying(station.id)
                                ? $t('player.pause')
                                : $t('player.play')
                        "
                        :disabled="isStationLoading(station.id)"
                        @click.prevent.stop="playStation(station)"
                    >
                        <Loader2
                            v-if="isStationLoading(station.id)"
                            class="size-4 animate-spin"
                        />
                        <Pause
                            v-else-if="isStationPlaying(station.id)"
                            class="size-4"
                        />
                        <Play v-else class="size-4 translate-x-px" />
                    </button>
                </div>
            </div>
            <div class="flex w-full min-w-0 flex-col items-center text-center">
                <Link
                    :href="stationUrl(station)"
                    class="inline-flex max-w-full items-center gap-1 text-sm font-medium transition-colors hover:text-primary"
                >
                    <span class="truncate">{{ station.name }}</span>
                    <BadgeCheck
                        v-if="station.is_verified"
                        class="size-3.5 shrink-0 text-blue-400"
                    />
                    <Gem
                        v-else-if="station.is_premium"
                        class="size-3.5 shrink-0 text-purple-400"
                    />
                </Link>
                <p class="w-full truncate text-xs text-muted-foreground">
                    {{ station.genre || station.country }}
                </p>
            </div>
        </div>
    </div>

    <p
        v-if="!isLoading && !stations.data.length"
        class="text-sm text-muted-foreground"
    >
        {{ $t('front.discovery.no_results') }}
    </p>
</template>
