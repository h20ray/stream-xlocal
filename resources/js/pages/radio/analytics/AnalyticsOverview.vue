<script setup lang="ts">
import { Disc3, Music2, Users, Zap } from '@lucide/vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

interface Metrics {
    total_plays: number;
    unique_songs: number;
    peak_listeners: number;
    avg_listeners: number;
}

const props = defineProps<{
    metrics: Metrics;
}>();
</script>

<template>
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <!-- Total Plays -->
        <Card class="border-border bg-card">
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium text-muted-foreground">
                    {{ $t('radio.analytics.total_plays') }}
                </CardTitle>
                <div class="rounded-md bg-primary/10 p-2 text-primary">
                    <Disc3 class="size-4" />
                </div>
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.metrics.total_plays.toLocaleString() }}
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.analytics.total_plays_desc') }}
                </p>
            </CardContent>
        </Card>

        <!-- Peak Concurrent Listeners -->
        <Card class="border-border bg-card">
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium text-muted-foreground">
                    {{ $t('radio.analytics.peak_listeners') }}
                </CardTitle>
                <div class="rounded-md bg-primary/10 p-2 text-primary">
                    <Users class="size-4" />
                </div>
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.metrics.peak_listeners.toLocaleString() }}
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.analytics.peak_listeners_desc') }}
                </p>
            </CardContent>
        </Card>

        <!-- Average Listeners -->
        <Card class="border-border bg-card">
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium text-muted-foreground">
                    {{ $t('radio.analytics.avg_listeners') }}
                </CardTitle>
                <div class="rounded-md bg-primary/10 p-2 text-primary">
                    <Zap class="size-4" />
                </div>
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.metrics.avg_listeners.toLocaleString() }}
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.analytics.avg_listeners_desc') }}
                </p>
            </CardContent>
        </Card>

        <!-- Unique Tracks Played -->
        <Card class="border-border bg-card">
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium text-muted-foreground">
                    {{ $t('radio.analytics.unique_songs') }}
                </CardTitle>
                <div class="rounded-md bg-primary/10 p-2 text-primary">
                    <Music2 class="size-4" />
                </div>
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.metrics.unique_songs.toLocaleString() }}
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.analytics.unique_songs_desc') }}
                </p>
            </CardContent>
        </Card>
    </div>
</template>
