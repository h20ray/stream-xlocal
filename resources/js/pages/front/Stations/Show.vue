<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Edit,
    Headphones,
    Heart,
    Loader2,
    Music,
    Pause,
    Play,
    Users,
} from '@lucide/vue';
import { computed, ref, onMounted } from 'vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { usePlayerStore } from '@/composables/usePlayerStore';
import { getSocialIcon } from '@/lib/social';
import { getPublicStationUrl } from '@/lib/stationUrl';
import type { SocialLink } from '@/types';

interface GalleryImage {
    id: number;
    url: string;
    alt: string;
}
interface RelatedStation {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    country_code: string | null;
    genre: string | null;
    logo_url: string | null;
    stream_url: string;
    cover_url: string | null;
    listeners: number;
}

interface StationProfile {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    country_code: string | null;
    genre: string | null;
    description: string | null;
    stream_url: string;
    logo_url: string | null;
    cover_url: string | null;
    banner_url: string | null;
    listeners: number;
    is_verified: boolean;
    is_premium?: boolean;
    broadcast_year: number | null;
    social_links: SocialLink[];
    primary_color: string | null;
    secondary_color: string | null;
    api_base_url: string | null;
    station_identifier: string | null;
    provider?: string | null;
    metadata: {
        title: string;
        artist: string;
        artwork_url?: string | null;
        listeners?: number;
    } | null;
    supports_requests?: boolean;
    seo_title?: string | null;
    seo_description?: string | null;
    settings_json?: {
        lyrics_enabled?: boolean;
        request_location_restriction_enabled?: boolean;
        latitude?: string | number | null;
        longitude?: string | number | null;
        radius_meters?: string | number | null;
        lyrics_sync_offset?: string | number | null;
        pwa_icon_url?: string | null;
    };
}

const props = defineProps<{
    station: StationProfile;
    gallery: GalleryImage[];
    related: RelatedStation[];
    isFollowing: boolean;
    editUrl: string | null;
}>();

const { state, play, pause, load, isStationPlaying, isStationLoading } = usePlayerStore();
const isFollowed = ref(props.isFollowing);
const isCurrentPlaying = computed(() => isStationPlaying(props.station.id));
const isCurrentLoading = computed(() => isStationLoading(props.station.id));
const activeListeners = computed(() => {
    if (isCurrentPlaying.value && state.metadata.listeners > 0) {
        return state.metadata.listeners;
    }

    return props.station.metadata?.listeners ?? props.station.listeners ?? 0;
});

const page = usePage();
const siteSettings = computed(() => (page.props.siteSettings as any) || {});

const socialLinks = computed<SocialLink[]>(() => {
    const links = props.station.social_links;

    if (!links) {
        return [];
    }

    const list = (
        Array.isArray(links) ? links : Object.values(links)
    ) as SocialLink[];

    // Filter out invalid/empty items
    return list.filter((link) => link && link.label && link.url);
});

onMounted(() => {
    if (!state.isPlaying) {
        load({
            id: props.station.id,
            name: props.station.name,
            slug: props.station.slug,
            country: props.station.country,
            streamUrl: props.station.stream_url,
            logoUrl: props.station.logo_url,
            coverUrl: props.station.cover_url,
            cachedArtworkUrl: props.station.metadata?.artwork_url ?? null,
            initialTitle:
                props.station.metadata?.title &&
                props.station.metadata.title !== 'Offline'
                    ? props.station.metadata.title
                    : '',
            initialArtist:
                props.station.metadata?.artist &&
                props.station.metadata.artist !== 'Offline'
                    ? props.station.metadata.artist
                    : '',
            primaryColor: props.station.primary_color ?? null,
            secondaryColor: props.station.secondary_color ?? null,
            apiBaseUrl: props.station.api_base_url ?? null,
            stationIdentifier: props.station.station_identifier ?? null,
            provider: props.station.provider ?? null,
            supportsRequests: props.station.supports_requests ?? false,
            lyricsEnabled: props.station.settings_json?.lyrics_enabled ?? false,
            requestLocationRestrictionEnabled:
                props.station.settings_json
                    ?.request_location_restriction_enabled ?? false,
            latitude:
                props.station.settings_json?.latitude !== undefined &&
                props.station.settings_json?.latitude !== null
                    ? Number(props.station.settings_json.latitude)
                    : null,
            longitude:
                props.station.settings_json?.longitude !== undefined &&
                props.station.settings_json?.longitude !== null
                    ? Number(props.station.settings_json.longitude)
                    : null,
            radiusMeters:
                props.station.settings_json?.radius_meters !== undefined &&
                props.station.settings_json?.radius_meters !== null
                    ? Number(props.station.settings_json.radius_meters)
                    : null,
            isPremium: props.station.is_premium,
            isVerified: props.station.is_verified,
            lyricsSyncOffset:
                props.station.settings_json?.lyrics_sync_offset !== undefined &&
                props.station.settings_json?.lyrics_sync_offset !== null
                    ? Number(props.station.settings_json.lyrics_sync_offset)
                    : 2.0,
        });
    }
});

function formatUrlDomain(url: string): string {
    try {
        const parsed = new URL(url);

        return parsed.hostname.replace('www.', '');
    } catch {
        return url;
    }
}

function togglePlay(): void {
    if (isCurrentPlaying.value) {
        pause();
    } else {
        play({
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
            requestLocationRestrictionEnabled:
                props.station.settings_json
                    ?.request_location_restriction_enabled ?? false,
            latitude:
                props.station.settings_json?.latitude !== undefined &&
                props.station.settings_json?.latitude !== null
                    ? Number(props.station.settings_json.latitude)
                    : null,
            longitude:
                props.station.settings_json?.longitude !== undefined &&
                props.station.settings_json?.longitude !== null
                    ? Number(props.station.settings_json.longitude)
                    : null,
            radiusMeters:
                props.station.settings_json?.radius_meters !== undefined &&
                props.station.settings_json?.radius_meters !== null
                    ? Number(props.station.settings_json.radius_meters)
                    : null,
            isPremium: props.station.is_premium,
            isVerified: props.station.is_verified,
            lyricsSyncOffset:
                props.station.settings_json?.lyrics_sync_offset !== undefined &&
                props.station.settings_json?.lyrics_sync_offset !== null
                    ? Number(props.station.settings_json.lyrics_sync_offset)
                    : 2.0,
        });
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
        requestLocationRestrictionEnabled:
            props.station.settings_json?.request_location_restriction_enabled ??
            false,
        latitude:
            props.station.settings_json?.latitude !== undefined &&
            props.station.settings_json?.latitude !== null
                ? Number(props.station.settings_json.latitude)
                : null,
        longitude:
            props.station.settings_json?.longitude !== undefined &&
            props.station.settings_json?.longitude !== null
                ? Number(props.station.settings_json.longitude)
                : null,
        radiusMeters:
            props.station.settings_json?.radius_meters !== undefined &&
            props.station.settings_json?.radius_meters !== null
                ? Number(props.station.settings_json.radius_meters)
                : null,
        isPremium: props.station.is_premium,
        isVerified: props.station.is_verified,
        lyricsSyncOffset:
            props.station.settings_json?.lyrics_sync_offset !== undefined &&
            props.station.settings_json?.lyrics_sync_offset !== null
                ? Number(props.station.settings_json.lyrics_sync_offset)
                : 2.0,
    };

    if (state.station?.id !== ps.id) {
        play(ps);
    }

    state.activeTab = 'requests';
    state.isExpanded = true;
}

function stationUrl(station: any): string {
    return getPublicStationUrl(station);
}
</script>

<template>
    <Head>
        <title>{{ station.seo_title || station.name }}</title>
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

    <!-- Hero -->
    <section class="-mx-6 -mt-6 mb-2">
        <div
            class="relative w-full"
            style="aspect-ratio: 16/9; max-height: 480px"
        >
            <!-- Banner image -->
            <img
                v-if="station.banner_url || station.cover_url"
                :src="station.banner_url ?? station.cover_url ?? ''"
                :alt="station.name"
                class="size-full object-cover"
            />
            <div
                v-else
                class="size-full bg-gradient-to-br from-muted to-muted/50"
            />

            <!-- Gradient overlay -->
            <div
                class="absolute inset-x-0 top-0 -bottom-4 bg-gradient-to-t from-background from-20% via-background/60 to-transparent"
            />

            <!-- Content anchored to bottom of banner (DESKTOP ONLY) -->
            <div
                class="absolute inset-x-0 bottom-0 mx-auto hidden max-w-5xl px-4 pb-5 sm:block sm:px-6"
            >
                <!-- Logo + name row -->
                <div class="mb-4 flex items-end gap-4">
                    <div
                        class="size-20 shrink-0 overflow-hidden rounded-2xl bg-card shadow-lg sm:size-28"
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
                            <Headphones
                                class="size-10 text-muted-foreground/30"
                            />
                        </div>
                    </div>
                    <div class="min-w-0 flex-1 pb-1">
                        <div class="mb-0.5 flex items-center gap-2.5">
                            <div
                                v-if="station.is_verified"
                                class="inline-flex items-center gap-1 rounded-full border border-blue-500/20 bg-blue-500/10 px-2.5 py-0.5 text-xs font-medium text-blue-400"
                            >
                                <BadgeCheck class="size-3.5" />
                                <span>{{ $t('front.station.verified') }}</span>
                            </div>
                        </div>
                        <h1
                            class="truncate text-xl font-bold text-foreground sm:text-3xl"
                        >
                            {{ station.name }}
                        </h1>
                        <p
                            v-if="station.genre"
                            class="truncate text-sm text-muted-foreground"
                        >
                            {{ station.genre
                            }}<span v-if="station.country" class="ml-1.5"
                                >· {{ station.country }}</span
                            >
                        </p>
                        <div
                            v-if="station.listeners > 0"
                            class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground"
                        >
                            <Headphones class="size-3.5" />
                            {{
                                $t('front.station.listeners', {
                                    count: station.listeners,
                                })
                            }}
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-3">
                    <Button
                        variant="default"
                        size="lg"
                        class="gap-2"
                        :disabled="isCurrentLoading"
                        @click="togglePlay"
                    >
                        <Loader2
                            v-if="isCurrentLoading"
                            class="size-5 animate-spin"
                        />
                        <Pause
                            v-else-if="isCurrentPlaying"
                            class="size-5"
                            fill="currentColor"
                        />
                        <Play
                            v-else
                            class="size-5 translate-x-px"
                            fill="currentColor"
                        />
                        {{
                            isCurrentLoading
                                ? $t('player.reconnecting')
                                : isCurrentPlaying
                                  ? $t('player.pause')
                                  : $t('player.play')
                        }}
                    </Button>
                    <Button
                        v-if="station.supports_requests"
                        variant="outline"
                        size="lg"
                        class="gap-2 border-white/20 bg-white/10 text-white hover:bg-white/20"
                        @click.stop="handleRequestClick"
                    >
                        <Music class="size-4" />
                        {{ $t('front.station.requests') }}
                    </Button>
                    <Button
                        :variant="isFollowed ? 'default' : 'outline'"
                        size="lg"
                        class="gap-2"
                        :class="!isFollowed ? 'border-white/20 bg-white/10 text-white hover:bg-white/20' : ''"
                        @click="toggleFollow"
                    >
                        <Heart
                            class="size-4"
                            :class="{ 'fill-current': isFollowed }"
                        />
                        {{
                            isFollowed
                                ? $t('front.station.following')
                                : $t('front.station.follow')
                        }}
                    </Button>
                    <div
                        v-if="activeListeners > 0"
                        class="inline-flex h-10 items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3.5 text-xs font-semibold text-white shadow-xs backdrop-blur-md"
                    >
                        <Users class="size-3.5 text-white/80" />
                        <span class="font-bold text-white">{{ activeListeners }}</span>
                        <span class="text-white/80">{{ $t('front.station.listeners_unit') }}</span>
                    </div>
                    <Button
                        v-if="editUrl"
                        as-child
                        variant="secondary"
                        size="lg"
                        class="gap-2 border border-white/10 bg-white/10 text-white hover:bg-white/20"
                    >
                        <Link :href="editUrl" class="flex items-center gap-2">
                            <Edit class="size-4" />
                            <span>{{ $t('common.actions.edit') }}</span>
                        </Link>
                    </Button>
                </div>
            </div>
        </div>
    </section>

    <!-- MOBILE ONLY LAYOUT (Facebook overflow style) -->
    <div class="block px-4 sm:hidden">
        <!-- Logo container overlapping the cover above -->
        <div
            class="relative z-10 mx-auto -mt-24 size-24 shrink-0 overflow-hidden rounded-2xl bg-card shadow-lg"
        >
            <img
                v-if="station.logo_url"
                :src="station.logo_url"
                :alt="station.name"
                class="size-full object-cover"
            />
            <div v-else class="flex size-full items-center justify-center">
                <Headphones class="size-10 text-muted-foreground/30" />
            </div>
        </div>

        <!-- Details and badges centered -->
        <div class="mt-3 text-center">
            <div class="mb-1.5 flex items-center justify-center gap-2">
                <div
                    v-if="station.is_verified"
                    class="inline-flex items-center gap-1 rounded-full border border-blue-500/20 bg-blue-500/10 px-2.5 py-0.5 text-xs font-medium text-blue-500 dark:text-blue-400"
                >
                    <BadgeCheck class="size-3.5" />
                    <span>{{ $t('front.station.verified') }}</span>
                </div>
            </div>
            <h1 class="truncate text-xl font-bold text-foreground">
                {{ station.name }}
            </h1>
            <p
                v-if="station.genre"
                class="mt-1 truncate text-sm text-muted-foreground"
            >
                {{ station.genre
                }}<span v-if="station.country" class="ml-1.5"
                    >· {{ station.country }}</span
                >
            </p>
            <div
                v-if="station.listeners > 0"
                class="mt-1.5 flex items-center justify-center gap-1 text-xs text-muted-foreground"
            >
                <Headphones class="size-3.5" />
                <span>{{
                    $t('front.station.listeners', { count: station.listeners })
                }}</span>
            </div>
        </div>

        <!-- Actions centered -->
        <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
            <Button
                variant="default"
                size="lg"
                class="min-w-[120px] flex-1 gap-2"
                :disabled="isCurrentLoading"
                @click="togglePlay"
            >
                <Loader2 v-if="isCurrentLoading" class="size-5 animate-spin" />
                <Pause
                    v-else-if="isCurrentPlaying"
                    class="size-5"
                    fill="currentColor"
                />
                <Play
                    v-else
                    class="size-5 translate-x-px"
                    fill="currentColor"
                />
                {{
                    isCurrentLoading
                        ? $t('player.reconnecting')
                        : isCurrentPlaying
                          ? $t('player.pause')
                          : $t('player.play')
                }}
            </Button>
            <Button
                v-if="station.supports_requests"
                variant="outline"
                size="lg"
                class="min-w-[120px] flex-1 gap-2"
                @click.stop="handleRequestClick"
            >
                <Music class="size-4" />
                {{ $t('front.station.requests') }}
            </Button>
            <Button
                :variant="isFollowed ? 'default' : 'outline'"
                size="lg"
                class="min-w-[120px] flex-1 gap-2"
                @click="toggleFollow"
            >
                <Heart class="size-4" :class="{ 'fill-current': isFollowed }" />
                {{
                    isFollowed
                        ? $t('front.station.following')
                        : $t('front.station.follow')
                }}
            </Button>
            <div
                v-if="activeListeners > 0"
                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-full border border-border/60 bg-muted/60 px-3.5 text-xs font-semibold text-foreground shadow-xs backdrop-blur-md"
            >
                <Users class="size-3.5 text-muted-foreground" />
                <span class="font-bold text-foreground">{{ activeListeners }}</span>
                <span class="text-muted-foreground">{{ $t('front.station.listeners_unit') }}</span>
            </div>
            <Button
                v-if="editUrl"
                as-child
                variant="secondary"
                size="lg"
                class="min-w-[120px] flex-1 gap-2"
            >
                <Link
                    :href="editUrl"
                    class="flex items-center justify-center gap-2"
                >
                    <Edit class="size-4" />
                    <span>{{ $t('common.actions.edit') }}</span>
                </Link>
            </Button>
        </div>
    </div>

    <!-- Content -->
    <div class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6">
        <div class="grid gap-10 lg:grid-cols-3">
            <div class="space-y-10 lg:col-span-2">
                <section v-if="station.description">
                    <h2
                        v-if="!station.is_premium"
                        class="mb-4 text-lg font-semibold"
                    >
                        {{ $t('front.station.about') }}
                    </h2>
                    <Card class="p-6">
                        <p
                            class="text-sm leading-relaxed whitespace-pre-line text-muted-foreground"
                        >
                            {{ station.description }}
                        </p>
                    </Card>
                </section>
                <section v-if="gallery.length">
                    <h2 class="mb-4 text-lg font-semibold">
                        {{ $t('front.station.gallery') }}
                    </h2>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div
                            v-for="img in gallery"
                            :key="img.id"
                            class="overflow-hidden rounded-xl"
                        >
                            <img
                                :src="img.url"
                                :alt="img.alt"
                                class="aspect-square w-full object-cover transition-transform hover:scale-105"
                            />
                        </div>
                    </div>
                </section>
            </div>
            <div class="space-y-8">
                <!-- Social Links -->
                <section v-if="station.is_verified && socialLinks.length">
                    <h2
                        class="mb-3 text-sm font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('front.station.social_links') }}
                    </h2>
                    <div class="space-y-2">
                        <a
                            v-for="link in socialLinks"
                            :key="link.id"
                            :href="link.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex flex-row items-center gap-3 rounded-xl border bg-card p-3 transition-all hover:-translate-y-0.5 hover:bg-muted/50"
                        >
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-lg text-white"
                                :style="{
                                    backgroundColor: link.color || '#6B7280',
                                }"
                            >
                                <template v-if="link.icon === 'facebook'">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="currentColor"
                                        class="size-5"
                                    >
                                        <path
                                            d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"
                                        />
                                    </svg>
                                </template>
                                <template v-else-if="link.icon === 'twitter'">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="currentColor"
                                        class="size-5"
                                    >
                                        <path
                                            d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"
                                        />
                                    </svg>
                                </template>
                                <template v-else-if="link.icon === 'instagram'">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="size-5"
                                    >
                                        <rect
                                            width="20"
                                            height="20"
                                            x="2"
                                            y="2"
                                            rx="5"
                                            ry="5"
                                        />
                                        <path
                                            d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"
                                        />
                                        <line
                                            x1="17.5"
                                            x2="17.51"
                                            y1="6.5"
                                            y2="6.5"
                                        />
                                    </svg>
                                </template>
                                <template v-else-if="link.icon === 'youtube'">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="currentColor"
                                        class="size-5"
                                    >
                                        <path
                                            d="M23.498 6.163a3.003 3.003 0 0 0-2.11-2.11C19.53 3.545 12 3.545 12 3.545s-7.53 0-9.388.508a3.003 3.003 0 0 0-2.11 2.11C0 8.017 0 12 0 12s0 3.983.502 5.837a3.003 3.003 0 0 0 2.11 2.11c1.858.507 9.388.507 9.388.507s7.53 0 9.388-.507a3.003 3.003 0 0 0 2.11-2.11C24 15.983 24 12 24 12s0-3.983-.502-5.837zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"
                                        />
                                    </svg>
                                </template>
                                <template v-else>
                                    <component
                                        :is="getSocialIcon(link.icon)"
                                        class="size-5"
                                    />
                                </template>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ link.label }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ formatUrlDomain(link.url) }}
                                </p>
                            </div>
                        </a>
                    </div>
                </section>

                <!-- Related Stations -->
                <section v-if="!station.is_premium && related.length">
                    <h2
                        class="mb-3 text-sm font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('front.station.related') }}
                    </h2>
                    <div class="space-y-2">
                        <Link
                            v-for="rel in related"
                            :key="rel.id"
                            :href="stationUrl(rel)"
                            class="flex flex-row items-center gap-3 rounded-xl border bg-card p-3 transition-colors hover:bg-muted/50"
                        >
                            <div
                                class="size-10 shrink-0 overflow-hidden rounded-lg bg-muted"
                            >
                                <img
                                    v-if="rel.logo_url"
                                    :src="rel.logo_url"
                                    :alt="rel.name"
                                    class="size-full object-cover"
                                />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ rel.name }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ rel.genre }}
                                </p>
                            </div>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
