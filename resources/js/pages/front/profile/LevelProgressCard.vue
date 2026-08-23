<script setup lang="ts">
import { Star } from '@lucide/vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { Rewards } from './types';

defineProps<{
    rewards: Rewards;
}>();
</script>

<template>
    <Card class="relative overflow-hidden border-primary/20 bg-card shadow-xs">
        <CardHeader class="pb-2">
            <div class="flex items-center justify-between">
                <CardDescription>{{
                    $t('profile.stats.level')
                }}</CardDescription>
                <Star class="size-5 text-primary" />
            </div>
            <CardTitle class="text-3xl font-bold text-foreground">
                {{
                    $t('rewards.hub.level_label', {
                        level: rewards.level,
                    })
                }}
            </CardTitle>
        </CardHeader>
        <CardContent class="space-y-2">
            <div
                class="flex justify-between text-xs font-medium text-muted-foreground"
            >
                <span>
                    {{
                        $t('rewards.hub.xp_progress', {
                            xp: rewards.xp,
                            next: rewards.nextLevelXP,
                        })
                    }}
                </span>
                <span>{{ Math.round(rewards.progress * 100) }}%</span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-secondary">
                <div
                    class="h-full rounded-full bg-gradient-to-r from-primary to-amber-400 shadow-xs transition-all duration-700 ease-out"
                    :style="{
                        width: `${Math.min(100, Math.max(0, rewards.progress * 100))}%`,
                    }"
                />
            </div>
        </CardContent>
    </Card>
</template>
