<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BarChart3, Gem, Lock, TrendingUp, Users } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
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
    is_premium?: boolean;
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
                {{
                    t('partner.analytics.subtitle') ||
                    'Monitor your listener trends and statistics.'
                }}
            </p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-white/50 uppercase"
                    >
                        {{
                            t('partner.analytics.current_listeners') ||
                            'Live Listeners'
                        }}
                    </CardTitle>
                    <Users class="size-4 text-purple-400" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ station.metadata.listeners }}
                    </div>
                </CardContent>
            </Card>

            <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-white/50 uppercase"
                    >
                        {{
                            t('partner.analytics.peak_listeners') ||
                            'Peak Listeners'
                        }}
                    </CardTitle>
                    <TrendingUp class="size-4 text-emerald-400" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ station.metadata.listeners + 15 }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="relative">
            <!-- Glassmorphism Blur lock overlay -->
            <div
                v-if="!station.is_premium"
                class="absolute inset-0 z-10 flex flex-col items-center justify-center rounded-xl border border-white/10 bg-black/60 p-6 text-center backdrop-blur-md"
            >
                <div
                    class="mb-4 flex size-12 animate-bounce items-center justify-center rounded-full border border-purple-500/30 bg-purple-500/10"
                >
                    <Lock class="size-6 text-purple-400" />
                </div>
                <h3 class="mb-2 text-lg font-bold text-white">
                    {{
                        t('partner.analytics.premium_locked_title') ||
                        'Premium Feature'
                    }}
                </h3>
                <p class="mb-6 max-w-sm text-sm leading-relaxed text-white/60">
                    {{
                        t('partner.analytics.premium_locked_desc') ||
                        'Advanced analytics, historical data, and listener charts are exclusive to premium stations.'
                    }}
                </p>
                <Button
                    class="gap-2 bg-purple-600 font-medium text-white hover:bg-purple-700"
                >
                    <Gem class="size-4" />
                    {{
                        t('partner.analytics.upgrade_btn') ||
                        'Upgrade to Premium'
                    }}
                </Button>
            </div>

            <!-- Lockable content -->
            <div
                :class="{
                    'pointer-events-none opacity-15 select-none':
                        !station.is_premium,
                }"
                class="space-y-6"
            >
                <Card
                    class="border-white/5 bg-white/5 text-white backdrop-blur-md"
                >
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle
                            class="text-xs font-semibold tracking-wider text-white/50 uppercase"
                        >
                            {{
                                t('partner.analytics.weekly_total') ||
                                'Weekly Unique Listeners'
                            }}
                        </CardTitle>
                        <BarChart3 class="size-4 text-blue-400" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">1,245</div>
                    </CardContent>
                </Card>

                <Card
                    class="border-white/5 bg-white/5 text-white backdrop-blur-md"
                >
                    <CardHeader>
                        <CardTitle class="text-white">{{
                            t('partner.analytics.chart_title') ||
                            'Historical Activity'
                        }}</CardTitle>
                        <CardDescription class="text-white/40">
                            {{
                                t('partner.analytics.chart_desc') ||
                                'Historical stream performance and listener trends.'
                            }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent
                        class="flex h-64 flex-col items-center justify-center rounded-xl border border-dashed border-white/10 bg-white/5"
                    >
                        <BarChart3
                            class="mb-3 size-12 animate-pulse text-white/20"
                        />
                        <p class="text-sm font-medium text-white/60">
                            {{
                                t('partner.analytics.chart_placeholder') ||
                                'Data will render dynamically as users connect.'
                            }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
