<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { Loader2, MapPin, Radio, Search, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import BannerSlider from '@/components/BannerSlider.vue';
import XLocalStationCard from '@/components/front/XLocalStationCard.vue';
import type { StationItem } from '@/components/front/XLocalStationCard.vue';
import StationGridSkeleton from '@/components/skeleton/StationGridSkeleton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { FloatingPillPagination } from '@/components/ui/pagination';
import type { PaginationMeta } from '@/components/ui/pagination';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export interface CityStat {
    name: string;
    count: number;
}

export interface GenreStat {
    name: string;
    count: number;
}

export interface DetectedLocation {
    city?: string | null;
    region?: string | null;
    country?: string | null;
}

interface DiscoverProps {
    stations: {
        data: StationItem[];
        meta?: PaginationMeta;
    };
    cities?: CityStat[];
    genres?: GenreStat[];
    filters: {
        city?: string;
        genre?: string;
        country?: string;
        language?: string;
        q?: string;
    };
    detectedLocation?: DetectedLocation | null;
    isLoading?: boolean;
}

const props = withDefaults(defineProps<DiscoverProps>(), {
    cities: () => [],
    genres: () => [],
    detectedLocation: null,
    isLoading: false,
});

const searchQuery = ref(props.filters.q || '');
const isSearching = ref(false);
const isNavigating = ref(false);
const isSearchFocused = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

// Sync the input back from server-rendered state when the URL query changed
// externally (e.g. browser back/forward). While the user is actively typing,
// `searchQuery` is the single source of truth — a late response must not
// clobber the in-progress query.
watch(
    () => props.filters.q,
    (val) => {
        if (isSearchFocused.value) {
            return;
        }

        searchQuery.value = val || '';
    },
);

function updateFilters(newFilters: Record<string, string | undefined>) {
    const merged = {
        ...props.filters,
        ...newFilters,
    };

    const cleaned: Record<string, string> = {};

    for (const [k, v] of Object.entries(merged)) {
        if (v !== undefined && v !== null && v !== '') {
            cleaned[k] = v;
        }
    }

    isNavigating.value = true;
    router.get('/discover', cleaned, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            isNavigating.value = false;
        },
        onCancel: () => {
            isNavigating.value = false;
        },
    });
}

function onSearchInput(val: string) {
    searchQuery.value = val;

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    isSearching.value = true;
    debounceTimer = setTimeout(() => {
        updateFilters({ q: searchQuery.value.trim() || undefined });
    }, 250);
}

function handleSearch() {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    updateFilters({ q: searchQuery.value.trim() || undefined });
}

function handleSelectCity(city: string) {
    updateFilters({ city: city || undefined });
}

function handleSelectGenre(genre: string) {
    updateFilters({ genre: genre || undefined });
}

function handleClearCity() {
    updateFilters({ city: undefined });
}

function handleClearGenre() {
    updateFilters({ genre: undefined });
}

function handleClearQuery() {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    searchQuery.value = '';
    updateFilters({ q: undefined });
}

function handleClearAll() {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    searchQuery.value = '';
    router.get(
        '/discover',
        {},
        {
            preserveState: true,
            preserveScroll: true,
        },
    );
}

onBeforeUnmount(() => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
        debounceTimer = null;
    }

    isSearching.value = false;
});

const page = usePage();
const { t } = useI18n();

const siteSettings = computed(
    () => (page.props.siteSettings as Record<string, any>) || {},
);

const siteTitle = computed(() => siteSettings.value.site_title || 'xLocal');

const pageTitle = computed(() => {
    if (props.filters.q) {
        return `Cari: "${props.filters.q}" - ${siteTitle.value}`;
    }

    if (props.filters.city && !props.filters.genre) {
        const cityTitle =
            props.filters.city.charAt(0).toUpperCase() +
            props.filters.city.slice(1);

        return `Stasiun Radio di ${cityTitle} - Live Streaming | ${siteTitle.value}`;
    }

    if (props.filters.genre && !props.filters.city) {
        const genreTitle =
            props.filters.genre.charAt(0).toUpperCase() +
            props.filters.genre.slice(1);

        return `Radio ${genreTitle} Indonesia - Streaming Online | ${siteTitle.value}`;
    }

    if (props.filters.city && props.filters.genre) {
        const cityTitle =
            props.filters.city.charAt(0).toUpperCase() +
            props.filters.city.slice(1);
        const genreTitle =
            props.filters.genre.charAt(0).toUpperCase() +
            props.filters.genre.slice(1);

        return `Radio ${genreTitle} di ${cityTitle} - Live Streaming | ${siteTitle.value}`;
    }

    if (page.url.startsWith('/stations')) {
        return `Direktori Stasiun Radio Indonesia - Streaming Live | ${siteTitle.value}`;
    }

    return t('front.discovery.title');
});

const origin = computed(() => {
    if (typeof window !== 'undefined' && window.location.origin) {
        return window.location.origin;
    }

    return (siteSettings.value.app_url as string) || 'https://xlocal.id';
});

const canonicalUrl = computed(() => {
    if (props.filters.city && !props.filters.genre && !props.filters.q) {
        return `${origin.value}/city/${encodeURIComponent(props.filters.city.toLowerCase())}`;
    }

    if (props.filters.genre && !props.filters.city && !props.filters.q) {
        return `${origin.value}/genre/${encodeURIComponent(props.filters.genre.toLowerCase())}`;
    }

    if (page.url.startsWith('/stations') && !props.filters.q) {
        return `${origin.value}/stations`;
    }

    return `${origin.value}/discover`;
});
</script>

<template>
    <Head>
        <title>{{ pageTitle }}</title>
        <link rel="canonical" :href="canonicalUrl" />
        <meta v-if="filters.q" name="robots" content="noindex, follow" />
    </Head>

    <div class="space-y-6">
        <!-- Banner Promotion Slider -->
        <BannerSlider page="discover" />

        <!-- Header Section -->
        <div
            id="discover-header"
            data-pagination-top
            class="flex scroll-mt-6 flex-col gap-1"
        >
            <h1 class="text-2xl font-bold tracking-tight">
                {{ $t('front.discovery.title') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('front.discovery.subtitle') }}
            </p>
        </div>

        <!-- Fully Responsive Filter Toolbar (No Horizontal Scroll) -->
        <div class="flex flex-col gap-3">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
                <!-- Search Input (Span 6 on desktop) -->
                <div class="relative lg:col-span-6">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        :model-value="searchQuery"
                        type="search"
                        class="h-9 pr-8 pl-9 text-sm"
                        :placeholder="$t('front.discovery.search_placeholder')"
                        @focus="isSearchFocused = true"
                        @blur="isSearchFocused = false"
                        @input="
                            onSearchInput(
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                        @keydown.enter="handleSearch"
                    />
                    <div
                        class="absolute top-1/2 right-2.5 flex -translate-y-1/2 items-center"
                    >
                        <Loader2
                            v-if="isSearching"
                            class="size-3.5 animate-spin text-muted-foreground"
                        />
                        <button
                            v-else-if="searchQuery"
                            type="button"
                            class="text-muted-foreground transition-colors hover:text-foreground"
                            @click="handleClearQuery"
                        >
                            <X class="size-3.5" />
                        </button>
                    </div>
                </div>

                <!-- City Dropdown (Span 3 on desktop) -->
                <div class="lg:col-span-3">
                    <Select
                        :model-value="filters.city || 'all'"
                        @update:model-value="
                            (val) =>
                                handleSelectCity(
                                    val === 'all' ? '' : (val as string),
                                )
                        "
                    >
                        <SelectTrigger class="h-9 w-full text-sm">
                            <SelectValue
                                :placeholder="$t('front.discovery.filter_city')"
                            >
                                {{
                                    filters.city ||
                                    $t('front.discovery.filter_city')
                                }}
                            </SelectValue>
                        </SelectTrigger>
                        <SelectContent class="max-h-72">
                            <SelectItem value="all">
                                {{ $t('front.discovery.all_cities') }}
                            </SelectItem>
                            <SelectItem
                                v-for="c in cities"
                                :key="c.name"
                                :value="c.name"
                                :text-value="c.name"
                            >
                                <div
                                    class="flex w-full items-center justify-between gap-3"
                                >
                                    <span class="truncate">{{ c.name }}</span>
                                    <span
                                        class="ml-auto inline-flex shrink-0 items-center justify-center rounded-full bg-muted/80 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-muted-foreground"
                                    >
                                        {{ c.count }}
                                    </span>
                                </div>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <!-- Genre Dropdown (Span 3 on desktop) -->
                <div class="lg:col-span-3">
                    <Select
                        :model-value="filters.genre || 'all'"
                        @update:model-value="
                            (val) =>
                                handleSelectGenre(
                                    val === 'all' ? '' : (val as string),
                                )
                        "
                    >
                        <SelectTrigger class="h-9 w-full text-sm">
                            <SelectValue
                                :placeholder="
                                    $t('front.discovery.filter_genre')
                                "
                            >
                                {{
                                    filters.genre ||
                                    $t('front.discovery.filter_genre')
                                }}
                            </SelectValue>
                        </SelectTrigger>
                        <SelectContent class="max-h-72">
                            <SelectItem value="all">
                                {{ $t('front.discovery.all_genres') }}
                            </SelectItem>
                            <SelectItem
                                v-for="g in genres"
                                :key="g.name"
                                :value="g.name"
                                :text-value="g.name"
                            >
                                <div
                                    class="flex w-full items-center justify-between gap-3"
                                >
                                    <span class="truncate">{{ g.name }}</span>
                                    <span
                                        class="ml-auto inline-flex shrink-0 items-center justify-center rounded-full bg-muted/80 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-muted-foreground"
                                    >
                                        {{ g.count }}
                                    </span>
                                </div>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <!-- Location Quick Filter / Near Me pill -->
            <div
                v-if="
                    detectedLocation?.city &&
                    filters.city !== detectedLocation.city
                "
                class="flex items-center gap-2"
            >
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full border border-primary/30 bg-primary/10 px-3 py-1 text-xs font-medium text-primary transition-colors hover:bg-primary/20"
                    @click="handleSelectCity(detectedLocation.city)"
                >
                    <MapPin class="size-3.5" />
                    <span>{{
                        $t('front.discovery.near_me', {
                            city: detectedLocation.city,
                        })
                    }}</span>
                </button>
            </div>

            <!-- Active Filter Badges (Clean Wrap) -->
            <div
                v-if="filters.city || filters.genre || filters.q"
                class="flex flex-wrap items-center gap-2 pt-0.5"
            >
                <span class="text-xs text-muted-foreground"
                    >{{ $t('front.discovery.filters') }}:</span
                >

                <Badge
                    v-if="filters.city"
                    variant="secondary"
                    class="flex items-center gap-1 pr-1 pl-2 text-xs font-normal"
                >
                    <span>{{ filters.city }}</span>
                    <button
                        type="button"
                        class="rounded-full p-0.5 hover:bg-muted-foreground/20"
                        @click="handleClearCity"
                    >
                        <X class="size-3" />
                    </button>
                </Badge>

                <Badge
                    v-if="filters.genre"
                    variant="secondary"
                    class="flex items-center gap-1 pr-1 pl-2 text-xs font-normal"
                >
                    <span>{{ filters.genre }}</span>
                    <button
                        type="button"
                        class="rounded-full p-0.5 hover:bg-muted-foreground/20"
                        @click="handleClearGenre"
                    >
                        <X class="size-3" />
                    </button>
                </Badge>

                <Badge
                    v-if="filters.q"
                    variant="secondary"
                    class="flex items-center gap-1 pr-1 pl-2 text-xs font-normal"
                >
                    <span>"{{ filters.q }}"</span>
                    <button
                        type="button"
                        class="rounded-full p-0.5 hover:bg-muted-foreground/20"
                        @click="handleClearQuery"
                    >
                        <X class="size-3" />
                    </button>
                </Badge>

                <Button
                    variant="ghost"
                    size="sm"
                    class="h-6 px-2 text-xs text-muted-foreground hover:text-foreground"
                    @click="handleClearAll"
                >
                    {{ $t('front.discovery.clear_filters') }}
                </Button>
            </div>
        </div>

        <!-- Station Grid -->
        <section>
            <!-- Loading Skeleton (server round-trip in progress) -->
            <StationGridSkeleton v-if="isLoading || isNavigating" />

            <!-- Empty State -->
            <div
                v-else-if="stations.data.length === 0"
                class="flex flex-col items-center justify-center py-16 text-center"
            >
                <div
                    class="flex size-14 items-center justify-center rounded-full bg-muted text-muted-foreground"
                >
                    <Radio class="size-7" />
                </div>
                <h3 class="mt-4 text-base font-semibold">
                    {{ $t('front.discovery.no_results') }}
                </h3>
                <p
                    class="mt-1 max-w-sm text-xs text-muted-foreground sm:text-sm"
                >
                    {{
                        $t('front.search.empty_desc', {
                            query:
                                filters.q ||
                                filters.city ||
                                filters.genre ||
                                'filter',
                        })
                    }}
                </p>
                <Button
                    variant="outline"
                    size="sm"
                    class="mt-4"
                    @click="handleClearAll"
                >
                    {{ $t('front.discovery.clear_filters') }}
                </Button>
            </div>

            <!-- Smart Balanced Station Grid -->
            <div
                v-else
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 2xl:grid-cols-8"
            >
                <XLocalStationCard
                    v-for="station in stations.data"
                    :key="station.id"
                    :station="station"
                />
            </div>
        </section>

        <!-- Clean Floating Pill Pagination -->
        <FloatingPillPagination
            v-if="stations.meta"
            :meta="stations.meta"
            class="pt-6"
        />
    </div>
</template>
