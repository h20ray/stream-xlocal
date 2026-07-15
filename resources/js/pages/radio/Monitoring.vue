<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Music, Pause, Play, Radio as RadioIcon, RefreshCw, Search } from '@lucide/vue';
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
import { useRadioPlayer } from '@/composables/useRadioPlayer';
import { health as radioHealth, monitoring as radioMonitoring } from '@/routes/admin/radio';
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
            links: Array<{ url: string | null; label: string; active: boolean }>;
        };
    };
    filters: { search?: string; health?: string };
}>();

const page = usePage();

const isMounted = ref(false);
const { play, stop, isPlaying, getPlayingId } = useRadioPlayer();
const playingStationId = ref<number | null>(getPlayingId());

function togglePlay(station: Station) {
    if (isPlaying(station.id)) {
        stop();
        playingStationId.value = null;
    } else {
        play(station.stream_url, station.id);
        playingStationId.value = station.id;
    }
}

onMounted(() => {
    isMounted.value = true;
    playingStationId.value = getPlayingId();
});

const siteSettings = computed(() => (page.props.siteSettings as { timezone?: string; date_format?: string; time_format?: string }) ?? {});
const dateFormat = computed(() => siteSettings.value.date_format || 'j F Y');
const timeFormat = computed(() => siteSettings.value.time_format || 'H:i');
const timezone = computed(() => siteSettings.value.timezone || 'Asia/Jakarta');

function formatDate(iso: string): string {
    try {
        const date = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');
        const monthLong = date.toLocaleString('en-US', { month: 'long', timeZone: timezone.value });
        const monthShort = date.toLocaleString('en-US', { month: 'short', timeZone: timezone.value });

        return dateFormat.value
            .replace('F', monthLong).replace('M', monthShort)
            .replace('j', String(date.getDate()))
            .replace('d', pad(date.getDate())).replace('m', pad(date.getMonth() + 1))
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
            .replace('H', pad(h24)).replace('i', pad(date.getMinutes())).replace('s', pad(date.getSeconds()))
            .replace('g', String(h12)).replace('h', pad(h12))
            .replace('A', h24 >= 12 ? 'PM' : 'AM').replace('a', h24 >= 12 ? 'pm' : 'am');
    } catch {
 return iso; 
}
}
onMounted(() => {
 isMounted.value = true; 
});

const searchQuery = ref(props.filters.search || '');
const healthFilter = ref(props.filters.health || 'all');
const searchTimeout = ref<ReturnType<typeof setTimeout> | null>(null);
let pollInterval: ReturnType<typeof setInterval> | null = null;

function applyFilters() {
    router.get(radioMonitoring.url(), {
        search: searchQuery.value || undefined,
        health: healthFilter.value !== 'all' ? healthFilter.value : undefined,
    }, {
        preserveState: true,
        replace: true,
    });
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
});

function triggerHealthCheck(id: number) {
    router.post(radioHealth.url({ id }), {}, {
        preserveScroll: true,
        preserveState: true,
    });
}

function healthVariant(status: string): 'default' | 'secondary' | 'destructive' {
    const map: Record<string, 'default' | 'secondary' | 'destructive'> = {
        healthy: 'default',
        warning: 'secondary',
        offline: 'destructive',
    };

    return map[status] ?? 'secondary';
}

function healthDot(status: string) {
    return {
        healthy: 'bg-green-500',
        warning: 'bg-yellow-500',
        offline: 'bg-red-500',
    }[status] ?? 'bg-muted-foreground';
}
</script>

<template>
    <Head :title="$t('radio.monitoring.title')" />

    <div class="space-y-6 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ $t('radio.monitoring.title') }}</h1>
                <p class="text-muted-foreground text-sm">
                    {{ props.stations.meta.total }} station{{ props.stations.meta.total !== 1 ? 's' : '' }} &middot;
                    auto-refreshes every 30s
                </p>
            </div>
            <Button
                variant="outline"
                size="sm"
                class="flex items-center gap-1.5 self-start"
                @click="() => router.reload()"
            >
                <RefreshCw class="size-4" />
                <span>Refresh Now</span>
            </Button>
        </div>

        <!-- Filters -->
        <Card class="border-border bg-card">
            <CardContent class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="searchQuery"
                        placeholder="Search stations..."
                        class="pl-9"
                        @input="onSearchInput"
                    />
                </div>
                <div class="w-full sm:w-40">
                    <Select v-model="healthFilter">
                        <SelectTrigger>
                            <SelectValue placeholder="All Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Status</SelectItem>
                            <SelectItem value="healthy">Healthy</SelectItem>
                            <SelectItem value="warning">Warning</SelectItem>
                            <SelectItem value="offline">Offline</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardContent>
        </Card>

        <!-- Table -->
        <div v-if="stations.data.length === 0" class="text-center py-16 text-muted-foreground border rounded-lg bg-card">
            <RadioIcon class="size-10 mx-auto mb-3 opacity-30" />
            <p class="text-lg font-semibold">No stations found</p>
            <p class="text-sm">Try adjusting your search or filter.</p>
        </div>

        <div v-else class="overflow-hidden rounded-lg border border-border bg-card shadow-sm">
            <table class="w-full border-collapse text-left text-sm text-foreground">
                <thead class="border-b border-border bg-muted/50 text-xs font-semibold uppercase text-muted-foreground">
                    <tr>
                        <th class="px-6 py-3 w-12"></th>
                        <th class="px-6 py-3">{{ $t('radio.stations.name') }}</th>
                        <th class="px-6 py-3">{{ $t('radio.monitoring.health_status') }}</th>
                        <th class="px-6 py-3 hidden md:table-cell">Now Playing</th>
                        <th class="px-6 py-3 w-20 text-right">{{ $t('radio.stations.listeners') }}</th>
                        <th class="px-6 py-3 hidden lg:table-cell text-right">Last Check</th>
                        <th class="px-6 py-3 w-28 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr
                        v-for="station in stations.data"
                        :key="station.id"
                        class="hover:bg-muted/30 transition-colors"
                    >
                        <!-- Logo + Play/Pause -->
                        <td class="px-6 py-3">
                            <div class="relative group">
                                <button
                                    class="size-9 rounded-lg bg-muted border overflow-hidden flex items-center justify-center cursor-pointer hover:ring-2 hover:ring-primary/50 transition-all"
                                    @click="togglePlay(station)"
                                    :title="playingStationId === station.id ? 'Stop' : 'Play ' + station.name"
                                >
                                    <template v-if="station.logo_url">
                                        <img :src="station.logo_url" class="size-full object-cover" alt="" />
                                        <Pause v-if="playingStationId === station.id" class="absolute size-4 text-white drop-shadow" />
                                    </template>
                                    <template v-else>
                                        <Pause v-if="playingStationId === station.id" class="size-4 text-primary" />
                                        <Play v-else class="size-4 text-muted-foreground hidden group-hover:block" />
                                        <RadioIcon v-if="playingStationId !== station.id" class="size-5 text-muted-foreground group-hover:hidden" />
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
                                class="font-semibold text-foreground hover:text-primary transition-colors"
                            >
                                {{ station.name }}
                            </Link>
                            <div class="text-xs text-muted-foreground font-mono">{{ station.slug }}</div>
                        </td>

                        <!-- Health badge -->
                        <td class="px-6 py-3">
                            <Badge :variant="healthVariant(station.health_status)" class="capitalize">
                                {{ station.health_status }}
                            </Badge>
                        </td>

                        <!-- Now Playing -->
                        <td class="px-6 py-3 hidden md:table-cell max-w-xs">
                            <div v-if="station.metadata?.title" class="flex items-center gap-2 min-w-0">
                                <Music class="size-3.5 text-muted-foreground shrink-0" />
                                <div class="min-w-0">
                                    <div class="font-medium truncate">{{ station.metadata.title }}</div>
                                    <div class="text-xs text-muted-foreground truncate">{{ station.metadata.artist || '-' }}</div>
                                </div>
                            </div>
                            <span v-else class="text-muted-foreground italic text-xs">Offline</span>
                        </td>

                        <!-- Listeners -->
                        <td class="px-6 py-3 text-right font-mono font-semibold">
                            {{ station.metadata?.listeners ?? 0 }}
                        </td>

                        <!-- Last Check -->
                        <td class="px-6 py-3 hidden lg:table-cell text-right text-xs text-muted-foreground">
                            <div v-if="isMounted && station.last_health_check">
                                <div>{{ formatDate(station.last_health_check) }}</div>
                                <div class="text-[11px] text-muted-foreground/70">{{ formatTime(station.last_health_check) }}</div>
                            </div>
                            <span v-else>{{ station.last_health_check ? '...' : '-' }}</span>
                        </td>

                        <!-- Actions -->
                        <td class="px-6 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    @click="triggerHealthCheck(station.id)"
                                    :title="'Probe health'"
                                >
                                    <RefreshCw class="size-3.5" />
                                </Button>
                                <Button variant="ghost" size="icon" class="size-8" as-child>
                                    <Link :href="radioStationsEdit.url(station.id)">
                                        <span class="sr-only">Edit</span>
                                        <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    </Link>
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="stations.meta && stations.meta.last_page > 1" class="flex justify-center gap-2">
            <Component
                :is="link.url ? Link : 'span'"
                v-for="link in stations.meta.links"
                :key="link.label"
                :href="link.url || '#'"
                class="px-3 py-1.5 rounded text-sm transition-colors"
                :class="{
                    'bg-primary text-primary-foreground font-semibold': link.active,
                    'hover:bg-muted text-muted-foreground': !link.active && link.url,
                    'text-muted-foreground opacity-50 cursor-not-allowed': !link.url,
                }"
            >
                <span v-html="link.label" />
            </Component>
        </div>
    </div>
</template>
