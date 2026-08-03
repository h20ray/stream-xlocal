<script setup lang="ts">
import { Loader2, RefreshCw, ShieldAlert } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

defineProps<{
    station: any;
    isProbing: boolean;
    isSyncing: boolean;
    isLoadingLogs: boolean;
    logs: any[];
    isMounted: boolean;
    formatDateTime: (iso: string) => string;
}>();

const emit = defineEmits<{
    (e: 'triggerHealthProbe'): void;
    (e: 'triggerMetadataSync'): void;
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader
                class="flex flex-row items-center justify-between border-b border-border"
            >
                <div>
                    <CardTitle>{{
                        $t('radio.stations.logs_live_probe_state')
                    }}</CardTitle>
                    <CardDescription>{{
                        $t('radio.stations.logs_live_probe_state_desc')
                    }}</CardDescription>
                </div>
                <div class="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="flex items-center gap-2"
                        :disabled="isProbing"
                        @click="emit('triggerHealthProbe')"
                    >
                        <Loader2 v-if="isProbing" class="size-4 animate-spin" />
                        <ShieldAlert v-else class="size-4" />
                        <span>{{ $t('radio.stations.run_probe') }}</span>
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="flex items-center gap-2"
                        :disabled="isSyncing"
                        @click="emit('triggerMetadataSync')"
                    >
                        <Loader2 v-if="isSyncing" class="size-4 animate-spin" />
                        <RefreshCw v-else class="size-4" />
                        <span>{{ $t('radio.stations.force_sync') }}</span>
                    </Button>
                </div>
            </CardHeader>
            <CardContent class="space-y-6">
                <div class="grid grid-cols-3 gap-4">
                    <div class="rounded-lg border bg-muted/20 p-3 text-center">
                        <span
                            class="block text-xs font-semibold text-muted-foreground uppercase"
                            >{{ $t('radio.monitoring.status') }}</span
                        >
                        <span
                            class="mt-1 inline-block text-base font-bold capitalize"
                            :class="{
                                'text-green-500':
                                    station?.data?.health_status === 'healthy',
                                'text-yellow-500':
                                    station?.data?.health_status === 'warning',
                                'text-red-500':
                                    station?.data?.health_status === 'offline',
                            }"
                        >
                            {{ station?.data?.health_status || 'unknown' }}
                        </span>
                    </div>
                    <div class="rounded-lg border bg-muted/20 p-3 text-center">
                        <span
                            class="block text-xs font-semibold text-muted-foreground uppercase"
                            >{{ $t('radio.stations.last_probe') }}</span
                        >
                        <span
                            class="mt-2 inline-block font-mono text-xs font-medium"
                        >
                            <span
                                v-if="
                                    isMounted &&
                                    station?.data?.last_health_check
                                "
                            >
                                {{
                                    formatDateTime(
                                        station?.data?.last_health_check,
                                    )
                                }}
                            </span>
                            <span v-else>{{
                                station?.data?.last_health_check
                                    ? '...'
                                    : $t('radio.stations.never')
                            }}</span>
                        </span>
                    </div>
                    <div class="rounded-lg border bg-muted/20 p-3 text-center">
                        <span
                            class="block text-xs font-semibold text-muted-foreground uppercase"
                            >{{ $t('radio.stations.last_sync') }}</span
                        >
                        <span
                            class="mt-2 inline-block font-mono text-xs font-medium"
                        >
                            <span
                                v-if="
                                    isMounted &&
                                    station?.data?.last_metadata_sync
                                "
                            >
                                {{
                                    formatDateTime(
                                        station?.data?.last_metadata_sync,
                                    )
                                }}
                            </span>
                            <span v-else>{{
                                station?.data?.last_metadata_sync
                                    ? '...'
                                    : $t('radio.stations.never')
                            }}</span>
                        </span>
                    </div>
                </div>

                <div class="space-y-2">
                    <h4 class="text-sm font-semibold text-foreground">
                        {{ $t('radio.monitoring.history') }}
                    </h4>
                    <div v-if="isLoadingLogs" class="flex justify-center py-6">
                        <Loader2 class="size-6 animate-spin text-primary" />
                    </div>
                    <div
                        v-else-if="logs.length === 0"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        {{ $t('radio.monitoring.no_logs') }}
                    </div>
                    <div v-else class="overflow-x-auto rounded-lg border">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead
                                class="border-b bg-muted font-semibold text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="px-4 py-2">
                                        {{ $t('radio.monitoring.time') }}
                                    </th>
                                    <th class="px-4 py-2">
                                        {{
                                            $t('radio.monitoring.health_score')
                                        }}
                                    </th>
                                    <th class="px-4 py-2">
                                        {{
                                            $t('radio.monitoring.stream_status')
                                        }}
                                    </th>
                                    <th class="px-4 py-2">
                                        {{ $t('radio.monitoring.api_status') }}
                                    </th>
                                    <th class="px-4 py-2">
                                        {{ $t('radio.monitoring.message') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y text-foreground">
                                <tr v-for="log in logs" :key="log.id">
                                    <td
                                        class="px-4 py-2 font-mono whitespace-nowrap"
                                    >
                                        <span v-if="isMounted">{{
                                            formatDateTime(log.checked_at)
                                        }}</span>
                                        <span v-else>...</span>
                                    </td>
                                    <td class="px-4 py-2 font-semibold">
                                        <span
                                            class="rounded px-1.5 py-0.5"
                                            :class="{
                                                'bg-green-500/10 text-green-500':
                                                    log.health_score >= 80,
                                                'bg-yellow-500/10 text-yellow-500':
                                                    log.health_score < 80 &&
                                                    log.health_score >= 40,
                                                'bg-red-500/10 text-red-500':
                                                    log.health_score < 40,
                                            }"
                                        >
                                            {{ log.health_score }}/100
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 font-medium">
                                        <span
                                            :class="
                                                log.is_stream_up
                                                    ? 'text-green-500'
                                                    : 'text-red-500'
                                            "
                                        >
                                            {{
                                                log.is_stream_up
                                                    ? $t('radio.stations.up')
                                                    : $t('radio.stations.down')
                                            }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 font-medium">
                                        <span
                                            :class="
                                                log.is_api_up
                                                    ? 'text-green-500'
                                                    : 'text-red-500'
                                            "
                                        >
                                            {{
                                                log.is_api_up
                                                    ? $t('radio.stations.up')
                                                    : $t('radio.stations.down')
                                            }}
                                        </span>
                                    </td>
                                    <td
                                        class="max-w-xs truncate px-4 py-2 text-muted-foreground"
                                        :title="log.message"
                                    >
                                        {{ log.message || '-' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
