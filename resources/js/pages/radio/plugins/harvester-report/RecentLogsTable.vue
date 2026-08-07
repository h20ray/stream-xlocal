<script setup lang="ts">
import { Music, Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { LogEntry, StationOverview } from './useHarvesterReport';

defineProps<{
    recentLogs: {
        data: LogEntry[];
        current_page: number;
        last_page: number;
        total: number;
    };
    stations: StationOverview[];
    searchQuery: string;
    selectedStationFilter: string;
    currentPage: number;
    loading: boolean;
    formatTime: (value: string) => string;
}>();

const emit = defineEmits<{
    (e: 'update:searchQuery', val: string): void;
    (e: 'searchInput'): void;
    (e: 'stationFilterChange', val: string): void;
    (e: 'changePage', page: number): void;
}>();

function onInput(e: Event): void {
    const val = (e.target as HTMLInputElement).value;
    emit('update:searchQuery', val);
    emit('searchInput');
}

function onStationSelect(val: unknown): void {
    if (typeof val === 'string') {
        emit('stationFilterChange', val);
    }
}
</script>

<template>
    <div class="space-y-4">
        <!-- Filters Bar -->
        <div
            class="flex flex-col items-center justify-between gap-3 sm:flex-row"
        >
            <div class="relative w-full sm:w-72">
                <Search
                    class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                />
                <Input
                    :value="searchQuery"
                    :placeholder="
                        $t('radio.plugins.auto_probe.search_logs_placeholder')
                    "
                    class="h-9 pl-9 text-xs"
                    @input="onInput"
                />
            </div>

            <Select
                :model-value="selectedStationFilter"
                @update:model-value="onStationSelect"
            >
                <SelectTrigger class="h-9 w-full text-xs sm:w-56">
                    <SelectValue
                        :placeholder="
                            $t('radio.plugins.auto_probe.all_stations')
                        "
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">{{
                        $t('radio.plugins.auto_probe.all_stations')
                    }}</SelectItem>
                    <SelectItem
                        v-for="st in stations"
                        :key="st.id"
                        :value="String(st.id)"
                    >
                        {{ st.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Logs Table -->
        <div class="overflow-hidden rounded-lg border border-border">
            <table class="w-full text-left text-xs">
                <thead
                    class="border-b border-border bg-muted/50 text-[10px] font-semibold text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="p-3">
                            {{ $t('radio.plugins.auto_probe.col_time') }}
                        </th>
                        <th class="p-3">
                            {{ $t('radio.plugins.auto_probe.col_station') }}
                        </th>
                        <th class="p-3">
                            {{ $t('radio.plugins.auto_probe.col_track') }}
                        </th>
                        <th class="p-3 text-right">
                            {{ $t('radio.plugins.auto_probe.col_listeners') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-if="recentLogs.data.length === 0">
                        <td
                            colspan="4"
                            class="p-6 text-center text-xs text-muted-foreground"
                        >
                            {{ $t('radio.plugins.auto_probe.no_logs_found') }}
                        </td>
                    </tr>
                    <tr
                        v-for="log in recentLogs.data"
                        :key="log.id"
                        class="hover:bg-muted/20"
                    >
                        <td
                            class="px-3 py-2.5 align-middle whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatTime(log.played_at) }}
                        </td>
                        <td class="px-3 py-2.5 align-middle font-medium">
                            <div class="flex items-center gap-1.5">
                                <span
                                    v-if="log.status"
                                    class="inline-flex shrink-0 items-center rounded-full px-1.5 py-0.5 text-[9px] font-bold tracking-wider uppercase"
                                    :class="{
                                        'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400':
                                            log.status === 'success',
                                        'bg-amber-500/10 text-amber-600 dark:text-amber-400':
                                            log.status === 'skipped',
                                        'bg-rose-500/10 text-rose-600 dark:text-rose-400':
                                            log.status === 'failed',
                                    }"
                                >
                                    {{ log.status }}
                                </span>
                                <span>{{
                                    log.station?.name ||
                                    $t(
                                        'radio.plugins.auto_probe.station_removed',
                                    )
                                }}</span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 align-middle">
                            <div class="flex items-center gap-2.5">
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
                                <div class="min-w-0 flex-1 py-0.5 leading-snug">
                                    <p
                                        class="truncate leading-snug font-semibold text-foreground"
                                        :title="log.title"
                                    >
                                        {{ log.title }}
                                    </p>
                                    <p
                                        class="truncate text-[11px] leading-snug text-muted-foreground"
                                        :title="log.message || log.artist"
                                    >
                                        {{ log.artist }}
                                        <span
                                            v-if="log.response_ms != null"
                                            class="opacity-75"
                                        >
                                            ({{ log.response_ms }}ms)
                                        </span>
                                    </p>
                                    <p
                                        v-if="
                                            log.message &&
                                            log.status !== 'success'
                                        "
                                        class="truncate text-[10px] text-amber-600 dark:text-amber-400"
                                        :title="log.message"
                                    >
                                        {{ log.message }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td
                            class="px-3 py-2.5 text-right align-middle font-medium"
                        >
                            {{ log.listeners_count.toLocaleString() }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div
            v-if="recentLogs.last_page > 1"
            class="flex items-center justify-between pt-2"
        >
            <span class="text-xs text-muted-foreground">
                {{
                    $t('radio.plugins.auto_probe.page_info', {
                        current: recentLogs.current_page,
                        total: recentLogs.last_page,
                    })
                }}
            </span>
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 text-xs"
                    :disabled="currentPage <= 1 || loading"
                    @click="emit('changePage', currentPage - 1)"
                >
                    {{ $t('radio.plugins.auto_probe.prev') }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 text-xs"
                    :disabled="currentPage >= recentLogs.last_page || loading"
                    @click="emit('changePage', currentPage + 1)"
                >
                    {{ $t('radio.plugins.auto_probe.next') }}
                </Button>
            </div>
        </div>
    </div>
</template>
