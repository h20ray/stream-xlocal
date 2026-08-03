<script setup lang="ts">
import { Radio } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface StationBreakdown {
    id: number;
    name: string;
    health_status: 'healthy' | 'warning' | 'offline';
    total_plays: number;
    peak_listeners: number;
    current_listeners: number;
}

const props = defineProps<{
    stations: StationBreakdown[];
}>();

function statusVariant(
    status: string,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (status) {
        case 'healthy':
            return 'default';
        case 'warning':
            return 'secondary';
        case 'offline':
            return 'destructive';
        default:
            return 'outline';
    }
}
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base font-semibold">
                <Radio class="size-4 text-primary" />
                {{ $t('radio.analytics.station_breakdown_title') }}
            </CardTitle>
            <CardDescription>
                {{ $t('radio.analytics.station_breakdown_subtitle') }}
            </CardDescription>
        </CardHeader>
        <CardContent>
            <template v-if="props.stations.length > 0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b border-border text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-2 py-3 font-medium">
                                    {{ $t('radio.analytics.station_name') }}
                                </th>
                                <th class="px-2 py-3 font-medium">
                                    {{ $t('radio.analytics.health_status') }}
                                </th>
                                <th class="px-2 py-3 text-right font-medium">
                                    {{ $t('radio.analytics.total_plays') }}
                                </th>
                                <th class="px-2 py-3 text-right font-medium">
                                    {{
                                        $t('radio.analytics.current_listeners')
                                    }}
                                </th>
                                <th class="px-2 py-3 text-right font-medium">
                                    {{ $t('radio.analytics.peak_listeners') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/40">
                            <tr
                                v-for="station in props.stations"
                                :key="station.id"
                                class="hover:bg-accent/20"
                            >
                                <td
                                    class="px-2 py-3 font-medium text-foreground"
                                >
                                    {{ station.name }}
                                </td>
                                <td class="px-2 py-3">
                                    <Badge
                                        :variant="
                                            statusVariant(station.health_status)
                                        "
                                        class="capitalize"
                                    >
                                        {{ station.health_status }}
                                    </Badge>
                                </td>
                                <td
                                    class="px-2 py-3 text-right font-mono text-muted-foreground"
                                >
                                    {{ station.total_plays.toLocaleString() }}
                                </td>
                                <td
                                    class="px-2 py-3 text-right font-mono text-muted-foreground"
                                >
                                    {{
                                        station.current_listeners.toLocaleString()
                                    }}
                                </td>
                                <td
                                    class="px-2 py-3 text-right font-mono font-medium text-muted-foreground"
                                >
                                    {{
                                        station.peak_listeners.toLocaleString()
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <template v-else>
                <div
                    class="flex h-32 flex-col items-center justify-center rounded-md border border-dashed border-border bg-muted/20"
                >
                    <p class="text-sm font-medium text-muted-foreground">
                        {{ $t('radio.analytics.no_stations_data') }}
                    </p>
                </div>
            </template>
        </CardContent>
    </Card>
</template>
