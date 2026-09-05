<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import {
    analytics as radioAnalytics,
    exportAnalytics,
} from '@/actions/Modules/Radio/Http/Controllers/Admin/StationAnalyticsController';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AnalyticsOverview from '@/pages/radio/analytics/AnalyticsOverview.vue';
import ClassificationDetailModal from '@/pages/radio/analytics/ClassificationDetailModal.vue';
import ContentClassificationCard from '@/pages/radio/analytics/ContentClassificationCard.vue';
import GeographicDistributionCard from '@/pages/radio/analytics/GeographicDistributionCard.vue';
import type { GeographicBreakdown } from '@/pages/radio/analytics/GeographicDistributionCard.vue';
import HourlyDistributionCard from '@/pages/radio/analytics/HourlyDistributionCard.vue';
import ListenersTrendChart from '@/pages/radio/analytics/ListenersTrendChart.vue';
import StationBreakdownTable from '@/pages/radio/analytics/StationBreakdownTable.vue';
import TopArtistsCard from '@/pages/radio/analytics/TopArtistsCard.vue';
import type { GenreItem } from '@/pages/radio/analytics/TopGenresCard.vue';
import TopGenresCard from '@/pages/radio/analytics/TopGenresCard.vue';
import TopSongsCard from '@/pages/radio/analytics/TopSongsCard.vue';

interface StationOption {
    id: string;
    name: string;
}

interface Props {
    filters: {
        timeframe: string;
        station_id: string;
    };
    metrics: {
        total_plays: number;
        unique_songs: number;
        peak_listeners: number;
        avg_listeners: number;
    };
    contentBreakdown: {
        song: number;
        station_id: number;
        ad_spot: number;
        promo: number;
        sweeper: number;
        cue_code: number;
        news: number;
    };
    topSongs: Array<{
        title: string;
        artist: string;
        genre?: string | null;
        artwork_url?: string | null;
        play_count: number;
    }>;
    topArtists: Array<{
        artist: string;
        play_count: number;
    }>;
    topGenres: GenreItem[];
    listenersTrend: Array<{
        time: string;
        listeners: number;
    }>;
    hourlyDistribution?: Array<{
        hour: number;
        avg_listeners: number;
    }>;
    stationBreakdown: Array<{
        id: number;
        name: string;
        health_status: 'healthy' | 'warning' | 'offline';
        total_plays: number;
        peak_listeners: number;
        current_listeners: number;
    }>;
    geographicBreakdown?: GeographicBreakdown;
    stations: StationOption[];
}

const props = defineProps<Props>();

const timeframe = ref(props.filters.timeframe);
const stationId = ref(props.filters.station_id);
const isRefreshing = ref(false);

function applyFilter() {
    isRefreshing.value = true;
    router.get(
        radioAnalytics.url({
            query: {
                timeframe: timeframe.value,
                station_id: stationId.value,
            },
        }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => {
                isRefreshing.value = false;
            },
        },
    );
}

function handleTimeframeChange(val: any) {
    if (typeof val === 'string') {
        timeframe.value = val;
        applyFilter();
    }
}

function handleStationChange(val: any) {
    if (typeof val === 'string') {
        stationId.value = val;
        applyFilter();
    }
}

function refreshData() {
    applyFilter();
}

function handleExportCsv() {
    const url = exportAnalytics.url({
        query: {
            timeframe: timeframe.value,
            station_id: stationId.value,
        },
    });
    window.open(url, '_blank');
}

const selectedClassificationType = ref<string>('');
const isClassificationModalOpen = ref(false);

function openClassificationModal(type: string): void {
    selectedClassificationType.value = type;
    isClassificationModalOpen.value = true;
}

function handleClassificationUpdated(): void {
    refreshData();
}
</script>

<template>
    <Head :title="$t('radio.analytics.page_title')" />

    <div class="space-y-6 p-6">
        <!-- Header & Action Controls Bar -->
        <AdminPageHeader
            :title="$t('radio.analytics.page_title')"
            :description="$t('radio.analytics.page_subtitle')"
        >
            <template #actions>
                <!-- Filters & Actions Top Right -->
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Station Selector -->
                    <Select
                        :model-value="stationId"
                        @update:model-value="handleStationChange"
                    >
                        <SelectTrigger class="w-[180px]">
                            <SelectValue
                                :placeholder="
                                    $t('radio.analytics.all_stations')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">
                                {{ $t('radio.analytics.all_stations') }}
                            </SelectItem>
                            <SelectItem
                                v-for="station in props.stations"
                                :key="station.id"
                                :value="station.id"
                            >
                                {{ station.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Timeframe Selector -->
                    <Select
                        :model-value="timeframe"
                        @update:model-value="handleTimeframeChange"
                    >
                        <SelectTrigger class="w-[140px]">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="24h">
                                {{ $t('radio.analytics.timeframe_24h') }}
                            </SelectItem>
                            <SelectItem value="7d">
                                {{ $t('radio.analytics.timeframe_7d') }}
                            </SelectItem>
                            <SelectItem value="30d">
                                {{ $t('radio.analytics.timeframe_30d') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Refresh Button -->
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="isRefreshing"
                        @click="refreshData"
                    >
                        <RefreshCw
                            class="mr-2 size-4"
                            :class="{ 'animate-spin': isRefreshing }"
                        />
                        {{ $t('radio.analytics.refresh') }}
                    </Button>

                    <!-- Export CSV Button -->
                    <Button
                        variant="default"
                        size="sm"
                        @click="handleExportCsv"
                    >
                        <Download class="mr-2 size-4" />
                        {{ $t('radio.analytics.export_csv') }}
                    </Button>
                </div>
            </template>
        </AdminPageHeader>

        <!-- Metric KPI Cards Overview -->
        <AnalyticsOverview :metrics="props.metrics" />

        <!-- Peak Listening Hours Distribution Card -->
        <HourlyDistributionCard
            v-if="props.hourlyDistribution"
            :data="props.hourlyDistribution"
        />

        <!-- Smart Metadata Classification Breakdown Card -->
        <ContentClassificationCard
            :breakdown="props.contentBreakdown"
            @select="openClassificationModal"
        />

        <!-- Classification Inspector Modal -->
        <ClassificationDetailModal
            :is-open="isClassificationModalOpen"
            :content-type="selectedClassificationType"
            @close="isClassificationModalOpen = false"
            @updated="handleClassificationUpdated"
        />

        <!-- Listener Trends Chart Card -->
        <ListenersTrendChart :data="props.listenersTrend" />

        <!-- Top Songs, Top Artists & Top Genres Grid -->
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <TopSongsCard :songs="props.topSongs" />
            <TopArtistsCard :artists="props.topArtists" />
            <TopGenresCard :genres="props.topGenres" />
        </div>

        <!-- Geographic Station & Listener Distribution Card -->
        <GeographicDistributionCard
            v-if="props.geographicBreakdown"
            :breakdown="props.geographicBreakdown"
        />

        <!-- Station Breakdown Table Card -->
        <StationBreakdownTable :stations="props.stationBreakdown" />
    </div>
</template>
