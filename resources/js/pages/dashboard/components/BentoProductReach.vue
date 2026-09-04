<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDownRight, ArrowUpRight, Sparkles, Users } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { analytics } from '@/routes/admin/radio';

const props = defineProps<{
    rewardVisible?: boolean;
    platform: {
        total_audience: number;
        growth_pct: number | null;
        distribution: {
            radio: number;
            banner: number;
            reward: number;
        };
    };
}>();

const { t } = useI18n();

const formattedAudience = computed(() => {
    const val = props.platform.total_audience;

    if (val >= 1000) {
        return (val / 1000).toFixed(1) + 'K';
    }

    return val.toString();
});

const formatPct = (value: number | null) => {
    if (value === null) {
        return t('dashboard.not_applicable');
    }

    return `+${value}%`;
};
</script>

<template>
    <Card class="flex flex-col justify-between border-border bg-card shadow-sm">
        <CardContent class="flex flex-col items-center gap-6 p-6">
            <!-- Top Metric Snapshot Box -->
            <div
                class="flex w-full flex-col gap-3 rounded-xl border border-border/80 bg-background/60 p-4 shadow-xs"
            >
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <Avatar
                            class="size-8 rounded-md bg-primary/10 text-primary"
                        >
                            <AvatarFallback class="bg-primary/10 text-primary">
                                <Users class="size-4" />
                            </AvatarFallback>
                        </Avatar>
                        <span class="text-sm font-medium text-foreground">
                            {{ t('dashboard.total_visitors') }}
                        </span>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-7 text-xs"
                        as-child
                    >
                        <Link :href="analytics()">
                            {{ t('dashboard.details') }}
                        </Link>
                    </Button>
                </div>
                <div class="flex items-center gap-2.5">
                    <span
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        {{ formattedAudience }}
                    </span>
                    <Badge
                        variant="outline"
                        class="border-primary/20 bg-primary/10 text-xs font-semibold text-primary"
                    >
                        {{ formatPct(platform.growth_pct) }}
                    </Badge>
                </div>
            </div>

            <!-- 3-Channel Comparison Columns -->
            <div
                class="relative flex w-full rounded-xl border border-border/80 bg-background/40 p-4"
            >
                <!-- Radio Channel -->
                <div
                    class="flex grow flex-col gap-2 border-r border-dashed border-border px-3 py-1"
                >
                    <span class="text-xs font-medium text-muted-foreground">
                        {{ t('dashboard.channel_radio') }}
                    </span>
                    <div class="text-xl font-semibold text-foreground">
                        {{ platform.distribution.radio }}%
                    </div>
                    <div class="flex h-16 w-full items-end">
                        <div
                            class="w-full rounded-md bg-primary transition-all duration-500"
                            :style="{
                                height: `${Math.max(20, platform.distribution.radio)}%`,
                            }"
                        />
                    </div>
                    <div
                        class="flex items-center justify-between text-xs text-muted-foreground"
                    >
                        <span>{{ t('dashboard.channel_live_sub') }}</span>
                        <ArrowUpRight class="size-3.5 text-primary" />
                    </div>
                </div>

                <!-- Banner Channel -->
                <div
                    class="flex grow flex-col gap-2 border-r border-dashed border-border px-3 py-1"
                >
                    <span class="text-xs font-medium text-muted-foreground">
                        {{ t('dashboard.channel_banner') }}
                    </span>
                    <div class="text-xl font-semibold text-foreground">
                        {{ platform.distribution.banner }}%
                    </div>
                    <div class="flex h-16 w-full items-end">
                        <div
                            class="w-full rounded-md bg-primary/70 transition-all duration-500"
                            :style="{
                                height: `${Math.max(20, platform.distribution.banner)}%`,
                            }"
                        />
                    </div>
                    <div
                        class="flex items-center justify-between text-xs text-muted-foreground"
                    >
                        <span>{{ t('dashboard.channel_ads_sub') }}</span>
                        <ArrowUpRight class="size-3.5 text-primary" />
                    </div>
                </div>

                <!-- Reward Channel (visible only to reward.view staff) -->
                <div
                    v-if="rewardVisible"
                    class="flex grow flex-col gap-2 px-3 py-1"
                >
                    <span class="text-xs font-medium text-muted-foreground">
                        {{ t('dashboard.channel_gamification') }}
                    </span>
                    <div class="text-xl font-semibold text-foreground">
                        {{ platform.distribution.reward }}%
                    </div>
                    <div class="flex h-16 w-full items-end">
                        <div
                            class="w-full rounded-md bg-primary/40 transition-all duration-500"
                            :style="{
                                height: `${Math.max(20, platform.distribution.reward)}%`,
                            }"
                        />
                    </div>
                    <div
                        class="flex items-center justify-between text-xs text-muted-foreground"
                    >
                        <span>{{ t('dashboard.channel_xp_sub') }}</span>
                        <ArrowDownRight
                            class="size-3.5 text-muted-foreground"
                        />
                    </div>
                </div>
            </div>

            <!-- Floating Highlight Pill -->
            <div
                class="flex w-full items-center gap-3 rounded-xl border border-border/80 bg-background/80 p-3 shadow-xs"
            >
                <Avatar
                    class="size-8 shrink-0 rounded-md bg-primary/10 text-primary"
                >
                    <AvatarFallback class="bg-primary/10 text-primary">
                        <Sparkles class="size-4" />
                    </AvatarFallback>
                </Avatar>
                <p
                    v-if="platform.growth_pct !== null"
                    class="text-xs leading-relaxed text-muted-foreground"
                >
                    {{
                        t('dashboard.engagement_improved', {
                            pct: platform.growth_pct,
                        })
                    }}
                </p>
                <p v-else class="text-xs leading-relaxed text-muted-foreground">
                    {{ t('dashboard.no_trend_data') }}
                </p>
            </div>
        </CardContent>

        <CardContent
            class="flex flex-col gap-1.5 border-t border-border/60 p-6 pt-4"
        >
            <h3 class="text-lg font-semibold tracking-tight text-foreground">
                {{ t('dashboard.platform_reach_title') }}
            </h3>
            <p class="text-sm text-muted-foreground">
                {{ t('dashboard.platform_reach_desc') }}
            </p>
        </CardContent>
    </Card>
</template>
