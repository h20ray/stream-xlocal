<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ExternalLink,
    Info,
    Loader2,
    RefreshCw,
    ShieldCheck,
} from '@lucide/vue';
import StationFrequencyBadge from '@/components/StationFrequencyBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useDateFormatter } from '@/composables/useDateFormatter';
import { getPublicStationUrl } from '@/lib/stationUrl';
import { index as radioStationsIndex } from '@/routes/admin/radio/stations';
import type { StationData } from '../composables/useStationForm';

defineProps<{
    station: StationData;
    formattedProvider: string;
    siteSettings: Record<string, any>;
    isCheckingHealth: boolean;
    isRefreshingMetadata: boolean;
    backUrl?: string;
}>();

const emit = defineEmits<{
    (e: 'check-health'): void;
    (e: 'refresh-metadata'): void;
}>();

const { formatDateTime } = useDateFormatter();
</script>

<template>
    <div class="space-y-4">
        <!-- Breadcrumb / Back Link -->
        <div class="flex items-center justify-between">
            <Link
                :href="backUrl || radioStationsIndex.url()"
                class="inline-flex items-center gap-2 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <ArrowLeft class="size-3.5" />
                {{ $t('radio.stations.back_to_list') }}
            </Link>

            <div class="flex items-center gap-2">
                <!-- Health Check Button -->
                <Button
                    size="sm"
                    variant="outline"
                    class="h-8 gap-1.5 text-xs shadow-xs"
                    :disabled="isCheckingHealth"
                    @click="emit('check-health')"
                >
                    <Loader2
                        v-if="isCheckingHealth"
                        class="size-3.5 animate-spin"
                    />
                    <ShieldCheck v-else class="size-3.5 text-emerald-500" />
                    {{ $t('radio.stations.check_health') }}
                </Button>

                <!-- Refresh Metadata Button -->
                <Button
                    size="sm"
                    variant="outline"
                    class="h-8 gap-1.5 text-xs shadow-xs"
                    :disabled="isRefreshingMetadata"
                    @click="emit('refresh-metadata')"
                >
                    <Loader2
                        v-if="isRefreshingMetadata"
                        class="size-3.5 animate-spin"
                    />
                    <RefreshCw v-else class="size-3.5 text-blue-500" />
                    {{ $t('radio.stations.refresh_metadata') }}
                </Button>

                <!-- Public Station Link -->
                <a
                    :href="getPublicStationUrl(station)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-border bg-card px-3 text-xs font-medium text-foreground transition-colors hover:bg-accent"
                >
                    <ExternalLink class="size-3.5 text-primary" />
                    <span>{{ $t('radio.stations.view_public') }}</span>
                </a>
            </div>
        </div>

        <!-- Title & Status Header -->
        <div
            class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <div class="flex items-center gap-2.5">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        {{ station.name }}
                    </h1>
                    <Badge
                        :variant="
                            station.status === 'published'
                                ? 'default'
                                : 'secondary'
                        "
                        class="text-xs uppercase"
                    >
                        {{ station.status }}
                    </Badge>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    <StationFrequencyBadge
                        v-if="station.frequency"
                        :frequency="station.frequency"
                    />
                    <span
                        class="inline-flex items-center rounded-md border border-border/50 bg-muted/60 px-2 py-0.5 text-xs font-medium text-muted-foreground"
                    >
                        {{ station.slug }}
                    </span>
                    <span
                        v-if="formattedProvider"
                        class="inline-flex items-center rounded-md border border-border/50 bg-muted/60 px-2 py-0.5 text-xs font-medium text-muted-foreground"
                    >
                        {{ formattedProvider }}
                    </span>
                    <span
                        v-if="station.city || station.country"
                        class="inline-flex items-center rounded-md border border-border/50 bg-muted/60 px-2 py-0.5 text-xs font-medium text-muted-foreground"
                    >
                        {{
                            [station.city, station.country]
                                .filter(Boolean)
                                .join(', ')
                        }}
                    </span>
                </div>
            </div>

            <!-- Health / Metadata Timestamps -->
            <div class="flex items-center gap-4 text-xs text-muted-foreground">
                <Tooltip v-if="station.last_health_check">
                    <TooltipTrigger as-child>
                        <div class="flex cursor-help items-center gap-1.5">
                            <span
                                class="size-2 rounded-full"
                                :class="{
                                    'bg-emerald-500':
                                        station.health_status === 'healthy' ||
                                        station.health_status === 'online',
                                    'bg-amber-500':
                                        station.health_status === 'warning',
                                    'bg-rose-500':
                                        station.health_status === 'offline' ||
                                        station.health_status === 'error',
                                    'bg-muted-foreground/40':
                                        !station.health_status ||
                                        station.health_status === 'unknown',
                                }"
                            ></span>
                            <span
                                >Health:
                                {{
                                    formatDateTime(station.last_health_check)
                                }}</span
                            >
                        </div>
                    </TooltipTrigger>
                    <TooltipContent>
                        Status: {{ station.health_status || 'unknown' }}
                    </TooltipContent>
                </Tooltip>

                <Tooltip v-if="station.last_metadata_sync">
                    <TooltipTrigger as-child>
                        <div class="flex cursor-help items-center gap-1.5">
                            <Info class="size-3.5 text-primary" />
                            <span
                                >Sync:
                                {{
                                    formatDateTime(station.last_metadata_sync)
                                }}</span
                            >
                        </div>
                    </TooltipTrigger>
                    <TooltipContent>
                        Last metadata sync timestamp
                    </TooltipContent>
                </Tooltip>
            </div>
        </div>
    </div>
</template>
