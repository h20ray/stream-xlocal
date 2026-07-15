<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Filter, Headphones, Play, Search, X } from '@lucide/vue';
import { ref } from 'vue';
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
    is_featured: boolean;
    is_premium: boolean;
}

interface FilterOption {
    slug: string;
    name: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    stations: {
        data: Station[];
        meta: {
            current_page: number;
            last_page: number;
            total: number;
            links: PaginationLink[];
        };
    };
    countries: FilterOption[];
    genres: FilterOption[];
    filters: {
        search?: string;
        country?: string;
        genre?: string;
        featured?: boolean;
        premium?: boolean;
    };
}>();

const { play } = usePlayerStore();

const search = ref(props.filters.search ?? '');
const selectedCountry = ref(props.filters.country ?? '');
const selectedGenre = ref(props.filters.genre ?? '');
const isFeatured = ref(props.filters.featured ?? false);
const isPremium = ref(props.filters.premium ?? false);
const showFilters = ref(false);

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

function applyFilters(): void {
    const params: Record<string, string | boolean | undefined> = {};

    if (search.value) {
        params.search = search.value;
    }

    if (selectedCountry.value) {
        params.country = selectedCountry.value;
    }

    if (selectedGenre.value) {
        params.genre = selectedGenre.value;
    }

    if (isFeatured.value) {
        params.featured = true;
    }

    if (isPremium.value) {
        params.premium = true;
    }

    router.get('/discover', params, {
        preserveState: true,
        preserveScroll: true,
    });
}

function clearFilters(): void {
    search.value = '';
    selectedCountry.value = '';
    selectedGenre.value = '';
    isFeatured.value = false;
    isPremium.value = false;
    applyFilters();
}

function onSearchInput(): void {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 400);
}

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
        <Head :title="$t('front.discovery.title')" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- Title + Search -->
            <div class="mb-8">
                <h1 class="mb-6 text-2xl font-bold text-white sm:text-3xl">
                    {{ $t('front.discovery.title') }}
                </h1>
                <div class="flex gap-3">
                    <div class="relative flex-1">
                        <Search class="absolute top-1/2 left-4 size-4 -translate-y-1/2 text-white/40" />
                        <input
                            v-model="search"
                            type="text"
                            class="h-11 w-full rounded-xl border border-white/10 bg-white/5 pr-4 pl-11 text-sm text-white placeholder-white/30 backdrop-blur-sm transition-colors focus:border-purple-500/50 focus:bg-white/10 focus:outline-none focus:ring-1 focus:ring-purple-500/30"
                            :placeholder="$t('front.discovery.search_placeholder')"
                            @input="onSearchInput"
                        />
                    </div>
                    <button
                        class="flex h-11 items-center gap-2 rounded-xl border border-white/10 bg-white/5 px-4 text-sm font-medium text-white/70 transition-colors hover:bg-white/10 hover:text-white lg:hidden"
                        @click="showFilters = !showFilters"
                    >
                        <Filter class="size-4" />
                        {{ $t('front.discovery.filters') }}
                    </button>
                </div>
            </div>

            <div class="flex gap-8">
                <!-- Sidebar Filters -->
                <aside
                    class="w-60 shrink-0 space-y-6"
                    :class="showFilters ? 'block' : 'hidden lg:block'"
                >
                    <div>
                        <label class="mb-2 block text-xs font-semibold tracking-wider text-white/50 uppercase">
                            {{ $t('front.discovery.filter_country') }}
                        </label>
                        <select
                            v-model="selectedCountry"
                            class="h-10 w-full rounded-lg border border-white/10 bg-white/5 px-3 text-sm text-white [&>option]:bg-gray-900 [&>option]:text-white"
                            @change="applyFilters"
                        >
                            <option value="">—</option>
                            <option
                                v-for="country in countries"
                                :key="country.slug"
                                :value="country.slug"
                            >
                                {{ country.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold tracking-wider text-white/50 uppercase">
                            {{ $t('front.discovery.filter_genre') }}
                        </label>
                        <select
                            v-model="selectedGenre"
                            class="h-10 w-full rounded-lg border border-white/10 bg-white/5 px-3 text-sm text-white [&>option]:bg-gray-900 [&>option]:text-white"
                            @change="applyFilters"
                        >
                            <option value="">—</option>
                            <option
                                v-for="genre in genres"
                                :key="genre.slug"
                                :value="genre.slug"
                            >
                                {{ genre.name }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-3">
                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                v-model="isFeatured"
                                type="checkbox"
                                class="size-4 rounded border-white/20 bg-white/5 text-purple-500 focus:ring-purple-500/30"
                                @change="applyFilters"
                            />
                            <span class="text-sm text-white/70">{{ $t('front.discovery.featured') }}</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                v-model="isPremium"
                                type="checkbox"
                                class="size-4 rounded border-white/20 bg-white/5 text-purple-500 focus:ring-purple-500/30"
                                @change="applyFilters"
                            />
                            <span class="text-sm text-white/70">{{ $t('front.discovery.premium') }}</span>
                        </label>
                    </div>

                    <button
                        class="flex items-center gap-2 text-sm text-white/40 transition-colors hover:text-white/70"
                        @click="clearFilters"
                    >
                        <X class="size-3" />
                        {{ $t('front.discovery.clear_filters') }}
                    </button>
                </aside>

                <!-- Station Grid -->
                <div class="flex-1">
                    <div
                        v-if="stations.data.length"
                        class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4"
                    >
                        <div
                            v-for="station in stations.data"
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

                    <!-- Empty State -->
                    <div
                        v-else
                        class="flex flex-col items-center justify-center rounded-xl border border-white/5 bg-white/5 py-20"
                    >
                        <Headphones class="mb-4 size-12 text-white/20" />
                        <p class="text-sm text-white/40">
                            {{ $t('front.discovery.no_results') }}
                        </p>
                    </div>

                    <!-- Pagination -->
                    <div v-if="stations.meta.last_page > 1" class="mt-8 flex justify-center gap-1">
                        <template v-for="link in stations.meta.links" :key="link.label">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg px-3 py-2 text-sm transition-colors"
                                :class="
                                    link.active
                                        ? 'bg-purple-500 text-white'
                                        : 'text-white/50 hover:bg-white/10 hover:text-white'
                                "
                                preserve-state
                            >
                                <span v-html="link.label"></span>
                            </Link>
                            <span
                                v-else
                                class="cursor-default rounded-lg px-3 py-2 text-sm text-white/20"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
