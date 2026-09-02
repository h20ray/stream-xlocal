<script setup lang="ts">
import { Users, Flame, Trophy, TrendingUp } from '@lucide/vue';
import { computed } from 'vue';
import {
    Card,
    CardHeader,
    CardTitle,
    CardDescription,
    CardContent,
} from '@/components/ui/card';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';

const props = defineProps<{
    stats: Record<string, any>;
}>();

const stageCounts = computed(() => props.stats.stage_distribution || {});
const topStreaks = computed(() => props.stats.top_streaks || []);
</script>

<template>
    <div class="space-y-6">
        <!-- Sanctuary Pulse Metric Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('xpet.admin.overview.total_companions') }}
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-xl bg-primary/15 text-primary"
                    >
                        <Users class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-foreground">
                        {{ stats.total_pets || 0 }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.overview.registered_listeners') }}
                    </p>
                </CardContent>
            </Card>

            <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('xpet.admin.overview.active_streaks') }}
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-xl bg-amber-500/15 text-amber-500"
                    >
                        <Flame class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-foreground">
                        {{ stats.active_streaks || 0 }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.overview.listening_today') }}
                    </p>
                </CardContent>
            </Card>

            <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('xpet.admin.overview.avg_streak') }}
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-500"
                    >
                        <TrendingUp class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-foreground">
                        {{ stats.avg_streak || 0 }}
                        <span class="text-xs font-bold text-muted-foreground"
                            >days</span
                        >
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.overview.listener_loyalty') }}
                    </p>
                </CardContent>
            </Card>

            <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('xpet.admin.overview.avg_level') }}
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-xl bg-indigo-500/15 text-indigo-500"
                    >
                        <Trophy class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-foreground">
                        Lv. {{ stats.avg_level || 1 }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.overview.sonic_progression') }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Evolution Stage Distribution -->
            <Card
                class="rounded-3xl border-border bg-card/60 shadow-xs lg:col-span-6"
            >
                <CardHeader>
                    <CardTitle class="text-sm font-extrabold text-foreground">
                        {{ $t('xpet.admin.overview.stage_distribution') }}
                    </CardTitle>
                    <CardDescription class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.overview.stage_distribution_desc') }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="(count, stage) in stageCounts"
                        :key="stage"
                        class="flex items-center justify-between rounded-2xl border border-border/60 bg-muted/20 p-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="size-3 rounded-full"
                                :style="{
                                    backgroundColor:
                                        QUALITY_COLORS[
                                            String(stage).toLowerCase()
                                        ] || '#0D9488',
                                }"
                            />
                            <span
                                class="text-xs font-black text-foreground capitalize"
                            >
                                {{ stage }}
                            </span>
                        </div>
                        <span
                            class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-bold text-foreground"
                        >
                            {{ count }}
                        </span>
                    </div>
                </CardContent>
            </Card>

            <!-- Top Streaks Leaderboard -->
            <Card
                class="rounded-3xl border-border bg-card/60 shadow-xs lg:col-span-6"
            >
                <CardHeader>
                    <CardTitle class="text-sm font-extrabold text-foreground">
                        {{ $t('xpet.admin.overview.top_streaks') }}
                    </CardTitle>
                    <CardDescription class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.overview.top_streaks_desc') }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-2.5">
                    <div
                        v-for="(listener, idx) in topStreaks"
                        :key="listener.id"
                        class="flex items-center justify-between rounded-2xl border border-border/60 bg-muted/20 p-3"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex size-6 items-center justify-center rounded-full bg-primary/20 text-xs font-black text-primary"
                            >
                                #{{ idx + 1 }}
                            </span>
                            <div>
                                <div
                                    class="text-xs font-extrabold text-foreground"
                                >
                                    {{ listener.user_name }}
                                </div>
                                <div class="text-[11px] text-muted-foreground">
                                    {{ listener.pet_name }} (Lv.
                                    {{ listener.level }})
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-1.5 rounded-xl bg-amber-500/15 px-2.5 py-1 text-xs font-black text-amber-500"
                        >
                            <Flame class="size-3.5" />
                            <span>{{ listener.current_streak }}d</span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
