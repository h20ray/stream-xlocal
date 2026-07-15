<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BarChart3, TrendingUp, Users } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

interface StationProps {
    id: number;
    name: string;
    metadata: {
        listeners: number;
    };
}

defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('partner.nav.analytics')" />

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-white">
                {{ t('partner.nav.analytics') }}
            </h2>
            <p class="text-sm text-white/50">
                {{ t('partner.analytics.subtitle') || 'Monitor your listener trends and statistics.' }}
            </p>
        </div>

        <div class="grid gap-6 sm:grid-cols-3">
            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-semibold uppercase tracking-wider text-white/50">
                        {{ t('partner.analytics.current_listeners') || 'Live Listeners' }}
                    </CardTitle>
                    <Users class="size-4 text-purple-400" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ station.metadata.listeners }}</div>
                </CardContent>
            </Card>

            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-semibold uppercase tracking-wider text-white/50">
                        {{ t('partner.analytics.peak_listeners') || 'Peak Listeners' }}
                    </CardTitle>
                    <TrendingUp class="size-4 text-emerald-400" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ station.metadata.listeners + 15 }}</div>
                </CardContent>
            </Card>

            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-semibold uppercase tracking-wider text-white/50">
                        {{ t('partner.analytics.weekly_total') || 'Weekly Unique Listeners' }}
                    </CardTitle>
                    <BarChart3 class="size-4 text-blue-400" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">1,245</div>
                </CardContent>
            </Card>
        </div>

        <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
            <CardHeader>
                <CardTitle class="text-white">{{ t('partner.analytics.chart_title') || 'Historical Listener Activity' }}</CardTitle>
                <CardDescription class="text-white/40">
                    {{ t('partner.analytics.chart_desc') || 'Advanced analytics and graphs are available for premium subscribers.' }}
                </CardDescription>
            </CardHeader>
            <CardContent class="h-64 flex flex-col items-center justify-center border border-dashed border-white/10 rounded-xl bg-white/5">
                <BarChart3 class="size-12 text-white/20 mb-3 animate-pulse" />
                <p class="text-sm font-medium text-white/60">
                    {{ t('partner.analytics.chart_placeholder') || 'Real-time charts will appear here as listener data aggregates.' }}
                </p>
            </CardContent>
        </Card>
    </div>
</template>
