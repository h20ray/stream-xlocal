<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BadgeCheck,
    ExternalLink,
    Globe,
    Headphones,
    Heart,
    Play,
    Pause,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { usePlayerStore  } from '@/composables/usePlayerStore';
import type {PlayerStation} from '@/composables/usePlayerStore';

interface SocialLink {
    platform: string;
    url: string;
}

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
    broadcast_year: number | null;
    social_links: SocialLink[];
    primary_color: string | null;
    secondary_color: string | null;
    metadata: {
        title: string;
        artist: string;
    } | null;
}

const props = defineProps<{
    station: StationProfile;
    gallery: GalleryImage[];
    related: RelatedStation[];
    isFollowing: boolean;
}>();

const { play, pause, state: playerState, isStationPlaying } = usePlayerStore();

const isFollowed = ref(props.isFollowing);

const primaryColor = computed(() => props.station.primary_color ?? '#8b5cf6');
const secondaryColor = computed(() => props.station.secondary_color ?? '#3b82f6');

const isCurrentPlaying = computed(() => isStationPlaying(props.station.id));

function togglePlay(): void {
    if (isCurrentPlaying.value) {
        pause();
    } else {
        const playerStation: PlayerStation = {
            id: props.station.id,
            name: props.station.name,
            slug: props.station.slug,
            country: props.station.country,
            streamUrl: props.station.stream_url,
            logoUrl: props.station.logo_url,
            coverUrl: props.station.cover_url,
        };

        play(playerStation);
    }
}

function playRelated(station: RelatedStation): void {
    const playerStation: PlayerStation = {
        id: station.id,
        name: station.name,
        slug: station.slug,
        country: station.country,
        streamUrl: station.stream_url,
        logoUrl: station.logo_url,
        coverUrl: station.cover_url,
    };

    play(playerStation);
}

function relatedUrl(station: RelatedStation): string {
    const country = station.country_code?.toLowerCase() ?? 'intl';

    return `/radio/${country}/${station.slug}`;
}
</script>

<template>
    <div>
        <Head :title="station.name" />

        <!-- Hero Banner -->
        <section
            class="relative overflow-hidden"
            :style="{
                '--station-primary': primaryColor,
                '--station-secondary': secondaryColor,
            }"
        >
            <div class="absolute inset-0">
                <img
                    v-if="station.banner_url || station.cover_url"
                    :src="station.banner_url ?? station.cover_url ?? undefined"
                    :alt="station.name"
                    class="size-full object-cover"
                />
                <div v-else class="size-full bg-gradient-to-br from-purple-900 to-blue-900" />
                <div class="absolute inset-0 bg-gradient-to-t from-[#0a0a0f] via-[#0a0a0f]/80 to-transparent" />
                <div
                    class="absolute inset-0 opacity-30"
                    :style="{
                        background: `linear-gradient(135deg, ${primaryColor}40, ${secondaryColor}40)`,
                    }"
                />
            </div>

            <div class="relative mx-auto max-w-7xl px-4 pt-16 pb-10 sm:px-6 sm:pt-24 sm:pb-16 lg:px-8">
                <div class="flex flex-col items-start gap-6 sm:flex-row sm:items-end">
                    <!-- Station Logo -->
                    <div class="size-32 shrink-0 overflow-hidden rounded-2xl border-2 border-white/10 bg-white/10 shadow-2xl backdrop-blur-sm sm:size-48">
                        <img
                            v-if="station.logo_url"
                            :src="station.logo_url"
                            :alt="station.name"
                            class="size-full object-cover"
                        />
                        <div v-else class="flex size-full items-center justify-center">
                            <Headphones class="size-16 text-white/30" />
                        </div>
                    </div>

                    <!-- Station Info -->
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <BadgeCheck
                                v-if="station.is_verified"
                                class="size-5 text-blue-400"
                            />
                            <span v-if="station.is_verified" class="text-xs font-medium text-blue-400">
                                {{ $t('front.station.verified') }}
                            </span>
                        </div>
                        <h1 class="mt-1 text-3xl font-bold text-white sm:text-5xl">
                            {{ station.name }}
                        </h1>
                        <p v-if="station.genre" class="mt-2 text-sm text-white/50">
                            {{ station.genre }}
                            <span v-if="station.country" class="ml-2">· {{ station.country }}</span>
                        </p>
                        <div v-if="station.listeners > 0" class="mt-2 flex items-center gap-1">
                            <Headphones class="size-4 text-purple-400" />
                            <span class="text-sm text-white/50">
                                {{ $t('front.station.listeners', station.listeners) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-6 flex items-center gap-3">
                    <button
                        class="flex h-12 items-center gap-2 rounded-full px-8 text-sm font-semibold text-white shadow-lg transition-all duration-200 hover:scale-105 hover:shadow-xl"
                        :style="{
                            background: `linear-gradient(135deg, ${primaryColor}, ${secondaryColor})`,
                            boxShadow: `0 8px 30px ${primaryColor}40`,
                        }"
                        @click="togglePlay"
                    >
                        <Pause v-if="isCurrentPlaying" class="size-5" />
                        <Play v-else class="size-5 translate-x-px" />
                        {{ isCurrentPlaying ? $t('player.pause') : $t('player.play') }}
                    </button>
                    <button
                        class="flex h-12 items-center gap-2 rounded-full border px-6 text-sm font-medium transition-all duration-200 hover:scale-105"
                        :class="
                            isFollowed
                                ? 'border-purple-500/50 bg-purple-500/10 text-purple-400'
                                : 'border-white/10 text-white/70 hover:border-white/20 hover:text-white'
                        "
                        @click="isFollowed = !isFollowed"
                    >
                        <Heart
                            class="size-4"
                            :class="{ 'fill-current': isFollowed }"
                        />
                        {{ isFollowed ? $t('front.station.following') : $t('front.station.follow') }}
                    </button>
                </div>
            </div>
        </section>

        <!-- Content -->
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-3">
                <!-- Main Column -->
                <div class="space-y-10 lg:col-span-2">
                    <!-- Now Playing -->
                    <section v-if="isCurrentPlaying && playerState.metadata">
                        <h2 class="mb-4 text-lg font-bold text-white">
                            {{ $t('front.station.now_playing') }}
                        </h2>
                        <div class="flex items-center gap-4 rounded-xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                            <div class="size-14 shrink-0 overflow-hidden rounded-lg bg-white/10">
                                <img
                                    v-if="playerState.metadata.artworkUrl"
                                    :src="playerState.metadata.artworkUrl"
                                    alt=""
                                    class="size-full object-cover"
                                />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-medium text-white">
                                    {{ playerState.metadata.title }}
                                </p>
                                <p v-if="playerState.metadata.artist" class="truncate text-sm text-white/50">
                                    {{ playerState.metadata.artist }}
                                </p>
                            </div>
                            <!-- Animated playing indicator -->
                            <div class="ml-auto flex items-end gap-0.5">
                                <span class="inline-block w-1 animate-pulse rounded-full bg-purple-500" style="height: 12px; animation-delay: 0ms" />
                                <span class="inline-block w-1 animate-pulse rounded-full bg-purple-500" style="height: 18px; animation-delay: 200ms" />
                                <span class="inline-block w-1 animate-pulse rounded-full bg-purple-500" style="height: 8px; animation-delay: 400ms" />
                                <span class="inline-block w-1 animate-pulse rounded-full bg-purple-500" style="height: 14px; animation-delay: 100ms" />
                            </div>
                        </div>
                    </section>

                    <!-- About -->
                    <section v-if="station.description">
                        <h2 class="mb-4 text-lg font-bold text-white">
                            {{ $t('front.station.about') }}
                        </h2>
                        <div class="rounded-xl border border-white/5 bg-white/5 p-6 backdrop-blur-sm">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-white/60">
                                {{ station.description }}
                            </p>
                            <p v-if="station.broadcast_year" class="mt-4 text-xs text-white/30">
                                {{ $t('front.station.broadcast_since', { year: station.broadcast_year }) }}
                            </p>
                        </div>
                    </section>

                    <!-- Gallery -->
                    <section v-if="gallery.length">
                        <h2 class="mb-4 text-lg font-bold text-white">
                            {{ $t('front.station.gallery') }}
                        </h2>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <div
                                v-for="image in gallery"
                                :key="image.id"
                                class="overflow-hidden rounded-xl"
                            >
                                <img
                                    :src="image.url"
                                    :alt="image.alt"
                                    class="aspect-square w-full object-cover transition-transform duration-300 hover:scale-105"
                                />
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Sidebar -->
                <div class="space-y-8">
                    <!-- Social Links -->
                    <section v-if="station.social_links.length">
                        <h2 class="mb-3 text-sm font-bold text-white/70 uppercase">
                            {{ $t('front.station.social_links') }}
                        </h2>
                        <div class="space-y-2">
                            <a
                                v-for="social in station.social_links"
                                :key="social.platform"
                                :href="social.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex items-center gap-3 rounded-lg border border-white/5 bg-white/5 px-4 py-3 text-sm text-white/60 transition-colors hover:bg-white/10 hover:text-white"
                            >
                                <Globe class="size-4 shrink-0" />
                                <span class="capitalize">{{ social.platform }}</span>
                                <ExternalLink class="ml-auto size-3 text-white/30" />
                            </a>
                        </div>
                    </section>

                    <!-- Related Stations -->
                    <section v-if="related.length">
                        <h2 class="mb-3 text-sm font-bold text-white/70 uppercase">
                            {{ $t('front.station.related') }}
                        </h2>
                        <div class="space-y-2">
                            <div
                                v-for="rel in related"
                                :key="rel.id"
                                class="group flex items-center gap-3 rounded-lg border border-white/5 bg-white/5 p-3 transition-colors hover:bg-white/10"
                            >
                                <Link :href="relatedUrl(rel)" class="flex min-w-0 flex-1 items-center gap-3">
                                    <div class="size-10 shrink-0 overflow-hidden rounded-lg bg-white/10">
                                        <img
                                            v-if="rel.logo_url"
                                            :src="rel.logo_url"
                                            :alt="rel.name"
                                            class="size-full object-cover"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-white">
                                            {{ rel.name }}
                                        </p>
                                        <p class="truncate text-xs text-white/40">{{ rel.genre }}</p>
                                    </div>
                                </Link>
                                <button
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/0 text-white/40 opacity-0 transition-all group-hover:bg-white/10 group-hover:text-white group-hover:opacity-100"
                                    :title="$t('player.play')"
                                    @click="playRelated(rel)"
                                >
                                    <Play class="size-3 translate-x-px" />
                                </button>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>
