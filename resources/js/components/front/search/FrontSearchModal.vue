<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Search,
    X,
    Radio,
    Play,
    Pause,
    Headphones,
    BadgeCheck,
    Gem,
    Loader2,
    CornerDownLeft,
    SlidersHorizontal,
    MapPin,
    Tag,
    ArrowRight,
} from '@lucide/vue';
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useFrontSearch } from '@/composables/front/useFrontSearch';
import type {
    SearchCity,
    SearchGenre,
    SearchStation,
    UnifiedSearchItem,
} from '@/composables/front/useFrontSearch';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';

const {
    isOpen,
    query,
    activeGenre,
    topGenres,
    results,
    isLoading,
    selectedIndex,
    matchingCities,
    matchingGenres,
    activeItem,
    closeSearch,
    onQueryInput,
    setGenre,
    selectNext,
    selectPrev,
    toPlayerStation,
    getStationUrl,
} = useFrontSearch();

const { play, isStationPlaying, isStationLoading } = useXLocalPlayer();

const inputRef = ref<HTMLInputElement | null>(null);
const listRef = ref<HTMLDivElement | null>(null);

function formatStationLocation(station: SearchStation): string {
    const countryLower = station.country?.trim().toLowerCase();
    const isIndonesia = countryLower === 'indonesia' || countryLower === 'id';

    if (station.city) {
        if (isIndonesia || !station.country) {
            return station.city;
        }

        return `${station.city} • ${station.country}`;
    }

    if (isIndonesia) {
        return '';
    }

    return station.country || '';
}

watch(isOpen, (val) => {
    if (val) {
        nextTick(() => {
            inputRef.value?.focus();
            inputRef.value?.select();
        });
    }
});

watch(selectedIndex, (idx) => {
    nextTick(() => {
        if (!listRef.value) {
            return;
        }

        const activeElem = listRef.value.querySelector(
            `[data-unified-index="${idx}"]`,
        ) as HTMLElement | null;

        if (activeElem) {
            activeElem.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    });
});

function handleKeydown(e: KeyboardEvent) {
    if (!isOpen.value) {
        return;
    }

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        selectNext();
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        selectPrev();
    } else if (e.key === 'Enter') {
        e.preventDefault();

        if (activeItem.value) {
            handleItemSelection(activeItem.value);
        }
    } else if (e.key === ' ' && (e.ctrlKey || e.metaKey)) {
        e.preventDefault();

        if (activeItem.value && activeItem.value.type === 'station') {
            playAndNavigate(activeItem.value.data);
        }
    } else if (e.key === 'Escape') {
        e.preventDefault();
        closeSearch();
    }
}

function handleItemSelection(item: UnifiedSearchItem) {
    if (item.type === 'city') {
        selectCity(item.data);
    } else if (item.type === 'genre') {
        selectGenreItem(item.data);
    } else if (item.type === 'station') {
        playAndNavigate(item.data);
    }
}

function selectCity(city: SearchCity) {
    closeSearch();
    router.visit(`/discover?q=${encodeURIComponent(city.name)}`);
}

function selectGenreItem(genre: SearchGenre) {
    setGenre(genre.name);
}

function playAndNavigate(station: SearchStation, e?: MouseEvent) {
    if (e) {
        e.stopPropagation();
    }

    closeSearch();

    if (!isStationPlaying(station.id)) {
        play(toPlayerStation(station));
    }

    const url = getStationUrl(station);
    router.visit(url);
}

function clearQuery() {
    onQueryInput('');
    inputRef.value?.focus();
}

function getUnifiedIndex(
    type: 'city' | 'genre' | 'station',
    localIndex: number,
): number {
    if (type === 'city') {
        return localIndex;
    }

    if (type === 'genre') {
        return matchingCities.value.length + localIndex;
    }

    return (
        matchingCities.value.length + matchingGenres.value.length + localIndex
    );
}

const isMac = ref(false);

onMounted(() => {
    isMac.value =
        typeof navigator !== 'undefined' &&
        /(Mac|iPhone|iPod|iPad)/i.test(
            navigator.userAgent || navigator.platform,
        );
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent
            class="max-w-2xl overflow-hidden p-0 shadow-2xl backdrop-blur-xl sm:rounded-2xl"
        >
            <DialogTitle class="sr-only">
                {{ $t('front.search.modal_title') }}
            </DialogTitle>
            <DialogDescription class="sr-only">
                {{ $t('front.search.modal_description') }}
            </DialogDescription>

            <div
                class="flex flex-col bg-background/95 text-foreground backdrop-blur-xl"
            >
                <!-- Top Input Area -->
                <div
                    class="relative flex items-center border-b border-border/80 px-4 py-3.5"
                >
                    <Search
                        class="size-5 shrink-0 text-muted-foreground transition-colors"
                        :class="{ 'text-primary': query.length > 0 }"
                    />
                    <input
                        ref="inputRef"
                        :value="query"
                        type="text"
                        class="ml-3 flex-1 bg-transparent text-base placeholder:text-muted-foreground/60 focus:outline-none sm:text-lg"
                        :placeholder="$t('front.search.input_placeholder')"
                        autocomplete="off"
                        autocorrect="off"
                        spellcheck="false"
                        @input="
                            onQueryInput(
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />

                    <!-- Loading / Clear Icon -->
                    <div class="flex items-center gap-2">
                        <Loader2
                            v-if="isLoading"
                            class="size-4 animate-spin text-muted-foreground"
                        />
                        <button
                            v-else-if="query.length > 0"
                            type="button"
                            class="rounded-full p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            :aria-label="$t('front.search.clear')"
                            @click="clearQuery"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                </div>

                <!-- Quick Genre Filter Pills -->
                <div
                    class="no-scrollbar flex items-center gap-1.5 overflow-x-auto border-b border-border/50 bg-muted/20 px-4 py-2 text-xs"
                >
                    <SlidersHorizontal
                        class="mr-1 size-3.5 shrink-0 text-muted-foreground/70"
                    />
                    <button
                        v-for="genre in topGenres"
                        :key="genre.id"
                        type="button"
                        class="shrink-0 rounded-full px-2.5 py-1 font-medium transition-all"
                        :class="
                            activeGenre === genre.id
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'bg-muted/60 text-muted-foreground hover:bg-muted hover:text-foreground'
                        "
                        @click="setGenre(genre.id)"
                    >
                        {{
                            genre.id === 'all'
                                ? $t('front.search.all')
                                : genre.label
                        }}
                    </button>
                </div>

                <!-- Results & Groups Scroll Area -->
                <div
                    ref="listRef"
                    class="max-h-[60vh] min-h-[160px] overflow-y-auto p-2 sm:p-3"
                >
                    <!-- Empty State -->
                    <div
                        v-if="
                            !isLoading &&
                            results.length === 0 &&
                            matchingCities.length === 0 &&
                            matchingGenres.length === 0
                        "
                        class="flex flex-col items-center justify-center py-12 text-center"
                    >
                        <div
                            class="flex size-12 items-center justify-center rounded-full bg-muted/60 text-muted-foreground"
                        >
                            <Radio class="size-6" />
                        </div>
                        <h3 class="mt-3 text-sm font-semibold sm:text-base">
                            {{ $t('front.search.empty_title') }}
                        </h3>
                        <p
                            class="mt-1 max-w-sm text-xs text-muted-foreground sm:text-sm"
                        >
                            {{
                                $t('front.search.empty_desc', {
                                    query: query || 'filter',
                                })
                            }}
                        </p>
                    </div>

                    <!-- 1. CITIES & REGIONS GROUP -->
                    <div
                        v-if="matchingCities.length > 0"
                        class="mb-3 space-y-1"
                    >
                        <div
                            class="flex items-center gap-1.5 px-3 py-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            <MapPin class="size-3 text-primary" />
                            <span>{{ $t('front.search.cities_section') }}</span>
                        </div>

                        <div
                            v-for="(city, cIdx) in matchingCities"
                            :key="city.name"
                            :data-unified-index="getUnifiedIndex('city', cIdx)"
                            class="group flex cursor-pointer items-center justify-between rounded-xl px-3 py-2.5 transition-all"
                            :class="
                                selectedIndex === getUnifiedIndex('city', cIdx)
                                    ? 'bg-primary/10 text-foreground ring-1 ring-primary/30'
                                    : 'hover:bg-muted/60'
                            "
                            @click="selectCity(city)"
                            @mouseenter="
                                selectedIndex = getUnifiedIndex('city', cIdx)
                            "
                        >
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary transition-colors group-hover:bg-primary group-hover:text-primary-foreground"
                                >
                                    <MapPin class="size-4" />
                                </div>
                                <div>
                                    <div class="text-sm font-medium">
                                        {{
                                            $t('front.search.explore_city', {
                                                city: city.name,
                                                count: city.count,
                                            })
                                        }}
                                    </div>
                                    <div
                                        v-if="city.alias.length > 0"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ city.alias.join(', ') }}
                                    </div>
                                </div>
                            </div>

                            <div
                                class="flex items-center gap-1.5 text-xs text-muted-foreground"
                            >
                                <span
                                    class="rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium"
                                >
                                    {{ city.count }}
                                </span>
                                <ArrowRight
                                    class="size-4 transition-transform group-hover:translate-x-0.5"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 2. GENRES & CATEGORIES GROUP -->
                    <div
                        v-if="matchingGenres.length > 0"
                        class="mb-3 space-y-1"
                    >
                        <div
                            class="flex items-center gap-1.5 px-3 py-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            <Tag class="size-3 text-primary" />
                            <span>{{ $t('front.search.genres_section') }}</span>
                        </div>

                        <div
                            v-for="(genre, gIdx) in matchingGenres"
                            :key="genre.name"
                            :data-unified-index="getUnifiedIndex('genre', gIdx)"
                            class="group flex cursor-pointer items-center justify-between rounded-xl px-3 py-2 transition-all"
                            :class="
                                selectedIndex === getUnifiedIndex('genre', gIdx)
                                    ? 'bg-primary/10 text-foreground ring-1 ring-primary/30'
                                    : 'hover:bg-muted/60'
                            "
                            @click="selectGenreItem(genre)"
                            @mouseenter="
                                selectedIndex = getUnifiedIndex('genre', gIdx)
                            "
                        >
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground group-hover:text-foreground"
                                >
                                    <Tag class="size-3.5" />
                                </div>
                                <span class="text-sm font-medium">
                                    {{
                                        $t('front.search.explore_genre', {
                                            genre: genre.name,
                                            count: 0,
                                        })
                                    }}
                                </span>
                            </div>
                            <span class="text-xs text-muted-foreground">
                                {{ $t('front.search.quick_filters') }}
                            </span>
                        </div>
                    </div>

                    <!-- 3. STATIONS GROUP -->
                    <div v-if="results.length > 0" class="space-y-1">
                        <div
                            v-if="
                                matchingCities.length > 0 ||
                                matchingGenres.length > 0
                            "
                            class="flex items-center gap-1.5 px-3 py-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            <Radio class="size-3 text-primary" />
                            <span>{{
                                $t('front.search.stations_section')
                            }}</span>
                        </div>

                        <div
                            v-for="(station, sIdx) in results"
                            :key="station.id"
                            :data-unified-index="
                                getUnifiedIndex('station', sIdx)
                            "
                            class="group flex cursor-pointer items-center justify-between rounded-xl p-2.5 transition-colors sm:p-3"
                            :class="
                                selectedIndex ===
                                getUnifiedIndex('station', sIdx)
                                    ? 'bg-primary/10 text-foreground ring-1 ring-primary/30'
                                    : 'hover:bg-muted/60'
                            "
                            @click="playAndNavigate(station)"
                            @mouseenter="
                                selectedIndex = getUnifiedIndex('station', sIdx)
                            "
                        >
                            <!-- Left: Station Logo & Info -->
                            <div class="flex min-w-0 items-center gap-3">
                                <!-- Logo / Avatar Thumbnail -->
                                <div
                                    class="relative size-10 shrink-0 overflow-hidden rounded-lg bg-muted shadow-xs sm:size-12"
                                >
                                    <img
                                        v-if="station.logo_url"
                                        :src="station.logo_url"
                                        :alt="station.name"
                                        class="size-full object-cover"
                                        loading="lazy"
                                    />
                                    <div
                                        v-else
                                        class="flex size-full items-center justify-center overflow-hidden"
                                    >
                                        <StationPlaceholderIcon />
                                    </div>
                                </div>

                                <!-- Station Name & Badges -->
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            class="truncate text-sm font-semibold sm:text-base"
                                        >
                                            {{ station.name }}
                                        </span>
                                        <BadgeCheck
                                            v-if="station.is_verified"
                                            class="size-4 shrink-0 text-sky-500"
                                            :title="
                                                $t('front.station.verified')
                                            "
                                        />
                                        <Gem
                                            v-if="station.is_premium"
                                            class="size-3.5 shrink-0 text-amber-500"
                                            :title="$t('front.station.premium')"
                                        />
                                    </div>

                                    <div
                                        class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                                    >
                                        <!-- City / Country with Highlight if Matched by City -->
                                        <span
                                            v-if="
                                                formatStationLocation(station)
                                            "
                                            class="py-0.2 rounded px-1 font-medium transition-colors"
                                            :class="
                                                station.matchType === 'city'
                                                    ? 'bg-primary/20 font-semibold text-primary'
                                                    : 'text-foreground/80'
                                            "
                                        >
                                            {{ formatStationLocation(station) }}
                                        </span>

                                        <span
                                            v-if="
                                                station.genre &&
                                                formatStationLocation(station)
                                            "
                                            class="opacity-40"
                                            >•</span
                                        >

                                        <!-- Genre with Highlight if Matched by Genre -->
                                        <span
                                            v-if="station.genre"
                                            class="py-0.2 rounded px-1.5 text-[11px] font-medium"
                                            :class="
                                                station.matchType === 'genre'
                                                    ? 'bg-primary/20 font-semibold text-primary'
                                                    : 'bg-muted/80'
                                            "
                                        >
                                            {{ station.genre }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Actions & Listeners -->
                            <div class="ml-2 flex shrink-0 items-center gap-2">
                                <div
                                    v-if="
                                        station.metadata?.listeners !==
                                            undefined &&
                                        station.metadata.listeners > 0
                                    "
                                    class="hidden items-center gap-1 text-[11px] font-medium text-muted-foreground sm:flex"
                                >
                                    <Headphones class="size-3" />
                                    <span>{{
                                        station.metadata.listeners
                                    }}</span>
                                </div>

                                <!-- Direct Play Button -->
                                <button
                                    type="button"
                                    class="flex size-8 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-md transition-transform hover:scale-110 active:scale-95 sm:size-9"
                                    :aria-label="
                                        isStationPlaying(station.id)
                                            ? $t('player.pause')
                                            : $t('player.play')
                                    "
                                    :disabled="isStationLoading(station.id)"
                                    @click="playAndNavigate(station, $event)"
                                >
                                    <Loader2
                                        v-if="isStationLoading(station.id)"
                                        class="size-4 animate-spin"
                                    />
                                    <Pause
                                        v-else-if="isStationPlaying(station.id)"
                                        class="size-4 fill-current"
                                    />
                                    <Play
                                        v-else
                                        class="ml-0.5 size-4 fill-current"
                                    />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer with KBD Shortcuts -->
                <div
                    class="flex items-center justify-between border-t border-border/60 bg-muted/40 px-4 py-2 text-xs text-muted-foreground"
                >
                    <div class="flex flex-wrap items-center gap-3 sm:gap-5">
                        <span class="flex items-center gap-1.5">
                            <span class="inline-flex items-center gap-0.5">
                                <kbd
                                    class="inline-flex h-5 min-w-5 items-center justify-center rounded border border-border/80 bg-background/90 px-1 font-mono text-[10px] font-medium shadow-2xs select-none"
                                    >↑</kbd
                                >
                                <kbd
                                    class="inline-flex h-5 min-w-5 items-center justify-center rounded border border-border/80 bg-background/90 px-1 font-mono text-[10px] font-medium shadow-2xs select-none"
                                    >↓</kbd
                                >
                            </span>
                            <span>{{ $t('front.search.kbd_navigate') }}</span>
                        </span>
                        <span class="flex items-center gap-1.5">
                            <kbd
                                class="inline-flex h-5 min-w-5 items-center justify-center rounded border border-border/80 bg-background/90 px-1 font-mono text-[10px] font-medium shadow-2xs select-none"
                            >
                                <CornerDownLeft class="size-3" />
                            </kbd>
                            <span>{{ $t('front.search.kbd_open') }}</span>
                        </span>
                        <span class="hidden items-center gap-1.5 sm:flex">
                            <kbd
                                class="inline-flex h-5 items-center gap-1 rounded border border-border/80 bg-background/90 px-1.5 font-mono text-[10px] font-medium shadow-2xs select-none"
                            >
                                <span v-if="isMac" class="text-xs leading-none"
                                    >⌘</span
                                >
                                <span
                                    v-else
                                    class="text-[10px] leading-none tracking-tight"
                                    >Ctrl</span
                                >
                                <span class="text-[10px] leading-none"
                                    >Space</span
                                >
                            </kbd>
                            <span>{{ $t('front.search.kbd_play') }}</span>
                        </span>
                    </div>

                    <div class="hidden items-center gap-1.5 sm:flex">
                        <kbd
                            class="inline-flex h-5 items-center justify-center rounded border border-border/80 bg-background/90 px-1.5 font-mono text-[10px] font-medium shadow-2xs select-none"
                            >Esc</kbd
                        >
                        <span>{{ $t('front.search.kbd_close') }}</span>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
