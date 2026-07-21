<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Activity, Radio, Signal, Users } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface StationProps {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    status: string;
    visibility: string;
    health_status: string;
    logo_url: string | null;
    stream_url: string;
    custom_slug: string | null;
    metadata: {
        title: string;
        artist: string;
        listeners: number;
    };
}

defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('partner.overview.title')" />

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-white">
                {{ t('partner.overview.title') }}
            </h2>
            <p class="text-sm text-white/50">
                {{
                    t('partner.overview.subtitle') ||
                    'View real-time station metrics and performance.'
                }}
            </p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Listeners -->
            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-white/50 uppercase"
                    >
                        {{ t('partner.overview.listeners') }}
                    </CardTitle>
                    <Users class="size-4 text-purple-400" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ station.metadata.listeners }}
                    </div>
                    <p class="text-xs text-white/40">
                        {{
                            t('partner.overview.listeners_desc') ||
                            'Current active streams'
                        }}
                    </p>
                </CardContent>
            </Card>

            <!-- Health Status -->
            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-white/50 uppercase"
                    >
                        {{ t('partner.overview.health') }}
                    </CardTitle>
                    <Signal
                        class="size-4"
                        :class="
                            station.health_status === 'healthy'
                                ? 'text-emerald-400'
                                : 'text-amber-400'
                        "
                    />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold capitalize">
                        {{ station.health_status }}
                    </div>
                    <p class="text-xs text-white/40">
                        {{
                            t('partner.overview.health_desc') ||
                            'Live stream status'
                        }}
                    </p>
                </CardContent>
            </Card>

            <!-- Stream URL -->
            <Card
                class="border-white/5 bg-white/5 text-white backdrop-blur-md sm:col-span-2"
            >
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-white/50 uppercase"
                    >
                        {{ t('partner.overview.stream') || 'Stream URL' }}
                    </CardTitle>
                    <Radio class="size-4 text-blue-400" />
                </CardHeader>
                <CardContent>
                    <div class="truncate font-mono text-sm text-white/80">
                        {{ station.stream_url }}
                    </div>
                    <p class="text-xs text-white/40">
                        {{
                            t('partner.overview.stream_desc') ||
                            'Broadcast source URL'
                        }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            <!-- Now Playing details -->
            <Card
                class="border-white/5 bg-white/5 text-white backdrop-blur-md md:col-span-2"
            >
                <CardHeader>
                    <CardTitle class="text-white">{{
                        t('partner.overview.now_playing') ||
                        'Currently Broadcasting'
                    }}</CardTitle>
                    <CardDescription class="text-white/40">
                        {{
                            t('partner.overview.now_playing_desc') ||
                            'Metadata received from active stream'
                        }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex items-center gap-4">
                    <div
                        class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-white/10"
                    >
                        <Activity
                            class="size-6 animate-pulse text-purple-400"
                        />
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-lg font-semibold text-white">
                            {{ station.metadata.title || 'Offline' }}
                        </div>
                        <div class="truncate text-sm text-white/50">
                            {{
                                station.metadata.artist ||
                                'No metadata available'
                            }}
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Status card -->
            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader>
                    <CardTitle class="text-white">{{
                        t('partner.overview.station_info') || 'Station Details'
                    }}</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div
                        class="flex justify-between border-b border-white/5 pb-2 text-sm"
                    >
                        <span class="text-white/40">{{
                            t('partner.overview.status') || 'Status'
                        }}</span>
                        <span class="font-medium text-white capitalize">{{
                            station.status
                        }}</span>
                    </div>
                    <div
                        class="flex justify-between border-b border-white/5 pb-2 text-sm"
                    >
                        <span class="text-white/40">{{
                            t('partner.overview.visibility') || 'Visibility'
                        }}</span>
                        <span class="font-medium text-white capitalize">{{
                            station.visibility
                        }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-white/40">{{
                            t('partner.overview.custom_url') || 'Custom Slug'
                        }}</span>
                        <span class="font-mono text-purple-400">{{
                            station.custom_slug || '-'
                        }}</span>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
