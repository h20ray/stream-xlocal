<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Music,
    Radio,
    RefreshCw,
    Search,
} from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { i18n } from '@/lib/i18n';

interface StationOverview {
    id: number;
    name: string;
    slug: string;
    logo_url: string | null;
    health_status: string;
    last_metadata_sync: string | null;
    is_in_scope: boolean;
    total_harvests: number;
    current_song: {
        title: string;
        artist: string;
        listeners: number;
        artwork_url: string | null;
        updated_at: string | null;
    };
}

interface LogEntry {
    id: number;
    title: string;
    artist: string;
    album: string | null;
    genre: string | null;
    listeners_count: number;
    artwork_url: string | null;
    content_type: string;
    played_at: string;
    station: {
        id: number;
        name: string;
        slug: string;
        logo_url: string | null;
    } | null;
}

interface ReportData {
    overview: {
        total_harvests: number;
        unique_tracks: number;
        monitored_stations_count: number;
        total_published_stations: number;
        last_run_at: string | null;
        cron_status: string;
    };
    stations: StationOverview[];
    recent_logs: {
        data: LogEntry[];
        current_page: number;
        last_page: number;
        total: number;
    };
}

const props = defineProps<{
    isOpen: boolean;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const activeTab = ref<'stations' | 'logs'>('stations');
const loading = ref(false);
const loadError = ref(false);
const searchQuery = ref('');
const selectedStationFilter = ref<string>('all');
const currentPage = ref(1);

const reportData = ref<ReportData | null>(null);

let requestAbortController: AbortController | null = null;
let requestId = 0;

async function fetchReport(): Promise<void> {
    // Cancel any in-flight request so the latest user action always wins and
    // stale responses can never overwrite fresher data.
    requestAbortController?.abort();
    requestAbortController = new AbortController();
    const currentRequestId = ++requestId;

    loading.value = true;

    try {
        const params = new URLSearchParams();

        if (searchQuery.value.trim() !== '') {
            params.set('search', searchQuery.value.trim());
        }

        if (selectedStationFilter.value !== 'all') {
            params.set('station_id', selectedStationFilter.value);
        }

        params.set('page', String(currentPage.value));

        const res = await fetch(
            `/admin/radio/plugins/auto-harvester/report?${params.toString()}`,
            {
                headers: {
                    Accept: 'application/json',
                },
                signal: requestAbortController.signal,
            },
        );

        if (!res.ok) {
            throw new Error(`Report request failed with status ${res.status}`);
        }

        reportData.value = (await res.json()) as ReportData;
        loadError.value = false;
    } catch (e) {
        if (e instanceof DOMException && e.name === 'AbortError') {
            // Superseded by a newer request or unmount; ignore.
            return;
        }

        console.error('[HarvesterReportModal] Error fetching report:', e);
        loadError.value = true;
    } finally {
        if (currentRequestId === requestId) {
            loading.value = false;
        }
    }
}

watch(
    () => props.isOpen,
    (newVal) => {
        if (newVal) {
            currentPage.value = 1;
            fetchReport();
        }
    },
);

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
function onSearchInput(): void {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        currentPage.value = 1;
        fetchReport();
    }, 300);
}

function onStationFilterChange(val: unknown): void {
    if (typeof val === 'string') {
        selectedStationFilter.value = val;
        currentPage.value = 1;
        fetchReport();
    }
}

function changePage(newPage: number): void {
    if (
        newPage >= 1 &&
        newPage <= (reportData.value?.recent_logs.last_page || 1)
    ) {
        currentPage.value = newPage;
        fetchReport();
    }
}

function formatDate(value: string): string {
    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? '—'
        : date.toLocaleString(i18n.global.locale.value);
}

function formatTime(value: string): string {
    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? '—'
        : date.toLocaleTimeString(i18n.global.locale.value);
}

function onModalClose(val: boolean): void {
    if (!val) {
        emit('close');
    }
}

onBeforeUnmount(() => {
    requestAbortController?.abort();

    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
});
</script>

<template>
    <Dialog :open="isOpen" @update:open="onModalClose">
        <DialogContent
            class="flex max-h-[85vh] max-w-4xl flex-col gap-0 overflow-hidden p-0"
        >
            <DialogHeader class="border-b border-border p-6 pb-4">
                <div class="flex items-center justify-between">
                    <div>
                        <DialogTitle
                            class="flex items-center gap-2 text-xl font-bold"
                        >
                            <Radio class="size-5 text-primary" />
                            {{ $t('radio.plugins.auto_probe.report_title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            {{ $t('radio.plugins.auto_probe.report_subtitle') }}
                        </DialogDescription>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5 text-xs"
                        :disabled="loading"
                        @click="fetchReport"
                    >
                        <RefreshCw
                            class="size-3.5"
                            :class="{ 'animate-spin': loading }"
                        />
                        {{ $t('radio.plugins.auto_probe.report_refresh') }}
                    </Button>
                </div>

                <!-- Overview Metrics Badges Bar -->
                <div
                    v-if="reportData"
                    class="grid grid-cols-2 gap-3 pt-4 sm:grid-cols-4"
                >
                    <div
                        class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
                    >
                        <p
                            class="truncate text-[11px] font-medium text-muted-foreground"
                        >
                            {{ $t('radio.plugins.auto_probe.total_harvests') }}
                        </p>
                        <p
                            class="mt-0.5 truncate text-lg font-bold text-foreground"
                        >
                            {{
                                reportData.overview.total_harvests.toLocaleString()
                            }}
                        </p>
                    </div>

                    <div
                        class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
                    >
                        <p
                            class="truncate text-[11px] font-medium text-muted-foreground"
                        >
                            {{ $t('radio.plugins.auto_probe.unique_tracks') }}
                        </p>
                        <p
                            class="mt-0.5 truncate text-lg font-bold text-foreground"
                        >
                            {{
                                reportData.overview.unique_tracks.toLocaleString()
                            }}
                        </p>
                    </div>

                    <div
                        class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
                    >
                        <p
                            class="truncate text-[11px] font-medium text-muted-foreground"
                        >
                            {{
                                $t(
                                    'radio.plugins.auto_probe.monitored_stations',
                                )
                            }}
                        </p>
                        <p
                            class="mt-0.5 truncate text-lg font-bold text-foreground"
                        >
                            {{ reportData.overview.monitored_stations_count }} /
                            {{ reportData.overview.total_published_stations }}
                        </p>
                    </div>

                    <div
                        class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
                    >
                        <p
                            class="truncate text-[11px] font-medium text-muted-foreground"
                        >
                            {{ $t('radio.plugins.auto_probe.cron_status') }}
                        </p>
                        <div class="mt-1 flex min-w-0 items-center">
                            <Badge
                                v-if="
                                    reportData.overview.cron_status ===
                                    'healthy'
                                "
                                variant="outline"
                                class="inline-flex max-w-full items-center gap-1 border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[10px] text-emerald-500"
                            >
                                <CheckCircle2 class="size-3 shrink-0" />
                                <span class="truncate">{{
                                    $t(
                                        'radio.plugins.auto_probe.cron_healthy_short',
                                    )
                                }}</span>
                            </Badge>
                            <Badge
                                v-else-if="
                                    reportData.overview.cron_status ===
                                    'warning'
                                "
                                variant="outline"
                                class="inline-flex max-w-full items-center gap-1 border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-[10px] text-amber-500"
                            >
                                <AlertTriangle class="size-3 shrink-0" />
                                <span class="truncate">{{
                                    $t('radio.plugins.auto_probe.cron_warning')
                                }}</span>
                            </Badge>
                            <Badge
                                v-else
                                variant="outline"
                                class="inline-flex max-w-full items-center gap-1 border-muted px-2 py-0.5 text-[10px] text-muted-foreground"
                            >
                                <Clock class="size-3 shrink-0" />
                                <span class="truncate">{{
                                    $t('radio.plugins.auto_probe.cron_never')
                                }}</span>
                            </Badge>
                        </div>
                    </div>
                </div>
            </DialogHeader>

            <!-- Navigation Tabs -->
            <div
                class="flex items-center gap-4 border-b border-border bg-card px-6"
            >
                <button
                    class="border-b-2 py-3 text-xs font-semibold transition-colors"
                    :class="
                        activeTab === 'stations'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'stations'"
                >
                    {{ $t('radio.plugins.auto_probe.tab_stations') }}
                </button>
                <button
                    class="border-b-2 py-3 text-xs font-semibold transition-colors"
                    :class="
                        activeTab === 'logs'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'logs'"
                >
                    {{ $t('radio.plugins.auto_probe.tab_recent_logs') }}
                </button>
            </div>

            <!-- Modal Body Content -->
            <div class="flex-1 overflow-y-auto p-6">
                <!-- Loading Skeleton -->
                <div v-if="loading && !reportData" class="space-y-3">
                    <Skeleton class="h-10 w-full" />
                    <Skeleton class="h-10 w-full" />
                    <Skeleton class="h-10 w-full" />
                </div>

                <!-- Error State -->
                <div
                    v-else-if="loadError"
                    class="flex flex-col items-center justify-center gap-3 py-12 text-center"
                >
                    <AlertTriangle class="size-8 text-destructive" />
                    <p class="text-sm font-medium text-foreground">
                        {{ $t('radio.plugins.auto_probe.report_load_error') }}
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5 text-xs"
                        @click="fetchReport"
                    >
                        <RefreshCw class="size-3.5" />
                        {{ $t('radio.plugins.auto_probe.report_retry') }}
                    </Button>
                </div>

                <template v-else-if="reportData">
                    <!-- TAB 1: STATIONS OVERVIEW TABLE -->
                    <div
                        v-if="activeTab === 'stations'"
                        class="overflow-hidden rounded-lg border border-border"
                    >
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-b border-border bg-muted/50 text-[10px] font-semibold text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="p-3">
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.col_station',
                                            )
                                        }}
                                    </th>
                                    <th class="p-3">
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.col_scope',
                                            )
                                        }}
                                    </th>
                                    <th class="p-3">
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.col_last_sync',
                                            )
                                        }}
                                    </th>
                                    <th class="p-3">
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.col_now_playing',
                                            )
                                        }}
                                    </th>
                                    <th class="p-3 text-right">
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.col_listeners',
                                            )
                                        }}
                                    </th>
                                    <th class="p-3 text-right">
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.col_total_harvests',
                                            )
                                        }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-if="reportData.stations.length === 0">
                                    <td
                                        colspan="6"
                                        class="p-6 text-center text-xs text-muted-foreground"
                                    >
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.no_stations_found',
                                            )
                                        }}
                                    </td>
                                </tr>
                                <tr
                                    v-for="st in reportData.stations"
                                    :key="st.id"
                                    class="hover:bg-muted/20"
                                >
                                    <td
                                        class="flex items-center gap-2 p-3 font-medium"
                                    >
                                        <img
                                            v-if="st.logo_url"
                                            :src="st.logo_url"
                                            class="size-6 rounded-md border border-border object-cover"
                                        />
                                        <div
                                            v-else
                                            class="flex size-6 items-center justify-center rounded-md bg-muted text-muted-foreground"
                                        >
                                            <Radio class="size-3" />
                                        </div>
                                        <span>{{ st.name }}</span>
                                    </td>
                                    <td class="p-3">
                                        <Badge
                                            v-if="st.is_in_scope"
                                            variant="outline"
                                            class="border-emerald-500/30 bg-emerald-500/10 text-[10px] text-emerald-500"
                                        >
                                            {{
                                                $t(
                                                    'radio.plugins.auto_probe.scope_included',
                                                )
                                            }}
                                        </Badge>
                                        <Badge
                                            v-else
                                            variant="outline"
                                            class="border-muted text-[10px] text-muted-foreground"
                                        >
                                            {{
                                                $t(
                                                    'radio.plugins.auto_probe.scope_excluded',
                                                )
                                            }}
                                        </Badge>
                                    </td>
                                    <td class="p-3 text-muted-foreground">
                                        {{
                                            st.last_metadata_sync
                                                ? formatDate(
                                                      st.last_metadata_sync,
                                                  )
                                                : $t(
                                                      'radio.plugins.auto_probe.never_synced',
                                                  )
                                        }}
                                    </td>
                                    <td class="p-3">
                                        <div class="max-w-[220px] truncate">
                                            <span
                                                class="font-semibold text-foreground"
                                                >{{
                                                    st.current_song.title
                                                }}</span
                                            >
                                            <span
                                                v-if="
                                                    st.current_song.artist &&
                                                    st.current_song.artist !==
                                                        '—'
                                                "
                                                class="text-muted-foreground"
                                            >
                                                –
                                                {{
                                                    st.current_song.artist
                                                }}</span
                                            >
                                        </div>
                                    </td>
                                    <td class="p-3 text-right font-medium">
                                        {{
                                            st.current_song.listeners.toLocaleString()
                                        }}
                                    </td>
                                    <td
                                        class="p-3 text-right font-bold text-foreground"
                                    >
                                        {{ st.total_harvests.toLocaleString() }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- TAB 2: RECENT HARVEST LOGS FEED -->
                    <div v-else class="space-y-4">
                        <!-- Filters Bar -->
                        <div
                            class="flex flex-col items-center justify-between gap-3 sm:flex-row"
                        >
                            <div class="relative w-full sm:w-72">
                                <Search
                                    class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                                />
                                <Input
                                    v-model="searchQuery"
                                    :placeholder="
                                        $t(
                                            'radio.plugins.auto_probe.search_logs_placeholder',
                                        )
                                    "
                                    class="h-9 pl-9 text-xs"
                                    @input="onSearchInput"
                                />
                            </div>

                            <Select
                                :model-value="selectedStationFilter"
                                @update:model-value="onStationFilterChange"
                            >
                                <SelectTrigger
                                    class="h-9 w-full text-xs sm:w-56"
                                >
                                    <SelectValue
                                        :placeholder="
                                            $t(
                                                'radio.plugins.auto_probe.all_stations',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{{
                                        $t(
                                            'radio.plugins.auto_probe.all_stations',
                                        )
                                    }}</SelectItem>
                                    <SelectItem
                                        v-for="st in reportData.stations"
                                        :key="st.id"
                                        :value="String(st.id)"
                                    >
                                        {{ st.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Logs Table -->
                        <div
                            class="overflow-hidden rounded-lg border border-border"
                        >
                            <table class="w-full text-left text-xs">
                                <thead
                                    class="border-b border-border bg-muted/50 text-[10px] font-semibold text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="p-3">
                                            {{
                                                $t(
                                                    'radio.plugins.auto_probe.col_time',
                                                )
                                            }}
                                        </th>
                                        <th class="p-3">
                                            {{
                                                $t(
                                                    'radio.plugins.auto_probe.col_station',
                                                )
                                            }}
                                        </th>
                                        <th class="p-3">
                                            {{
                                                $t(
                                                    'radio.plugins.auto_probe.col_track',
                                                )
                                            }}
                                        </th>
                                        <th class="p-3 text-right">
                                            {{
                                                $t(
                                                    'radio.plugins.auto_probe.col_listeners',
                                                )
                                            }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    <tr
                                        v-if="
                                            reportData.recent_logs.data
                                                .length === 0
                                        "
                                    >
                                        <td
                                            colspan="4"
                                            class="p-6 text-center text-xs text-muted-foreground"
                                        >
                                            {{
                                                $t(
                                                    'radio.plugins.auto_probe.no_logs_found',
                                                )
                                            }}
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="log in reportData.recent_logs
                                            .data"
                                        :key="log.id"
                                        class="hover:bg-muted/20"
                                    >
                                        <td
                                            class="px-3 py-2.5 align-middle whitespace-nowrap text-muted-foreground"
                                        >
                                            {{ formatTime(log.played_at) }}
                                        </td>
                                        <td
                                            class="px-3 py-2.5 align-middle font-medium"
                                        >
                                            {{
                                                log.station?.name ||
                                                $t(
                                                    'radio.plugins.auto_probe.station_removed',
                                                )
                                            }}
                                        </td>
                                        <td class="px-3 py-2.5 align-middle">
                                            <div
                                                class="flex items-center gap-2.5"
                                            >
                                                <img
                                                    v-if="log.artwork_url"
                                                    :src="log.artwork_url"
                                                    class="size-8 shrink-0 rounded border border-border object-cover"
                                                />
                                                <div
                                                    v-else
                                                    class="flex size-8 shrink-0 items-center justify-center rounded bg-muted text-muted-foreground"
                                                >
                                                    <Music class="size-4" />
                                                </div>
                                                <div
                                                    class="min-w-0 flex-1 py-0.5 leading-snug"
                                                >
                                                    <p
                                                        class="truncate leading-snug font-semibold text-foreground"
                                                        :title="log.title"
                                                    >
                                                        {{ log.title }}
                                                    </p>
                                                    <p
                                                        class="truncate text-[11px] leading-snug text-muted-foreground"
                                                        :title="log.artist"
                                                    >
                                                        {{ log.artist }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td
                                            class="px-3 py-2.5 text-right align-middle font-medium"
                                        >
                                            {{
                                                log.listeners_count.toLocaleString()
                                            }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <div
                            v-if="reportData.recent_logs.last_page > 1"
                            class="flex items-center justify-between pt-2"
                        >
                            <span class="text-xs text-muted-foreground">
                                {{
                                    $t('radio.plugins.auto_probe.page_info', {
                                        current:
                                            reportData.recent_logs.current_page,
                                        total: reportData.recent_logs.last_page,
                                    })
                                }}
                            </span>
                            <div class="flex items-center gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-8 text-xs"
                                    :disabled="currentPage <= 1 || loading"
                                    @click="changePage(currentPage - 1)"
                                >
                                    {{ $t('radio.plugins.auto_probe.prev') }}
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-8 text-xs"
                                    :disabled="
                                        currentPage >=
                                            reportData.recent_logs.last_page ||
                                        loading
                                    "
                                    @click="changePage(currentPage + 1)"
                                >
                                    {{ $t('radio.plugins.auto_probe.next') }}
                                </Button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </DialogContent>
    </Dialog>
</template>
