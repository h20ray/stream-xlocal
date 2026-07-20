<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BadgeCheck, Edit, Gem, Headphones, Heart, Pause, Play, Music } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { usePlayerStore } from '@/composables/usePlayerStore';

interface SocialLink { platform: string; url: string; }
interface GalleryImage { id: number; url: string; alt: string; }
interface RelatedStation { id: number; name: string; slug: string; country: string | null; country_code: string | null; genre: string | null; logo_url: string | null; stream_url: string; cover_url: string | null; listeners: number; }

interface StationProfile {
    id: number; name: string; slug: string; country: string | null; country_code: string | null;
    genre: string | null; description: string | null; stream_url: string;
    logo_url: string | null; cover_url: string | null; banner_url: string | null;
    listeners: number; is_verified: boolean; is_premium?: boolean; broadcast_year: number | null;
    social_links: SocialLink[]; primary_color: string | null; secondary_color: string | null;
    api_base_url: string | null; station_identifier: string | null;
    metadata: { title: string; artist: string; artwork_url?: string | null } | null;
    supports_requests?: boolean;
    settings_json?: {
        lyrics_enabled?: boolean;
        request_location_restriction_enabled?: boolean;
        latitude?: string | number | null;
        longitude?: string | number | null;
        radius_meters?: string | number | null;
    };
}

const props = defineProps<{
    station: StationProfile;
    gallery: GalleryImage[];
    related: RelatedStation[];
    isFollowing: boolean;
    editUrl: string | null;
}>();

const { state, play, pause, isStationPlaying } = usePlayerStore();
const isFollowed = ref(props.isFollowing);
const isCurrentPlaying = computed(() => isStationPlaying(props.station.id));

function togglePlay(): void {
    if (isCurrentPlaying.value) {
        pause();
    } else {
        play({
            id: props.station.id, name: props.station.name, slug: props.station.slug,
            country: props.station.country, streamUrl: props.station.stream_url,
            logoUrl: props.station.logo_url, coverUrl: props.station.cover_url,
            cachedArtworkUrl: props.station.metadata?.artwork_url ?? null,
            primaryColor: props.station.primary_color ?? null, secondaryColor: props.station.secondary_color ?? null,
            apiBaseUrl: props.station.api_base_url ?? null, stationIdentifier: props.station.station_identifier ?? null,
            supportsRequests: props.station.supports_requests ?? false,
            lyricsEnabled: props.station.settings_json?.lyrics_enabled ?? false,
            requestLocationRestrictionEnabled: props.station.settings_json?.request_location_restriction_enabled ?? false,
            latitude: props.station.settings_json?.latitude !== undefined && props.station.settings_json?.latitude !== null ? Number(props.station.settings_json.latitude) : null,
            longitude: props.station.settings_json?.longitude !== undefined && props.station.settings_json?.longitude !== null ? Number(props.station.settings_json.longitude) : null,
            radiusMeters: props.station.settings_json?.radius_meters !== undefined && props.station.settings_json?.radius_meters !== null ? Number(props.station.settings_json.radius_meters) : null,
            isPremium: props.station.is_premium,
            isVerified: props.station.is_verified,
        });
    }
}

function toggleFollow(): void {
    router.post(`/radio/${props.station.id}/follow`, {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isFollowed.value = !isFollowed.value;
        },
    });
}

function handleRequestClick(): void {
    const ps = {
        id: props.station.id,
        name: props.station.name,
        slug: props.station.slug,
        country: props.station.country,
        streamUrl: props.station.stream_url,
        logoUrl: props.station.logo_url,
        coverUrl: props.station.cover_url,
        cachedArtworkUrl: props.station.metadata?.artwork_url ?? null,
        primaryColor: props.station.primary_color ?? null,
        secondaryColor: props.station.secondary_color ?? null,
        apiBaseUrl: props.station.api_base_url ?? null,
        stationIdentifier: props.station.station_identifier ?? null,
        supportsRequests: props.station.supports_requests ?? false,
        lyricsEnabled: props.station.settings_json?.lyrics_enabled ?? false,
        requestLocationRestrictionEnabled: props.station.settings_json?.request_location_restriction_enabled ?? false,
        latitude: props.station.settings_json?.latitude !== undefined && props.station.settings_json?.latitude !== null ? Number(props.station.settings_json.latitude) : null,
        longitude: props.station.settings_json?.longitude !== undefined && props.station.settings_json?.longitude !== null ? Number(props.station.settings_json.longitude) : null,
        radiusMeters: props.station.settings_json?.radius_meters !== undefined && props.station.settings_json?.radius_meters !== null ? Number(props.station.settings_json.radius_meters) : null,
        isPremium: props.station.is_premium,
        isVerified: props.station.is_verified,
    };

    if (state.station?.id !== ps.id) {
        play(ps);
    }

    state.isExpanded = true;
}

function stationUrl(station: any): string {
    if (station.is_premium) {
        return `/${station.route_alias || station.slug}`;
    }

    const country = (station.country_code ?? station.country)?.toLowerCase() ?? 'intl';

    return `/radio/${country}/${station.slug}`;
}
</script>

<template>
    <Head :title="station.name" />

    <!-- Hero -->
        <section class="-mx-6 -mt-6 mb-6">
            <div class="relative w-full" style="aspect-ratio: 16/9; max-height: 480px;">
                <!-- Banner image -->
                <img v-if="station.banner_url || station.cover_url" :src="station.banner_url ?? station.cover_url ?? ''" :alt="station.name" class="size-full object-cover" />
                <div v-else class="size-full bg-gradient-to-br from-muted to-muted/50" />

                <!-- Gradient overlay -->
                <div class="absolute inset-x-0 top-0 -bottom-8 bg-gradient-to-t from-background from-20% via-background/60 to-transparent" />

                <!-- Content anchored to bottom of banner -->
                <div class="absolute inset-x-0 bottom-0 mx-auto max-w-5xl px-4 pb-5 sm:px-6">
                    <!-- Logo + name row -->
                    <div class="flex items-end gap-4 mb-4">
                        <div class="size-20 sm:size-28 shrink-0 overflow-hidden rounded-2xl bg-card shadow-lg">
                            <img v-if="station.logo_url" :src="station.logo_url" :alt="station.name" class="size-full object-cover" />
                            <div v-else class="flex size-full items-center justify-center">
                                <Headphones class="size-10 text-muted-foreground/30" />
                            </div>
                        </div>
                        <div class="min-w-0 flex-1 pb-1">
                            <div class="flex items-center gap-2.5 mb-0.5">
                                <div v-if="station.is_verified" class="flex items-center gap-1.5">
                                    <BadgeCheck class="size-4 text-blue-400" />
                                    <span class="text-xs font-medium text-blue-400">{{ $t('front.station.verified') }}</span>
                                </div>
                                <div v-if="station.is_premium" class="flex items-center gap-1.5">
                                    <Gem class="size-4 text-purple-400" />
                                    <span class="text-xs font-medium text-purple-400">{{ $t('front.station.premium') }}</span>
                                </div>
                            </div>
                            <h1 class="truncate text-xl font-bold text-foreground sm:text-3xl">{{ station.name }}</h1>
                            <p v-if="station.genre" class="truncate text-sm text-muted-foreground">{{ station.genre }}<span v-if="station.country" class="ml-1.5">· {{ station.country }}</span></p>
                            <div v-if="station.listeners > 0" class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground">
                                <Headphones class="size-3.5" /> {{ $t('front.station.listeners', { count: station.listeners }) }}
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-3">
                        <Button variant="default" size="lg" class="gap-2" @click="togglePlay">
                            <Pause v-if="isCurrentPlaying" class="size-5" fill="currentColor" /><Play v-else class="size-5 translate-x-px" fill="currentColor" />
                            {{ isCurrentPlaying ? $t('player.pause') : $t('player.play') }}
                        </Button>
                        <Button v-if="station.supports_requests" variant="outline" size="lg" class="gap-2" @click="handleRequestClick">
                            <Music class="size-4" />
                            {{ $t('front.station.requests') }}
                        </Button>
                        <Button v-else :variant="isFollowed ? 'default' : 'outline'" size="lg" class="gap-2" @click="toggleFollow">
                            <Heart class="size-4" :class="{ 'fill-current': isFollowed }" />
                            {{ isFollowed ? $t('front.station.following') : $t('front.station.follow') }}
                        </Button>
                        <Button v-if="editUrl" as-child variant="secondary" size="lg" class="gap-2 bg-white/10 hover:bg-white/20 text-white border border-white/10">
                            <Link :href="editUrl" class="flex items-center gap-2">
                                <Edit class="size-4" />
                                <span>{{ $t('common.actions.edit') }}</span>
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Content -->
        <div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6">
            <div class="grid gap-10 lg:grid-cols-3">
                <div class="space-y-10 lg:col-span-2">
                    <section v-if="station.description">
                        <h2 class="mb-4 text-lg font-semibold">{{ $t('front.station.about') }}</h2>
                        <Card class="p-6">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-muted-foreground">{{ station.description }}</p>
                        </Card>
                    </section>
                    <section v-if="gallery.length">
                        <h2 class="mb-4 text-lg font-semibold">{{ $t('front.station.gallery') }}</h2>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <div v-for="img in gallery" :key="img.id" class="overflow-hidden rounded-xl">
                                <img :src="img.url" :alt="img.alt" class="aspect-square w-full object-cover transition-transform hover:scale-105" />
                            </div>
                        </div>
                    </section>
                </div>
                <div class="space-y-8">
                    <section v-if="related.length">
                        <h2 class="mb-3 text-sm font-semibold text-muted-foreground uppercase tracking-wider">{{ $t('front.station.related') }}</h2>
                        <div class="space-y-2">
                            <Link
                                v-for="rel in related"
                                :key="rel.id"
                                :href="stationUrl(rel)"
                                class="flex flex-row items-center gap-3 rounded-xl border bg-card p-3 transition-colors hover:bg-muted/50"
                            >
                                <div class="size-10 shrink-0 overflow-hidden rounded-lg bg-muted">
                                    <img v-if="rel.logo_url" :src="rel.logo_url" :alt="rel.name" class="size-full object-cover" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ rel.name }}</p>
                                    <p class="truncate text-xs text-muted-foreground">{{ rel.genre }}</p>
                                </div>
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </div>
</template>
