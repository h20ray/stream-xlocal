<script setup lang="ts">
import { AlertTriangle, Radio, RefreshCw } from '@lucide/vue';
import { toRef } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';
import OverviewBadges from './harvester-report/OverviewBadges.vue';
import RecentLogsTable from './harvester-report/RecentLogsTable.vue';
import StationsTable from './harvester-report/StationsTable.vue';
import { useHarvesterReport } from './harvester-report/useHarvesterReport';

const props = defineProps<{
    isOpen: boolean;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const isOpenRef = toRef(props, 'isOpen');

const {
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
} = useHarvesterReport(isOpenRef);

function onModalClose(val: boolean): void {
    if (!val) {
        emit('close');
    }
}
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
                <OverviewBadges
                    v-if="reportData"
                    :overview="reportData.overview"
                />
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
                    <StationsTable
                        v-if="activeTab === 'stations'"
                        :stations="reportData.stations"
                        :format-date="formatDate"
                    />

                    <!-- TAB 2: RECENT HARVEST LOGS FEED -->
                    <RecentLogsTable
                        v-else
                        v-model:search-query="searchQuery"
                        :recent-logs="reportData.recent_logs"
                        :stations="reportData.stations"
                        :selected-station-filter="selectedStationFilter"
                        :current-page="currentPage"
                        :loading="loading"
                        :format-time="formatTime"
                        @search-input="onSearchInput"
                        @station-filter-change="onStationFilterChange"
                        @change-page="changePage"
                    />
                </template>
            </div>
        </DialogContent>
    </Dialog>
</template>
