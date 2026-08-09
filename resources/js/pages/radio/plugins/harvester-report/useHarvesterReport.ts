import { onBeforeUnmount, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { i18n } from '@/lib/i18n';

export interface StationOverview {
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

export interface LogEntry {
    id: number;
    title: string;
    artist: string;
    album?: string | null;
    genre?: string | null;
    listeners_count: number;
    artwork_url?: string | null;
    content_type?: string;
    played_at: string;
    status?: string;
    message?: string | null;
    response_ms?: number | null;
    station: {
        id: number;
        name: string;
        slug: string;
        logo_url: string | null;
    } | null;
}

export interface ReportData {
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

export function useHarvesterReport(isOpen: Ref<boolean>) {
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
                throw new Error(
                    `Report request failed with status ${res.status}`,
                );
            }

            reportData.value = (await res.json()) as ReportData;
            loadError.value = false;
        } catch (e) {
            if (e instanceof DOMException && e.name === 'AbortError') {
                return;
            }

            console.error('[HarvesterReport] Error fetching report:', e);
            loadError.value = true;
        } finally {
            if (currentRequestId === requestId) {
                loading.value = false;
            }
        }
    }

    watch(isOpen, (newVal) => {
        if (newVal) {
            currentPage.value = 1;
            fetchReport();
        }
    });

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

    function onStationFilterChange(val: string): void {
        selectedStationFilter.value = val;
        currentPage.value = 1;
        fetchReport();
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

    onBeforeUnmount(() => {
        requestAbortController?.abort();

        if (searchTimeout) {
            clearTimeout(searchTimeout);
        }
    });

    return {
        activeTab,
        loading,
        loadError,
        searchQuery,
        selectedStationFilter,
        currentPage,
        reportData,
        fetchReport,
        onSearchInput,
        onStationFilterChange,
        changePage,
        formatDate,
        formatTime,
    };
}
