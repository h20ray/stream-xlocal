<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Loader2,
    Music,
    Pause,
    Play,
    Radio as RadioIcon,
    RefreshCw,
    Search,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { usePlayerStore } from '@/composables/usePlayerStore';
import type { PlayerStation } from '@/composables/usePlayerStore';
import { i18n } from '@/lib/i18n';
import {
    health as radioHealth,
    monitoring as radioMonitoring,
} from '@/routes/admin/radio';
import { edit as radioStationsEdit } from '@/routes/admin/radio/stations';

interface Station {
    id: number;
    name: string;
    slug: string;
    logo_url: string | null;
    stream_url: string;
    health_status: 'healthy' | 'warning' | 'offline';
    last_health_check: string | null;
    last_metadata_sync: string | null;
    metadata: {
        title: string;
        artist: string;
        listeners: number;
        artwork_url?: string | null;
    };
}

const props = defineProps<{
    stations: {
        data: Station[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            links: Array<{
                url: string | null;
                label: string;
                active: boolean;
            }>;
        };
    };
    filters: { search?: string; health?: string };
}>();

const page = usePage();

const isMounted = ref(false);
const { play, stop, state: playerState } = usePlayerStore();
const playingStationId = ref<number | null>(playerState.station?.id ?? null);

function refreshPage(): void {
    router.visit(window.location.pathname);
}

function togglePlay(station: Station) {
    if (playerState.station?.id === station.id && playerState.isPlaying) {
        stop();
        playingStationId.value = null;
    } else {
        const playerStation: PlayerStation = {
            id: station.id,
            name: station.name,
            slug: station.slug,
            country: null,
            streamUrl: station.stream_url,
            logoUrl: station.logo_url,
            coverUrl: null,
            cachedArtworkUrl: station.metadata?.artwork_url ?? null,
            primaryColor: null,
            secondaryColor: null,
            apiBaseUrl: null,
            stationIdentifier: null,
        };
        play(playerStation);
        playingStationId.value = station.id;
    }
}

onMounted(() => {
    isMounted.value = true;
    playingStationId.value = playerState.station?.id ?? null;
});

// Keep playingStationId in sync when player is controlled externally
watch(
    () => playerState.station?.id,
    (newId) => {
        if (newId === undefined || newId === null) {
            playingStationId.value = null;
        } else {
            playingStationId.value = newId;
        }
    },
);

const siteSettings = computed(
    () =>
        (page.props.siteSettings as {
            timezone?: string;
            date_format?: string;
            time_format?: string;
        }) ?? {},
);
const dateFormat = computed(() => siteSettings.value.date_format || 'j F Y');
const timeFormat = computed(() => siteSettings.value.time_format || 'H:i');
const timezone = computed(() => siteSettings.value.timezone || 'Asia/Jakarta');

const i18nLocale = computed(() =>
    i18n.global.locale.value === 'id' ? 'id-ID' : 'en-US',
);

function formatDate(iso: string): string {
    try {
        const date = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');
        const monthLong = date.toLocaleString(i18nLocale.value, {
            month: 'long',
            timeZone: timezone.value,
        });
        const monthShort = date.toLocaleString(i18nLocale.value, {
            month: 'short',
            timeZone: timezone.value,
        });

        return dateFormat.value
            .replace('F', monthLong)
            .replace('M', monthShort)
            .replace('j', String(date.getDate()))
            .replace('d', pad(date.getDate()))
            .replace('m', pad(date.getMonth() + 1))
            .replace('Y', String(date.getFullYear()));
    } catch {
        return iso;
    }
}

function formatTime(iso: string): string {
    try {
        const date = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');
        const h24 = date.getHours();
        const h12 = h24 % 12 || 12;

        return timeFormat.value
            .replace('H', pad(h24))
            .replace('i', pad(date.getMinutes()))
            .replace('s', pad(date.getSeconds()))
            .replace('g', String(h12))
            .replace('h', pad(h12))
            .replace('A', h24 >= 12 ? 'PM' : 'AM')
            .replace('a', h24 >= 12 ? 'pm' : 'am');
    } catch {
        return iso;
    }
}

const searchQuery = ref(props.filters.search || '');
const healthFilter = ref(props.filters.health || 'all');
const searchTimeout = ref<ReturnType<typeof setTimeout> | null>(null);
let pollInterval: ReturnType<typeof setInterval> | null = null;

function applyFilters() {
    router.get(
        radioMonitoring.url(),
        {
            search: searchQuery.value || undefined,
            health:
                healthFilter.value !== 'all' ? healthFilter.value : undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}

function onSearchInput() {
    if (searchTimeout.value) {
        clearTimeout(searchTimeout.value);
    }

    searchTimeout.value = setTimeout(applyFilters, 300);
}

watch(healthFilter, () => {
    applyFilters();
});

// Poll every 30 seconds for fresh data
function startPolling() {
    // Guard against double-mount in StrictMode
    if (pollInterval) {
        return;
    }

    pollInterval = setInterval(() => {
        router.reload({
            only: ['stations'],
        });
    }, 30_000);
}

onMounted(startPolling);
onBeforeUnmount(() => {
    if (pollInterval) {
        clearInterval(pollInterval);
    }

    if (searchTimeout.value) {
        clearTimeout(searchTimeout.value);
    }
});

function triggerHealthCheck(id: number) {
    router.post(
        radioHealth.url({ id }),
        {},
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}

function healthVariant(
    status: string,
): 'default' | 'secondary' | 'destructive' {
    const map: Record<string, 'default' | 'secondary' | 'destructive'> = {
        healthy: 'default',
        warning: 'secondary',
        offline: 'destructive',
    };

    return map[status] ?? 'secondary';
}

function healthDot(status: string) {
    return (
        {
            healthy: 'bg-green-500',
            warning: 'bg-yellow-500',
            offline: 'bg-red-500',
        }[status] ?? 'bg-muted-foreground'
    );
}
</script>

<template>
    <Head :title="$t('radio.monitoring.title')" />

    <div class="space-y-6 p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.monitoring.title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{
                        $t('radio.monitoring.station_count', {
                            count: props.stations.meta.total,
                        })
                    }}
                    &middot; {{ $t('radio.monitoring.auto_refresh') }}
                </p>
            </div>
            <Button
                variant="outline"
                size="sm"
                class="flex items-center gap-1.5 self-start"
                @click="refreshPage"
            >
                <RefreshCw class="size-4" />
                <span>{{ $t('radio.monitoring.refresh_now') }}</span>
            </Button>
        </div>

        <!-- Filters -->
        <Card class="border-border bg-card">
            <CardContent
                class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center"
            >
                <div class="relative flex-1">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="searchQuery"
                        :placeholder="$t('radio.monitoring.search_placeholder')"
                        class="pl-9"
                        @input="onSearchInput"
                    />
                </div>
                <div class="w-full sm:w-40">
                    <Select v-model="healthFilter">
                        <SelectTrigger>
                            <SelectValue
                                :placeholder="$t('radio.monitoring.all_status')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{{
                                $t('radio.monitoring.all_status')
                            }}</SelectItem>
                            <SelectItem value="healthy">{{
                                $t('radio.monitoring.healthy')
                            }}</SelectItem>
                            <SelectItem value="warning">{{
                                $t('radio.monitoring.warning')
                            }}</SelectItem>
                            <SelectItem value="offline">{{
                                $t('radio.monitoring.offline')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardContent>
        </Card>

        <!-- Table -->
        <div
            v-if="stations.data.length === 0"
            class="rounded-lg border bg-card py-16 text-center text-muted-foreground"
        >
            <RadioIcon class="mx-auto mb-3 size-10 opacity-30" />
            <p class="text-lg font-semibold">
                {{ $t('radio.monitoring.no_stations_found') }}
            </p>
            <p class="text-sm">{{ $t('radio.monitoring.try_adjusting') }}</p>
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-lg border border-border bg-card shadow-sm"
        >
            <table
                class="w-full min-w-[700px] border-collapse text-left text-sm text-foreground"
            >
                <thead
                    class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="w-12 whitespace-nowrap px-6 py-3"></th>
                        <th class="whitespace-nowrap px-6 py-3">
                            {{ $t('radio.stations.name') }}
                        </th>
                        <th class="whitespace-nowrap px-6 py-3">
                            {{ $t('radio.monitoring.health_status') }}
                        </th>
                        <th class="w-20 whitespace-nowrap px-6 py-3 text-right">
                            {{ $t('radio.stations.listeners') }}
                        </th>
                        <th class="hidden whitespace-nowrap px-6 py-3 text-right lg:table-cell">
                            {{ $t('radio.monitoring.time') }}
                        </th>
                        <th class="w-28 whitespace-nowrap px-6 py-3 text-right">
                            {{ $t('radio.stations.actions') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr
                        v-for="station in stations.data"
                        :key="station.id"
                        class="transition-colors hover:bg-muted/30"
                    >
                        <!-- Logo + Play/Pause -->
                        <td class="px-6 py-3">
                            <div class="group relative">
                                <button
                                    class="flex size-9 cursor-pointer items-center justify-center overflow-hidden rounded-lg border bg-muted transition-all hover:ring-2 hover:ring-primary/50"
                                    @click="togglePlay(station)"
                                    :title="
                                        playingStationId === station.id
                                            ? $t('radio.monitoring.stop')
                                            : $t('radio.monitoring.play', {
                                                  name: station.name,
                                              })
                                    "
                                >
                                    <template v-if="station.logo_url">
                                        <img
                                            :src="station.logo_url"
                                            class="size-full object-cover"
                                            alt=""
                                        />
                                        <Loader2
                                            v-if="
                                                playerState.station?.id === station.id && playerState.isLoading
                                            "
                                            class="absolute size-4 text-white animate-spin drop-shadow"
                                        />
                                        <Pause
                                            v-else-if="
                                                playerState.station?.id === station.id && playerState.isPlaying
                                            "
                                            class="absolute size-4 text-white drop-shadow"
                                        />
                                    </template>
                                    <template v-else>
                                        <Pause
                                            v-if="
                                                playingStationId === station.id
                                            "
                                            class="size-4 text-primary"
                                        />
                                        <Play
                                            v-else
                                            class="hidden size-4 text-muted-foreground group-hover:block"
                                        />
                                        <RadioIcon
                                            v-if="
                                                playingStationId !== station.id
                                            "
                                            class="size-5 text-muted-foreground group-hover:hidden"
                                        />
                                    </template>
                                </button>
                                <span
                                    class="absolute -top-1 -right-1 size-3 rounded-full border-2 border-card"
                                    :class="healthDot(station.health_status)"
                                ></span>
                            </div>
                        </td>

                        <!-- Name + slug -->
                        <td class="px-6 py-3">
                            <Link
                                :href="radioStationsEdit.url(station.id)"
                                class="font-semibold text-foreground transition-colors hover:text-primary"
                            >
                                {{ station.name }}
                            </Link>
                            <div
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {{ station.slug }}
                            </div>
                            <div
                                v-if="station.metadata?.title"
                                class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
                            >
                                <Music class="size-3 shrink-0" />
                                <span class="truncate">
                                    {{
                                        station.metadata.artist
                                            ? `${station.metadata.artist} — `
                                            : ''
                                    }}{{ station.metadata.title }}
                                </span>
                            </div>
                        </td>

                        <!-- Health badge -->
                        <td class="px-6 py-3">
                            <Badge
                                :variant="healthVariant(station.health_status)"
                                class="capitalize"
                            >
                                {{
                                    $t(
                                        `radio.monitoring.${station.health_status}`,
                                    )
                                }}
                            </Badge>
                        </td>

                        <!-- Listeners -->
                        <td
                            class="px-6 py-3 text-right font-mono font-semibold"
                        >
                            {{ station.metadata?.listeners ?? 0 }}
                        </td>

                        <!-- Last Check -->
                        <td
                            class="hidden px-6 py-3 text-right text-xs text-muted-foreground lg:table-cell"
                        >
                            <div v-if="isMounted && station.last_health_check">
                                <div>
                                    {{ formatDate(station.last_health_check) }}
                                </div>
                                <div
                                    class="text-[11px] text-muted-foreground/70"
                                >
                                    {{ formatTime(station.last_health_check) }}
                                </div>
                            </div>
                            <span v-else>{{
                                station.last_health_check ? '...' : '-'
                            }}</span>
                        </td>

                        <!-- Actions -->
                        <td class="px-6 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    @click="triggerHealthCheck(station.id)"
                                    :title="$t('radio.monitoring.probe_health')"
                                >
                                    <RefreshCw class="size-3.5" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    as-child
                                >
                                    <Link
                                        :href="
                                            radioStationsEdit.url(station.id)
                                        "
                                    >
                                        <span class="sr-only">{{
                                            $t('radio.stations.edit')
                                        }}</span>
                                        <svg
                                            class="size-3.5"
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path d="M12 20h9" />
                                            <path
                                                d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"
                                            />
                                        </svg>
                                    </Link>
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div
            v-if="stations.meta && stations.meta.last_page > 1"
            class="flex justify-center gap-2"
        >
            <Component
                :is="link.url ? Link : 'span'"
                v-for="link in stations.meta.links"
                :key="link.label"
                :href="link.url || '#'"
                class="rounded px-3 py-1.5 text-sm transition-colors"
                :class="{
                    'bg-primary font-semibold text-primary-foreground':
                        link.active,
                    'text-muted-foreground hover:bg-muted':
                        !link.active && link.url,
                    'cursor-not-allowed text-muted-foreground opacity-50':
                        !link.url,
                }"
            >
                <span v-html="link.label" />
            </Component>
        </div>
    </div>
</template>
