<script setup lang="ts">
import { Clock, Users } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

const props = defineProps<{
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
    };
}>();

const { t } = useI18n();

const formattedCurrentXP = computed(() => {
    const xp = props.gamification.current_month_xp;

    if (xp >= 1000) {
        return (xp / 1000).toFixed(1) + 'K';
    }

    return xp.toString();
});

const progressWidth = computed(() => {
    const pct = props.gamification.monthly_progress_pct;

    if (pct <= 0) {
        return 0;
    }

    return Math.min(100, Math.max(4, pct));
});

const milestoneTicks = computed(() => {
    const goal = props.gamification.monthly_xp_goal || 25000;
    const step = goal / 5;

    return [0, 1, 2, 3, 4, 5].map((i) => {
        const val = Math.round(i * step);

        return val >= 1000 ? `${Math.round(val / 1000)}K` : `${val}`;
    });
});
</script>

<template>
    <Card class="flex flex-col justify-between border-border bg-card shadow-sm">
        <CardContent class="flex flex-col gap-6 p-6">
            <!-- Header with Target Label and Current Value Pill -->
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-foreground">
                    {{ t('dashboard.gamification_target_label') }}
                </span>
                <Badge
                    variant="outline"
                    class="border-primary/30 bg-primary/10 text-xs font-semibold text-primary"
                >
                    {{ formattedCurrentXP }} XP
                </Badge>
            </div>

            <!-- Custom Visual Target Slider Track -->
            <div class="flex flex-col gap-2">
                <div
                    class="relative h-3 w-full overflow-hidden rounded-full bg-muted"
                >
                    <div
                        class="h-full rounded-full bg-primary transition-all duration-700 ease-out"
                        :style="{ width: `${progressWidth}%` }"
                    />
                </div>

                <!-- Milestone Scale Ticks -->
                <div
                    class="mt-1 flex items-center justify-between px-1 text-[11px] font-medium text-muted-foreground"
                >
                    <span
                        v-for="tick in milestoneTicks"
                        :key="tick"
                        class="flex flex-col items-center"
                    >
                        <span class="h-1.5 w-px bg-border" />
                        <span>{{ tick }}</span>
                    </span>
                </div>
            </div>

            <!-- Supporting Stat Mini Cards -->
            <div class="grid grid-cols-2 gap-3 pt-2">
                <div
                    class="flex items-center gap-3 rounded-lg border border-border/70 bg-background/50 p-3"
                >
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary"
                    >
                        <Clock class="size-4" />
                    </div>
                    <div class="flex flex-col">
                        <span class="text-xs text-muted-foreground">{{
                            t('dashboard.total_hours')
                        }}</span>
                        <span class="text-sm font-semibold text-foreground"
                            >{{ gamification.total_hours }}h</span
                        >
                    </div>
                </div>

                <div
                    class="flex items-center gap-3 rounded-lg border border-border/70 bg-background/50 p-3"
                >
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary"
                    >
                        <Users class="size-4" />
                    </div>
                    <div class="flex flex-col">
                        <span class="text-xs text-muted-foreground">{{
                            t('dashboard.active_users')
                        }}</span>
                        <span class="text-sm font-semibold text-foreground">{{
                            gamification.active_users
                        }}</span>
                    </div>
                </div>
            </div>
        </CardContent>

        <CardContent
            class="flex flex-col gap-1.5 border-t border-border/60 p-6 pt-4"
        >
            <h3 class="text-lg font-semibold tracking-tight text-foreground">
                {{ t('dashboard.goals_targets_title') }}
            </h3>
            <p class="text-sm text-muted-foreground">
                {{ t('dashboard.goals_targets_desc') }}
            </p>
        </CardContent>
    </Card>
</template>
