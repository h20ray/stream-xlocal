<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3';
import { Flame, Headphones, History, Sparkles, Star, Zap } from '@lucide/vue';
import { onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AdminTablePagination from '@/components/AdminTablePagination.vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDuration } from '@/lib/duration';
import CardCoins from '@/pages/front/rewards/CardCoins.vue';

type HistoryItem = {
    id: string;
    type: string;
    amount: number;
    currency: string;
    source: string;
    created_at: string;
};

type RewardsHubProps = {
    rewards: {
        points: number;
        xp: number;
        coins: number;
        todayListeningCoins: number;
        maxDailyListeningCoins: number;
        isHappyHour: boolean;
        happyHourMultiplier: number;
        level: number;
        currentLevelXP: number;
        nextLevelXP: number;
        progress: number;
        totalEligibleSeconds: number;
        totalSessions: number;
        currentStreakDays: number;
    };
    history: {
        data: HistoryItem[];
        links: any[];
    };
};

const props = defineProps<RewardsHubProps>();
const { t, te } = useI18n();

const isPointsUpdated = ref(false);
const isXpUpdated = ref(false);
const isCoinsUpdated = ref(false);
let pointsResetTimer: ReturnType<typeof setTimeout> | null = null;
let xpResetTimer: ReturnType<typeof setTimeout> | null = null;
let coinsResetTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.rewards.points,
    (newVal, oldVal) => {
        if (oldVal !== undefined && newVal > oldVal) {
            isPointsUpdated.value = true;

            if (pointsResetTimer) {
                clearTimeout(pointsResetTimer);
            }

            pointsResetTimer = setTimeout(() => {
                isPointsUpdated.value = false;
                pointsResetTimer = null;
            }, 1200);
        }
    },
);

watch(
    () => props.rewards.xp,
    (newVal, oldVal) => {
        if (oldVal !== undefined && newVal > oldVal) {
            isXpUpdated.value = true;

            if (xpResetTimer) {
                clearTimeout(xpResetTimer);
            }

            xpResetTimer = setTimeout(() => {
                isXpUpdated.value = false;
                xpResetTimer = null;
            }, 1200);
        }
    },
);

watch(
    () => props.rewards.coins,
    (newVal, oldVal) => {
        if (oldVal !== undefined && newVal > oldVal) {
            isCoinsUpdated.value = true;

            if (coinsResetTimer) {
                clearTimeout(coinsResetTimer);
            }

            coinsResetTimer = setTimeout(() => {
                isCoinsUpdated.value = false;
                coinsResetTimer = null;
            }, 1200);
        }
    },
);

onUnmounted(() => {
    if (pointsResetTimer) {
        clearTimeout(pointsResetTimer);
    }

    if (xpResetTimer) {
        clearTimeout(xpResetTimer);
    }

    if (coinsResetTimer) {
        clearTimeout(coinsResetTimer);
    }
});

// Inertia v3 native polling: automatically pauses when tab is hidden, cancels on unmount, and avoids request piling
usePoll(15000, {
    only: ['rewards', 'history'],
});

function getActivityLabel(type: string): string {
    const translationKey = `rewards.hub.activity_${type}`;

    return te(translationKey) ? t(translationKey) : type;
}
</script>

<template>
    <Head :title="$t('rewards.hub.title')">
        <meta
            name="description"
            :content="$t('front.meta.rewards_description')"
        />
    </Head>

    <div class="space-y-6">
        <!-- Header Banner -->
        <div
            class="rounded-xl border border-primary/20 bg-gradient-to-r from-primary/15 via-primary/5 to-transparent p-6 shadow-xs transition-all duration-300 hover:border-primary/30 hover:shadow-md"
        >
            <div
                class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
            >
                <div>
                    <div class="flex items-center gap-2">
                        <Zap class="size-6 animate-pulse text-primary" />
                        <h1
                            class="text-2xl font-bold tracking-tight text-foreground"
                        >
                            {{ $t('rewards.hub.title') }}
                        </h1>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ $t('rewards.hub.subtitle') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Badge
                        v-if="props.rewards.isHappyHour"
                        variant="outline"
                        class="animate-pulse border-amber-500/40 bg-amber-500/10 px-3 py-1.5 text-xs font-semibold text-amber-500 backdrop-blur-md"
                    >
                        <Sparkles class="mr-1.5 size-3.5" />
                        {{
                            $t('rewards.hub.happy_hour_active', {
                                multiplier: props.rewards.happyHourMultiplier,
                            })
                        }}
                    </Badge>

                    <Badge
                        variant="outline"
                        class="border-primary/30 bg-background/50 px-4 py-2 text-sm font-semibold backdrop-blur-md transition-all duration-300 hover:scale-105"
                    >
                        <Star
                            class="mr-1.5 size-4 fill-amber-400 text-amber-400"
                        />
                        {{
                            $t('rewards.hub.level_label', {
                                level: props.rewards.level,
                            })
                        }}
                    </Badge>
                </div>
            </div>
        </div>

        <!-- Stats Overview Grid -->
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <!-- Level Progress Card -->
            <Card
                class="relative overflow-hidden border-primary/20 bg-card shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md"
                :class="{ 'ring-2 ring-primary/50': isXpUpdated }"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between">
                        <CardDescription>{{
                            $t('rewards.hub.current_level')
                        }}</CardDescription>
                        <Star class="size-5 text-primary" />
                    </div>
                    <CardTitle class="text-3xl font-bold text-foreground">
                        {{
                            $t('rewards.hub.level_label', {
                                level: props.rewards.level,
                            })
                        }}
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-2">
                    <div
                        class="flex justify-between text-xs font-medium text-muted-foreground"
                    >
                        <span>{{
                            $t('rewards.hub.xp_progress', {
                                xp: props.rewards.xp,
                                next: props.rewards.nextLevelXP,
                            })
                        }}</span>
                        <span
                            >{{
                                Math.round(props.rewards.progress * 100)
                            }}%</span
                        >
                    </div>
                    <div
                        class="h-2.5 w-full overflow-hidden rounded-full bg-secondary"
                    >
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-primary to-amber-400 shadow-xs transition-all duration-700 ease-out"
                            :style="{
                                width: `${Math.min(100, Math.max(0, props.rewards.progress * 100))}%`,
                            }"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Points Balance Card -->
            <Card
                class="border-border bg-card shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md"
                :class="{
                    'bg-amber-500/5 ring-2 ring-amber-500/50': isPointsUpdated,
                }"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between">
                        <CardDescription>{{
                            $t('rewards.hub.points_balance')
                        }}</CardDescription>
                        <Zap
                            class="size-5 text-amber-500"
                            :class="{ 'animate-bounce': isPointsUpdated }"
                        />
                    </div>
                    <CardTitle
                        class="text-3xl font-bold text-amber-500 transition-all duration-500"
                        :class="{ 'scale-110 text-amber-400': isPointsUpdated }"
                    >
                        {{ props.rewards.points.toLocaleString() }}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-xs font-medium text-muted-foreground">
                        {{ $t('rewards.hub.earned_by_listening') }}
                    </p>
                </CardContent>
            </Card>

            <!-- Coins & Daily Listening Cap Card -->
            <CardCoins
                :coins="props.rewards.coins"
                :today-listening-coins="props.rewards.todayListeningCoins"
                :max-daily-listening-coins="
                    props.rewards.maxDailyListeningCoins
                "
                :is-coins-updated="isCoinsUpdated"
            />

            <!-- Total Listening Time Card -->
            <Card
                class="border-border bg-card shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between">
                        <CardDescription>{{
                            $t('rewards.hub.eligible_listening')
                        }}</CardDescription>
                        <Headphones class="size-5 text-indigo-500" />
                    </div>
                    <CardTitle class="text-3xl font-bold text-foreground">
                        {{
                            formatDuration(
                                props.rewards.totalEligibleSeconds,
                                t,
                                {
                                    hShort: 'rewards.hub.h_short',
                                    mShort: 'rewards.hub.m_short',
                                },
                            )
                        }}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-xs font-medium text-muted-foreground">
                        {{
                            $t('rewards.hub.across_sessions', {
                                count: props.rewards.totalSessions,
                            })
                        }}
                    </p>
                </CardContent>
            </Card>

            <!-- Active Streak Card -->
            <Card
                class="border-border bg-card shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between">
                        <CardDescription>{{
                            $t('rewards.hub.daily_streak')
                        }}</CardDescription>
                        <Flame class="size-5 animate-pulse text-rose-500" />
                    </div>
                    <CardTitle class="text-3xl font-bold text-rose-500">
                        {{
                            $t('rewards.hub.streak_days', {
                                count: props.rewards.currentStreakDays,
                            })
                        }}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-xs font-medium text-muted-foreground">
                        {{ $t('rewards.hub.streak_hint') }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Reward Activity History Ledger Card -->
        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-4">
                <div class="flex items-center gap-2">
                    <History class="size-5 text-muted-foreground" />
                    <CardTitle>{{ $t('rewards.hub.history_title') }}</CardTitle>
                </div>
                <CardDescription>
                    {{ $t('rewards.hub.history_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{
                                $t('rewards.hub.col_date')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.hub.col_activity')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.hub.col_earned')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.hub.col_currency')
                            }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="item in props.history.data"
                            :key="item.id"
                            class="transition-colors duration-200 hover:bg-muted/50"
                        >
                            <TableCell class="text-xs text-muted-foreground">
                                {{ new Date(item.created_at).toLocaleString() }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    variant="outline"
                                    class="transition-all duration-300 hover:border-primary/40"
                                >
                                    {{ getActivityLabel(item.type) }}
                                </Badge>
                            </TableCell>
                            <TableCell
                                :class="
                                    item.amount >= 0
                                        ? 'font-semibold text-emerald-500'
                                        : 'font-semibold text-rose-500'
                                "
                            >
                                {{
                                    item.amount >= 0
                                        ? $t('rewards.hub.earned_amount', {
                                              amount: item.amount,
                                          })
                                        : item.amount
                                }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    v-if="item.currency === 'coins'"
                                    variant="outline"
                                    class="border-yellow-500/30 bg-yellow-500/10 font-semibold text-yellow-600 dark:text-yellow-400"
                                >
                                    {{ $t('rewards.admin.currency_coins') }}
                                </Badge>
                                <Badge
                                    v-else
                                    :variant="
                                        item.currency === 'points'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{ item.currency.toUpperCase() }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="props.history.data.length === 0">
                            <TableCell
                                colspan="4"
                                class="py-12 text-center text-sm text-muted-foreground"
                            >
                                {{ $t('rewards.hub.history_empty') }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>

                <AdminTablePagination
                    :links="props.history.links"
                    class="border-t border-border px-6 py-4"
                />
            </CardContent>
        </Card>
    </div>
</template>
