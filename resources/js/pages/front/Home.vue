<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Headphones, Play } from '@lucide/vue';
import { usePlayerStore  } from '@/composables/usePlayerStore';
import type {PlayerStation} from '@/composables/usePlayerStore';

interface Station {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    country_code: string | null;
    genre: string | null;
    stream_url: string;
    logo_url: string | null;
    cover_url: string | null;
    listeners: number;
}

interface Partner {
    id: number;
    name: string;
    logo_url: string | null;
    slug: string;
    country: string | null;
}

interface BrowseItem {
    slug: string;
    name: string;
    count: number;
}

defineProps<{
    featured: Station[];
    trending: Station[];
    recentlyAdded: Station[];
    premiumPartners: Partner[];
    countries: BrowseItem[];
    genres: BrowseItem[];
}>();

const { play, isStationPlaying } = usePlayerStore();

function playStation(station: Station): void {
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

function stationUrl(station: Station): string {
    const country = station.country_code?.toLowerCase() ?? 'intl';

    return `/radio/${country}/${station.slug}`;
}
</script>

<template>
    <div>
        <Head :title="$t('front.nav.home')" />

        <!-- Hero Section -->
        <section class="relative overflow-hidden py-20 sm:py-32">
            <!-- Gradient background -->
            <div class="absolute inset-0 bg-gradient-to-br from-purple-900/40 via-[#0a0a0f] to-blue-900/40" />
            <div class="absolute top-0 left-1/2 size-[800px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-purple-600/10 blur-3xl" />

            <div class="relative mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                <h1 class="bg-gradient-to-r from-white via-purple-200 to-blue-200 bg-clip-text text-4xl font-bold tracking-tight text-transparent sm:text-6xl lg:text-7xl">
                    {{ $t('front.hero.title') }}
                </h1>
                <p class="mx-auto mt-6 max-w-2xl text-lg text-white/60 sm:text-xl">
                    {{ $t('front.hero.subtitle') }}
                </p>

                <!-- Featured Station Slider -->
                <div v-if="featured.length" class="mt-12">
                    <div class="flex snap-x snap-mandatory gap-6 overflow-x-auto pb-4 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        <div
                            v-for="station in featured"
                            :key="station.id"
                            class="group relative w-72 shrink-0 snap-center overflow-hidden rounded-2xl border border-white/10 bg-white/5 backdrop-blur-sm transition-all duration-300 hover:scale-[1.02] hover:border-purple-500/30 hover:shadow-xl hover:shadow-purple-500/10 sm:w-80"
                        >
                            <Link :href="stationUrl(station)" class="block">
                                <div class="relative aspect-[16/10] overflow-hidden">
                                    <img
                                        v-if="station.cover_url"
                                        :src="station.cover_url"
                                        :alt="station.name"
                                        class="size-full object-cover transition-transform duration-500 group-hover:scale-110"
                                    />
                                    <div v-else class="flex size-full items-center justify-center bg-gradient-to-br from-purple-600/20 to-blue-600/20">
                                        <Headphones class="size-12 text-white/20" />
                                    </div>
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent" />
                                </div>
                            </Link>
                            <div class="relative p-4">
                                <div class="flex items-center justify-between">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-sm font-semibold text-white">
                                            {{ station.name }}
                                        </h3>
                                        <p class="mt-0.5 truncate text-xs text-white/40">
                                            {{ station.genre }}
                                        </p>
                                    </div>
                                    <button
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full transition-all duration-200"
                                        :class="
                                            isStationPlaying(station.id)
                                                ? 'bg-purple-500 text-white shadow-lg shadow-purple-500/30'
                                                : 'bg-white/10 text-white hover:bg-purple-500 hover:shadow-lg hover:shadow-purple-500/30'
                                        "
                                        :title="$t('player.play')"
                                        @click.prevent="playStation(station)"
                                    >
                                        <Play class="size-4 translate-x-px" />
                                    </button>
                                </div>
                                <div v-if="station.listeners > 0" class="mt-2 flex items-center gap-1">
                                    <Headphones class="size-3 text-purple-400" />
                                    <span class="text-xs text-white/40">
                                        {{ $t('front.station.listeners', station.listeners) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Trending Stations -->
        <section v-if="trending.length" class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="mb-6 text-xl font-bold text-white sm:text-2xl">
                    {{ $t('front.trending.title') }}
                </h2>
                <div class="flex snap-x snap-mandatory gap-4 overflow-x-auto pb-4 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <div
                        v-for="station in trending"
                        :key="station.id"
                        class="group w-48 shrink-0 snap-start overflow-hidden rounded-xl border border-white/5 bg-white/5 backdrop-blur-sm transition-all duration-300 hover:border-purple-500/20 hover:bg-white/10 sm:w-52"
                    >
                        <Link :href="stationUrl(station)" class="block">
                            <div class="relative aspect-square overflow-hidden">
                                <img
                                    v-if="station.logo_url"
                                    :src="station.logo_url"
                                    :alt="station.name"
                                    class="size-full object-cover transition-transform duration-500 group-hover:scale-110"
                                />
                                <div v-else class="flex size-full items-center justify-center bg-gradient-to-br from-purple-600/20 to-blue-600/20">
                                    <Headphones class="size-8 text-white/20" />
                                </div>
                                <!-- Play overlay -->
                                <div class="absolute inset-0 flex items-center justify-center bg-black/0 opacity-0 transition-all duration-300 group-hover:bg-black/40 group-hover:opacity-100">
                                    <button
                                        class="flex size-12 items-center justify-center rounded-full bg-purple-500 text-white shadow-lg shadow-purple-500/40 transition-transform hover:scale-110"
                                        :title="$t('player.play')"
                                        @click.prevent="playStation(station)"
                                    >
                                        <Play class="size-5 translate-x-px" />
                                    </button>
                                </div>
                            </div>
                        </Link>
                        <div class="p-3">
                            <h3 class="truncate text-sm font-medium text-white">
                                {{ station.name }}
                            </h3>
                            <p class="mt-0.5 truncate text-xs text-white/40">
                                {{ station.genre }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Recently Added -->
        <section v-if="recentlyAdded.length" class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="mb-6 text-xl font-bold text-white sm:text-2xl">
                    {{ $t('front.recently_added.title') }}
                </h2>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6">
                    <div
                        v-for="station in recentlyAdded"
                        :key="station.id"
                        class="group overflow-hidden rounded-xl border border-white/5 bg-white/5 backdrop-blur-sm transition-all duration-300 hover:border-purple-500/20 hover:bg-white/10"
                    >
                        <Link :href="stationUrl(station)" class="block">
                            <div class="relative aspect-square overflow-hidden">
                                <img
                                    v-if="station.logo_url"
                                    :src="station.logo_url"
                                    :alt="station.name"
                                    class="size-full object-cover transition-transform duration-500 group-hover:scale-110"
                                />
                                <div v-else class="flex size-full items-center justify-center bg-gradient-to-br from-purple-600/20 to-blue-600/20">
                                    <Headphones class="size-8 text-white/20" />
                                </div>
                                <div class="absolute inset-0 flex items-center justify-center bg-black/0 opacity-0 transition-all duration-300 group-hover:bg-black/40 group-hover:opacity-100">
                                    <button
                                        class="flex size-10 items-center justify-center rounded-full bg-purple-500 text-white shadow-lg shadow-purple-500/40 transition-transform hover:scale-110"
                                        :title="$t('player.play')"
                                        @click.prevent="playStation(station)"
                                    >
                                        <Play class="size-4 translate-x-px" />
                                    </button>
                                </div>
                            </div>
                        </Link>
                        <div class="p-3">
                            <h3 class="truncate text-sm font-medium text-white">
                                {{ station.name }}
                            </h3>
                            <div class="mt-1 flex items-center gap-2">
                                <span class="truncate text-xs text-white/40">{{ station.genre }}</span>
                                <span v-if="station.listeners > 0" class="flex shrink-0 items-center gap-1 text-xs text-white/30">
                                    <Headphones class="size-3" />
                                    {{ station.listeners }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Premium Partners -->
        <section v-if="premiumPartners.length" class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="mb-6 text-xl font-bold text-white sm:text-2xl">
                    {{ $t('front.partners.title') }}
                </h2>
                <div class="flex snap-x snap-mandatory gap-6 overflow-x-auto pb-4 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <Link
                        v-for="partner in premiumPartners"
                        :key="partner.id"
                        :href="`/radio/${partner.country?.toLowerCase() ?? 'intl'}/${partner.slug}`"
                        class="flex w-40 shrink-0 snap-start flex-col items-center gap-3 rounded-xl border border-white/5 bg-white/5 p-6 transition-all duration-300 hover:border-purple-500/20 hover:bg-white/10"
                    >
                        <div class="size-16 overflow-hidden rounded-full bg-white/10">
                            <img
                                v-if="partner.logo_url"
                                :src="partner.logo_url"
                                :alt="partner.name"
                                class="size-full object-cover"
                            />
                        </div>
                        <span class="truncate text-sm font-medium text-white">{{ partner.name }}</span>
                    </Link>
                </div>
            </div>
        </section>

        <!-- Browse by Country / Genre -->
        <section class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Countries -->
                <div v-if="countries.length" class="mb-10">
                    <h2 class="mb-4 text-xl font-bold text-white sm:text-2xl">
                        {{ $t('front.browse.countries') }}
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-for="country in countries"
                            :key="country.slug"
                            :href="`/discover?country=${country.slug}`"
                            class="rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm font-medium text-white/70 transition-all duration-200 hover:border-purple-500/30 hover:bg-purple-500/10 hover:text-white"
                        >
                            {{ country.name }}
                            <span class="ml-1 text-xs text-white/30">({{ country.count }})</span>
                        </Link>
                    </div>
                </div>

                <!-- Genres -->
                <div v-if="genres.length">
                    <h2 class="mb-4 text-xl font-bold text-white sm:text-2xl">
                        {{ $t('front.browse.genres') }}
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-for="genre in genres"
                            :key="genre.slug"
                            :href="`/discover?genre=${genre.slug}`"
                            class="rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm font-medium text-white/70 transition-all duration-200 hover:border-blue-500/30 hover:bg-blue-500/10 hover:text-white"
                        >
                            {{ genre.name }}
                            <span class="ml-1 text-xs text-white/30">({{ genre.count }})</span>
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
