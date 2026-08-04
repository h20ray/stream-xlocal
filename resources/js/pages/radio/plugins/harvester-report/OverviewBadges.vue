<script setup lang="ts">
import { AlertTriangle, CheckCircle2, Clock } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';

defineProps<{
    overview: {
        total_harvests: number;
        unique_tracks: number;
        monitored_stations_count: number;
        total_published_stations: number;
        last_run_at: string | null;
        cron_status: string;
    };
}>();
</script>

<template>
    <div class="grid grid-cols-2 gap-3 pt-4 sm:grid-cols-4">
        <div
            class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
        >
            <p class="truncate text-[11px] font-medium text-muted-foreground">
                {{ $t('radio.plugins.auto_probe.total_harvests') }}
            </p>
            <p class="mt-0.5 truncate text-lg font-bold text-foreground">
                {{ overview.total_harvests.toLocaleString() }}
            </p>
        </div>

        <div
            class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
        >
            <p class="truncate text-[11px] font-medium text-muted-foreground">
                {{ $t('radio.plugins.auto_probe.unique_tracks') }}
            </p>
            <p class="mt-0.5 truncate text-lg font-bold text-foreground">
                {{ overview.unique_tracks.toLocaleString() }}
            </p>
        </div>

        <div
            class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
        >
            <p class="truncate text-[11px] font-medium text-muted-foreground">
                {{ $t('radio.plugins.auto_probe.monitored_stations') }}
            </p>
            <p class="mt-0.5 truncate text-lg font-bold text-foreground">
                {{ overview.monitored_stations_count }} /
                {{ overview.total_published_stations }}
            </p>
        </div>

        <div
            class="min-w-0 overflow-hidden rounded-lg border border-border bg-muted/30 p-3"
        >
            <p class="truncate text-[11px] font-medium text-muted-foreground">
                {{ $t('radio.plugins.auto_probe.cron_status') }}
            </p>
            <div class="mt-1 flex min-w-0 items-center">
                <Badge
                    v-if="overview.cron_status === 'healthy'"
                    variant="outline"
                    class="inline-flex max-w-full items-center gap-1 border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[10px] text-emerald-500"
                >
                    <CheckCircle2 class="size-3 shrink-0" />
                    <span class="truncate">{{
                        $t('radio.plugins.auto_probe.cron_healthy_short')
                    }}</span>
                </Badge>
                <Badge
                    v-else-if="overview.cron_status === 'warning'"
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
</template>
