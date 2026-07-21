<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BadgeCheck, Gem, Pause, Play, Radio } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { usePlayerStore } from '@/composables/usePlayerStore';
import type { PlayerStation } from '@/composables/usePlayerStore';

interface Station {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    city?: string | null;
    genre: string | null;
    stream_url: string;
    logo_url: string | null;
    cover_url: string | null;
    banner_url: string | null;
    description: string | null;
    primary_color: string | null;
    secondary_color: string | null;
    api_base_url: string | null;
    station_identifier: string | null;
    followers_count: number;
    supports_requests?: boolean;
    is_premium?: boolean;
    is_verified?: boolean;
    route_alias?: string | null;
    settings_json?: {
        lyrics_enabled?: boolean;
        request_location_restriction_enabled?: boolean;
        latitude?: string | number | null;
        longitude?: string | number | null;
        radius_meters?: string | number | null;
        lyrics_sync_offset?: string | number | null;
        pwa_icon_url?: string | null;
    };
    metadata: {
        title: string;
        artist: string;
        listeners: number;
        artwork_url?: string | null;
    };
}

const props = defineProps<{
    featured: Station[];
    latest: Station[];
}>();

const { play, pause, isStationPlaying } = usePlayerStore();

function toPlayerStation(station: Station): PlayerStation {
    return {
        id: station.id,
        name: station.name,
        slug: station.slug,
        country: station.country,
        streamUrl: station.stream_url,
        logoUrl: station.logo_url,
        coverUrl: station.cover_url,
        cachedArtworkUrl: station.metadata?.artwork_url ?? null,
        primaryColor: station.primary_color ?? null,
        secondaryColor: station.secondary_color ?? null,
        apiBaseUrl: station.api_base_url ?? null,
        stationIdentifier: station.station_identifier ?? null,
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
        lyricsSyncOffset:
            station.settings_json?.lyrics_sync_offset !== undefined &&
            station.settings_json?.lyrics_sync_offset !== null
                ? Number(station.settings_json.lyrics_sync_offset)
                : 2.0,
    };
}

function handlePlayClick(event: MouseEvent, station: Station): void {
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();

    if (isStationPlaying(station.id)) {
        pause();
    } else {
        play(toPlayerStation(station));
    }
}

function stationUrl(station: Station): string {
    if (station.is_premium) {
        return `/${station.route_alias || station.slug}`;
    }

    const country = station.country?.toLowerCase() ?? 'intl';

    return `/radio/${country}/${station.slug}`;
}

function stationLocation(station: Station): string {
    const parts = [station.country, station.city].filter(Boolean);

    if (parts.length > 0) {
        return parts.join(' - ');
    }

    return station.genre || '';
}

const hero = props.featured[0] ?? null;
const stations = props.featured.slice(1).concat(props.latest);
</script>

<template>
    <Head :title="$t('front.nav.home')" />

    <!-- Hero -->
    <div v-if="hero" class="relative overflow-hidden rounded-xl border bg-card">
        <div
            class="absolute inset-0 z-10 bg-gradient-to-r from-background via-background/70 to-transparent"
        />
        <img
            v-if="hero.banner_url || hero.cover_url"
            :src="hero.banner_url || hero.cover_url || ''"
            :alt="hero.name"
            class="absolute inset-0 size-full object-cover"
        />
        <div
            v-else
            class="absolute inset-0 bg-gradient-to-br from-muted to-muted/50"
        />

        <div class="relative z-20 flex min-h-[280px] flex-col justify-end p-8">
            <h1 class="max-w-md text-3xl font-bold tracking-tight">
                {{ hero.name }}
            </h1>
            <p
                v-if="hero.description"
                class="mt-2 line-clamp-2 max-w-md text-sm text-muted-foreground"
            >
                {{ hero.description }}
            </p>
            <div class="mt-4">
                <Button
                    @click="
                        isStationPlaying(hero.id)
                            ? pause()
                            : play(toPlayerStation(hero))
                    "
                >
                    <Pause
                        v-if="isStationPlaying(hero.id)"
                        class="size-4"
                        fill="currentColor"
                    />
                    <Play v-else class="size-4 translate-x-px" />
                    {{
                        isStationPlaying(hero.id)
                            ? $t('player.now_playing')
                            : $t('front.hero.listen_now')
                    }}
                </Button>
            </div>
        </div>
    </div>

    <!-- Welcome (no hero) -->
    <div v-else class="flex flex-col items-center justify-center py-16">
        <Radio class="size-12 text-muted-foreground/40" />
        <h1 class="mt-4 text-2xl font-bold">{{ $t('front.hero.title') }}</h1>
        <p class="mt-2 text-sm text-muted-foreground">
            {{ $t('front.hero.subtitle') }}
        </p>
    </div>

    <!-- Station Grid -->
    <section v-if="stations.length">
        <h2 class="mb-4 text-lg font-semibold">
            {{ $t('front.discovery.title') }}
        </h2>
        <div
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
        >
            <div
                v-for="station in stations"
                :key="station.id"
                class="group flex flex-col gap-3 rounded-xl p-3 transition-colors hover:bg-muted/50"
            >
                <!-- Artwork with play button -->
                <Link
                    :href="stationUrl(station)"
                    class="relative aspect-square w-full overflow-hidden rounded-lg bg-muted shadow-sm"
                >
                    <img
                        v-if="station.logo_url"
                        :src="station.logo_url"
                        :alt="station.name"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="flex size-full items-center justify-center"
                    >
                        <Radio class="size-10 text-muted-foreground/30" />
                    </div>
                    <!-- Play button: slides up from bottom on hover -->
                    <div
                        class="absolute right-3 bottom-3 translate-y-2 opacity-0 transition-all duration-200 ease-out group-hover:translate-y-0 group-hover:opacity-100"
                        :class="{
                            'translate-y-0 opacity-100': isStationPlaying(
                                station.id,
                            ),
                        }"
                    >
                        <button
                            type="button"
                            class="flex size-10 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-xl transition-transform hover:scale-105"
                            @click="handlePlayClick($event, station)"
                        >
                            <Pause
                                v-if="isStationPlaying(station.id)"
                                class="size-4"
                            />
                            <Play v-else class="size-4 translate-x-px" />
                        </button>
                    </div>
                </Link>

                <!-- Info: left-aligned, line-clamped -->
                <Link :href="stationUrl(station)" class="flex min-w-0 flex-col">
                    <div class="flex max-w-full items-center gap-1">
                        <p class="truncate text-sm leading-snug font-medium">
                            {{ station.name }}
                        </p>
                        <BadgeCheck
                            v-if="station.is_verified"
                            class="size-3.5 shrink-0 text-blue-400"
                        />
                        <Gem
                            v-else-if="station.is_premium"
                            class="size-3.5 shrink-0 text-purple-400"
                        />
                    </div>
                    <p
                        class="mt-1 line-clamp-2 text-xs leading-snug text-muted-foreground"
                    >
                        {{ stationLocation(station) }}
                    </p>
                </Link>
            </div>
        </div>
    </section>
</template>
