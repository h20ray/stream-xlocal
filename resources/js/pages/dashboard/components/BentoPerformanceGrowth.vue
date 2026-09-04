<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Coins, Megaphone, Radio, TrendingUp } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { analytics } from '@/routes/admin/radio';

const props = defineProps<{
    radioPlays: number;
    bannerClicks: number;
    rewardCoins: number;
    rewardVisible?: boolean;
    growth?: {
        total_pct: number | null;
        radio_pct: number | null;
        banner_pct: number | null;
        reward_pct: number | null;
    };
}>();

const { t } = useI18n();

const formatPct = (value: number | null | undefined) => {
    if (value === null || value === undefined) {
        return t('dashboard.not_applicable');
    }

    return `+${value}%`;
};

const totalInteractions = computed(() => {
    const reward = props.rewardVisible ? props.rewardCoins : 0;

    return props.radioPlays + props.bannerClicks + reward;
});

const formattedTotal = computed(() => {
    const val = totalInteractions.value;

    if (val >= 1000) {
        return (val / 1000).toFixed(1) + 'K';
    }

    return val.toString();
});
</script>

<template>
    <Card class="flex flex-col justify-between border-border bg-card shadow-sm">
        <CardContent class="flex flex-col gap-6 p-6">
            <!-- Top Snapshot Mini Card -->
            <div
                class="flex flex-col gap-3 rounded-xl border border-border/80 bg-background/60 p-4 shadow-xs"
            >
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <Avatar
                            class="size-8 rounded-md bg-primary/10 text-primary"
                        >
                            <AvatarFallback class="bg-primary/10 text-primary">
                                <TrendingUp class="size-4" />
                            </AvatarFallback>
                        </Avatar>
                        <span class="text-sm font-medium text-foreground">
                            {{ t('dashboard.total_interactions') }}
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
                        {{ formattedTotal }}
                    </span>
                    <Badge
                        variant="outline"
                        class="border-primary/20 bg-primary/10 text-xs font-semibold text-primary"
                    >
                        {{ formatPct(growth?.total_pct) }}
                    </Badge>
                </div>
            </div>

            <!-- Breakdown Rows with Separators -->
            <div class="flex flex-col divide-y divide-border/60 text-sm">
                <!-- Radio Broadcast Plays -->
                <div class="flex items-center justify-between py-2.5">
                    <div
                        class="flex items-center gap-2.5 text-muted-foreground"
                    >
                        <Radio class="size-4 text-primary" />
                        <span class="font-medium text-foreground">{{
                            t('dashboard.radio_broadcasts')
                        }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-foreground">{{
                            radioPlays
                        }}</span>
                        <span class="text-xs font-medium text-primary">{{
                            formatPct(growth?.radio_pct)
                        }}</span>
                    </div>
                </div>

                <!-- Banner Promotions -->
                <div class="flex items-center justify-between py-2.5">
                    <div
                        class="flex items-center gap-2.5 text-muted-foreground"
                    >
                        <Megaphone class="size-4 text-primary" />
                        <span class="font-medium text-foreground">{{
                            t('dashboard.banner_promotions')
                        }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-foreground">{{
                            bannerClicks
                        }}</span>
                        <span class="text-xs font-medium text-primary">{{
                            formatPct(growth?.banner_pct)
                        }}</span>
                    </div>
                </div>

                <!-- Loyalty Rewards Awarded (visible only to reward.view staff) -->
                <div
                    v-if="rewardVisible"
                    class="flex items-center justify-between py-2.5"
                >
                    <div
                        class="flex items-center gap-2.5 text-muted-foreground"
                    >
                        <Coins class="size-4 text-primary" />
                        <span class="font-medium text-foreground">{{
                            t('dashboard.rewards_awarded')
                        }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-foreground">{{
                            rewardCoins
                        }}</span>
                        <span class="text-xs font-medium text-primary">{{
                            formatPct(growth?.reward_pct)
                        }}</span>
                    </div>
                </div>
            </div>

            <!-- Smooth Aesthetic Sparkline SVG Curve -->
            <div
                class="relative h-16 w-full overflow-hidden rounded-lg bg-background/50 p-1"
            >
                <svg
                    viewBox="0 0 300 60"
                    fill="none"
                    class="size-full overflow-visible"
                >
                    <defs>
                        <linearGradient
                            id="growthGradient"
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop
                                offset="0%"
                                stop-color="var(--color-primary, #6366f1)"
                                stop-opacity="0.25"
                            />
                            <stop
                                offset="100%"
                                stop-color="var(--color-primary, #6366f1)"
                                stop-opacity="0.0"
                            />
                        </linearGradient>
                    </defs>
                    <path
                        d="M0,50 C40,48 60,35 100,38 C140,41 160,20 200,25 C240,30 260,10 300,8 L300,60 L0,60 Z"
                        fill="url(#growthGradient)"
                    />
                    <path
                        d="M0,50 C40,48 60,35 100,38 C140,41 160,20 200,25 C240,30 260,10 300,8"
                        stroke="var(--color-primary, #6366f1)"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </div>
        </CardContent>

        <CardContent
            class="flex flex-col gap-1.5 border-t border-border/60 p-6 pt-4"
        >
            <h3 class="text-lg font-semibold tracking-tight text-foreground">
                {{ t('dashboard.module_performance_title') }}
            </h3>
            <p class="text-sm text-muted-foreground">
                {{ t('dashboard.module_performance_desc') }}
            </p>
        </CardContent>
    </Card>
</template>
