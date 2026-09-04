<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import BentoActivityLedger from '@/pages/dashboard/components/BentoActivityLedger.vue';
import BentoGoalsTargets from '@/pages/dashboard/components/BentoGoalsTargets.vue';
import BentoPerformanceGrowth from '@/pages/dashboard/components/BentoPerformanceGrowth.vue';
import BentoProductReach from '@/pages/dashboard/components/BentoProductReach.vue';
import BentoRealtimeUpdates from '@/pages/dashboard/components/BentoRealtimeUpdates.vue';
import BentoTargetedVisibility from '@/pages/dashboard/components/BentoTargetedVisibility.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

interface ActivityItem {
    id: string;
    initials: string;
    user_name: string;
    time_ago: string;
    badge: string;
    type: string;
}

defineProps<{
    rewardVisible: boolean;
    summary: {
        radio: {
            total_stations: number;
            online_stations: number;
            active_listeners: number;
            plays_24h: number;
            growth_pct: number | null;
            top_genres: Array<{
                id: number;
                name: string;
                slug: string;
                count: number;
            }>;
            live_stations: Array<{
                id: number;
                name: string;
                slug: string;
                status: string;
                listeners_count: number;
                artwork_url: string | null;
            }>;
        };
        banner: {
            total_banners: number;
            active_banners: number;
            total_clicks: number;
            clicks_7d: number;
            growth_pct: number | null;
        };
        gamification: {
            active_sessions: number;
            total_sessions: number;
            total_hours: number;
            total_points: number;
            total_xp: number;
            total_coins: number;
            active_users: number;
            monthly_xp_goal: number;
            current_month_xp: number;
            monthly_progress_pct: number;
            growth_pct: number | null;
        };
        platform: {
            total_audience: number;
            growth_pct: number | null;
            distribution: {
                radio: number;
                banner: number;
                reward: number;
            };
        };
        activity_streams: {
            row_one: ActivityItem[];
            row_two: ActivityItem[];
        };
    };
}>();

const { t } = useI18n();
const isRefreshing = ref(false);

const handleRefresh = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['summary'],
        data: { refresh: 1 },
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <div class="space-y-6 p-6">
        <!-- Top Unified Header & Actions -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        {{ t('dashboard.title') }}
                    </h1>
                    <Badge
                        variant="outline"
                        class="gap-1.5 border-border/60 bg-background/40"
                    >
                        <span
                            class="size-1.5 rounded-full bg-muted-foreground/50"
                        />
                        {{ t('dashboard.overview_badge') }}
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ t('dashboard.quick_summary_subtitle') }}
                </p>
            </div>

            <!-- Top Right Action -->
            <div class="flex items-center gap-2.5">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="isRefreshing"
                    class="h-9 gap-2 text-xs"
                    @click="handleRefresh"
                >
                    <RefreshCw
                        class="size-3.5"
                        :class="{ 'animate-spin': isRefreshing }"
                    />
                    <span>{{ t('dashboard.refresh') }}</span>
                </Button>
            </div>
        </div>

        <!-- Bento Grid 13 Mosaic Layout (3-Columns) -->
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            <!-- Column 1 -->
            <div class="flex flex-col gap-6">
                <BentoProductReach
                    :reward-visible="rewardVisible"
                    :platform="summary.platform"
                />
                <BentoTargetedVisibility :genres="summary.radio.top_genres" />
            </div>

            <!-- Column 2 -->
            <div class="flex flex-col gap-6">
                <template v-if="rewardVisible">
                    <BentoGoalsTargets :gamification="summary.gamification" />
                </template>
                <BentoPerformanceGrowth
                    :radio-plays="summary.radio.plays_24h"
                    :banner-clicks="summary.banner.total_clicks"
                    :reward-coins="summary.gamification.total_coins"
                    :reward-visible="rewardVisible"
                    :growth="{
                        total_pct: summary.platform.growth_pct,
                        radio_pct: summary.radio.growth_pct,
                        banner_pct: summary.banner.growth_pct,
                        reward_pct: summary.gamification.growth_pct,
                    }"
                />
            </div>

            <!-- Column 3 -->
            <div class="flex flex-col gap-6 md:max-xl:col-span-2">
                <BentoRealtimeUpdates
                    :reach="summary.platform.total_audience"
                    :online-stations="summary.radio.online_stations"
                    :active-listeners="summary.radio.active_listeners"
                    :live-stations="summary.radio.live_stations"
                />
                <template v-if="rewardVisible">
                    <BentoActivityLedger
                        :stream-one="summary.activity_streams.row_one"
                        :stream-two="summary.activity_streams.row_two"
                    />
                </template>
            </div>
        </div>
    </div>
</template>
