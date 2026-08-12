<script setup lang="ts">
import { Flame, Headphones, Zap } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import LevelProgressCard from './LevelProgressCard.vue';
import type { Rewards, Stats } from './types';

defineProps<{
    rewards: Rewards;
    stats: Stats;
}>();

const { t } = useI18n();

function formatDuration(seconds: number): string {
    const hrs = Math.floor(seconds / 3600);
    const mins = Math.floor((seconds % 3600) / 60);

    if (hrs > 0) {
        return `${hrs}${t('rewards.hub.h_short')} ${mins}${t('rewards.hub.m_short')}`;
    }

    return `${mins}${t('rewards.hub.m_short')}`;
}
</script>

<template>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <LevelProgressCard :rewards="rewards" />

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-2">
                <div class="flex items-center justify-between">
                    <CardDescription>
                        {{ $t('profile.stats.points') }}
                    </CardDescription>
                    <Zap class="size-5 text-amber-500" />
                </div>
                <CardTitle class="text-3xl font-bold text-amber-500">
                    {{ rewards.points.toLocaleString() }}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-xs font-medium text-muted-foreground">
                    {{ $t('profile.stats.points_hint') }}
                </p>
            </CardContent>
        </Card>

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-2">
                <div class="flex items-center justify-between">
                    <CardDescription>
                        {{ $t('profile.stats.listening_time') }}
                    </CardDescription>
                    <Headphones class="size-5 text-indigo-500" />
                </div>
                <CardTitle class="text-3xl font-bold text-foreground">
                    {{ formatDuration(stats.totalEligibleSeconds) }}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-xs font-medium text-muted-foreground">
                    {{
                        $t('rewards.hub.across_sessions', {
                            count: stats.totalSessions,
                        })
                    }}
                </p>
            </CardContent>
        </Card>

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-2">
                <div class="flex items-center justify-between">
                    <CardDescription>
                        {{ $t('profile.stats.streak') }}
                    </CardDescription>
                    <Flame class="size-5 animate-pulse text-rose-500" />
                </div>
                <CardTitle class="text-3xl font-bold text-rose-500">
                    {{
                        $t('rewards.hub.streak_days', {
                            count: stats.currentStreakDays,
                        })
                    }}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-xs font-medium text-muted-foreground">
                    {{ $t('profile.stats.streak_hint') }}
                </p>
            </CardContent>
        </Card>
    </div>
</template>
