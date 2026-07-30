<script setup lang="ts">
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';

defineProps<{
    form: any;
    station: any;
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader>
                <CardTitle>{{ $t('radio.stations.metadata_sync') }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.metadata_sync_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="divide-y divide-border">
                <div class="flex items-center justify-between py-4">
                    <div>
                        <label class="text-sm font-semibold text-foreground">{{
                            $t('radio.stations.realtime_metadata')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.realtime_metadata_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_metadata"
                        :key="form.supports_metadata ? 'enabled' : 'disabled'"
                    />
                </div>

                <div class="flex items-center justify-between py-4">
                    <div>
                        <label class="text-sm font-semibold text-foreground">{{
                            $t('radio.stations.history_tracking')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.history_tracking_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_history"
                        :key="form.supports_history ? 'enabled' : 'disabled'"
                    />
                </div>

                <div class="flex items-center justify-between py-4">
                    <div>
                        <label class="text-sm font-semibold text-foreground">{{
                            $t('radio.stations.listeners_count_sync')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.listeners_count_sync_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_listeners"
                        :key="form.supports_listeners ? 'enabled' : 'disabled'"
                    />
                </div>
            </CardContent>
        </Card>

        <!-- Live Metadata View -->
        <Card class="border-border bg-card">
            <CardHeader>
                <CardTitle>{{
                    $t('radio.stations.live_now_playing')
                }}</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-lg border bg-muted/10 p-4">
                        <span
                            class="block text-xs font-semibold uppercase text-muted-foreground"
                            >{{ $t('radio.stations.title_field') }}</span
                        >
                        <span class="mt-1 block text-lg font-bold">{{
                            station.data.metadata?.title ||
                            $t('radio.stations.offline')
                        }}</span>
                    </div>
                    <div class="rounded-lg border bg-muted/10 p-4">
                        <span
                            class="block text-xs font-semibold uppercase text-muted-foreground"
                            >{{ $t('radio.stations.artist_field') }}</span
                        >
                        <span class="mt-1 block text-lg font-bold">{{
                            station.data.metadata?.artist ||
                            $t('radio.stations.offline')
                        }}</span>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
