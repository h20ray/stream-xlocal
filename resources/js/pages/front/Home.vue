<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BadgeCheck, Gem, Loader2, Pause, Play } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import BannerSlider from '@/components/BannerSlider.vue';
import StationGridSkeleton from '@/components/skeleton/StationGridSkeleton.vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { stationToPlayerStation } from '@/composables/player/stationToPlayerStation';
import type { StationLike } from '@/composables/player/stationToPlayerStation';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { getPublicStationUrl } from '@/lib/stationUrl';

type Station = StationLike & {
    banner_url: string | null;
    description: string | null;
    followers_count: number;
};

const props = withDefaults(
    defineProps<{
        featured: Station[];
        latest: Station[];
        isLoading?: boolean;
    }>(),
    {
        isLoading: false,
    },
);

const { play, pause, isStationPlaying, isStationLoading } = useXLocalPlayer();

const columnCount = ref(8);

function updateColumns(): void {
    if (typeof window === 'undefined') {
        return;
    }

    const width = window.innerWidth;

    if (width >= 1536) {
        columnCount.value = 8;
    } else if (width >= 1024) {
        columnCount.value = 6;
    } else if (width >= 768) {
        columnCount.value = 4;
    } else if (width >= 640) {
        columnCount.value = 3;
    } else {
        columnCount.value = 2;
    }
}

onMounted(() => {
    updateColumns();
    window.addEventListener('resize', updateColumns, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('resize', updateColumns);
});

function handlePlayClick(event: MouseEvent, station: Station): void {
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();

    if (isStationPlaying(station.id)) {
        pause();
    } else {
        play(stationToPlayerStation(station));
    }
}

function stationUrl(station: Station): string {
    return getPublicStationUrl(station);
}

function stationLocation(station: Station): string {
    const countryLower = station.country?.trim().toLowerCase();
    const isIndonesia = countryLower === 'indonesia' || countryLower === 'id';

    if (station.city) {
        if (isIndonesia || !station.country) {
            return station.city;
        }

        return `${station.city} - ${station.country}`;
    }

    if (isIndonesia) {
        return station.genre || '';
    }

    return station.country || station.genre || '';
}

const allStations = computed(() => {
    const combined = props.featured.concat(props.latest);
    const unique = new Map<number, Station>();

    for (const s of combined) {
        if (!unique.has(s.id)) {
            unique.set(s.id, s);
        }
    }

    return Array.from(unique.values());
});

const stations = computed(() => {
    const list = allStations.value;

    if (list.length <= columnCount.value) {
        return list;
    }

    const fullRows = Math.floor(list.length / columnCount.value);

    return list.slice(0, fullRows * columnCount.value);
});
</script>

<template>
    <Head :title="$t('front.nav.home')" />

    <div class="space-y-6">
        <!-- Banner Slider (with built-in fallback hero) -->
        <BannerSlider page="home" />

        <!-- Station Grid -->
        <section v-if="!isLoading && stations.length">
            <h2 class="mb-4 text-lg font-semibold">
                {{ $t('front.discovery.title') }}
            </h2>
            <div
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 2xl:grid-cols-8"
            >
                <div
                    v-for="station in stations"
                    :key="station.id"
                    class="group flex flex-col gap-3 rounded-xl p-3 transition-colors hover:bg-muted/50"
                >
                    <!-- Artwork with play button -->
                    <Link
                        :href="stationUrl(station)"
                        :aria-label="station.name"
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
                            class="flex size-full items-center justify-center overflow-hidden"
                        >
                            <StationPlaceholderIcon />
                        </div>
                        <!-- Play button: slides up from bottom on hover -->
                        <div
                            class="absolute right-3 bottom-3 translate-y-2 opacity-0 transition-all duration-200 ease-out group-hover:translate-y-0 group-hover:opacity-100"
                            :class="{
                                'translate-y-0 opacity-100':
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
                                @click="handlePlayClick($event, station)"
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
                    </Link>

                    <!-- Info: left-aligned, line-clamped -->
                    <Link
                        :href="stationUrl(station)"
                        class="flex min-w-0 flex-col"
                    >
                        <div class="flex max-w-full items-center gap-1">
                            <p
                                class="truncate text-sm leading-snug font-medium"
                            >
                                {{ station.name }}
                            </p>
                            <BadgeCheck
                                v-if="station.is_verified"
                                class="size-3.5 shrink-0 text-blue-600 dark:text-blue-400"
                            />
                            <Gem
                                v-else-if="station.is_premium"
                                class="size-3.5 shrink-0 text-purple-600 dark:text-purple-400"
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

        <!-- Station grid loading skeleton -->
        <StationGridSkeleton v-else-if="isLoading" />
    </div>
</template>
