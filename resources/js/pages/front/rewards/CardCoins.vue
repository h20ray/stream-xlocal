<script setup lang="ts">
import { Coins } from '@lucide/vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

const props = defineProps<{
    coins: number;
    todayListeningCoins: number;
    maxDailyListeningCoins: number;
    isCoinsUpdated: boolean;
}>();
</script>

<template>
    <!-- Coins & Daily Listening Cap Card -->
    <Card
        class="border-border bg-card shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md"
        :class="{
            'bg-yellow-500/5 ring-2 ring-yellow-500/50': props.isCoinsUpdated,
        }"
    >
        <CardHeader class="pb-2">
            <div class="flex items-center justify-between">
                <CardDescription>{{
                    $t('rewards.hub.coins_balance')
                }}</CardDescription>
                <Coins
                    class="size-5 text-yellow-500"
                    :class="{ 'animate-bounce': props.isCoinsUpdated }"
                />
            </div>
            <CardTitle
                class="text-3xl font-bold text-yellow-500 transition-all duration-500"
                :class="{ 'scale-110 text-yellow-400': props.isCoinsUpdated }"
            >
                {{ props.coins.toLocaleString() }}
            </CardTitle>
        </CardHeader>
        <CardContent class="space-y-2">
            <div
                class="flex justify-between text-xs font-medium text-muted-foreground"
            >
                <span>{{ $t('rewards.hub.daily_coins_cap') }}</span>
                <span>{{
                    $t('rewards.hub.daily_coins_progress', {
                        earned: props.todayListeningCoins,
                        max: props.maxDailyListeningCoins,
                    })
                }}</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-secondary">
                <div
                    class="h-full rounded-full bg-yellow-500 transition-all duration-500 ease-out"
                    :style="{
                        width: `${Math.min(100, Math.max(0, (props.todayListeningCoins / (props.maxDailyListeningCoins || 1)) * 100))}%`,
                    }"
                />
            </div>
        </CardContent>
    </Card>
</template>
