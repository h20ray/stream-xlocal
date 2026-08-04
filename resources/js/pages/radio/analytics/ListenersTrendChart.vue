<script setup lang="ts">
import { TrendingUp, Users } from '@lucide/vue';
import { computed } from 'vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface TrendItem {
    time: string;
    listeners: number;
}

const props = defineProps<{
    data: TrendItem[];
}>();

const maxListeners = computed(() => {
    if (!props.data.length) {
        return 10;
    }

    const max = Math.max(...props.data.map((d) => d.listeners));

    return max > 0 ? Math.ceil(max * 1.15) : 10;
});

const points = computed(() => {
    if (props.data.length < 2) {
        return '';
    }

    const width = 800;
    const height = 240;
    const padding = 20;

    return props.data
        .map((item, index) => {
            const x =
                padding +
                (index / (props.data.length - 1)) * (width - padding * 2);
            const y =
                height -
                padding -
                (item.listeners / maxListeners.value) * (height - padding * 2);

            return `${x},${y}`;
        })
        .join(' ');
});

const areaPoints = computed(() => {
    if (!points.value || props.data.length < 2) {
        return '';
    }

    const width = 800;
    const height = 240;
    const padding = 20;
    const firstX = padding;
    const lastX = width - padding;

    return `${firstX},${height - padding} ${points.value} ${lastX},${height - padding}`;
});

function formatTime(isoString: string): string {
    try {
        const date = new Date(isoString);

        return date.toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return isoString;
    }
}
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader class="flex flex-row items-center justify-between pb-2">
            <div>
                <CardTitle
                    class="flex items-center gap-2 text-base font-semibold"
                >
                    <TrendingUp class="size-4 text-primary" />
                    {{ $t('radio.analytics.trend_title') }}
                </CardTitle>
                <CardDescription>
                    {{ $t('radio.analytics.trend_subtitle') }}
                </CardDescription>
            </div>
        </CardHeader>
        <CardContent class="pt-4">
            <template v-if="props.data.length >= 2">
                <div class="relative w-full overflow-hidden">
                    <svg
                        viewBox="0 0 800 240"
                        class="h-56 w-full overflow-visible fill-none stroke-primary"
                    >
                        <!-- Grid lines -->
                        <line
                            x1="20"
                            y1="40"
                            x2="780"
                            y2="40"
                            class="stroke-border/40"
                            stroke-dasharray="4 4"
                            stroke-width="1"
                        />
                        <line
                            x1="20"
                            y1="100"
                            x2="780"
                            y2="100"
                            class="stroke-border/40"
                            stroke-dasharray="4 4"
                            stroke-width="1"
                        />
                        <line
                            x1="20"
                            y1="160"
                            x2="780"
                            y2="160"
                            class="stroke-border/40"
                            stroke-dasharray="4 4"
                            stroke-width="1"
                        />
                        <line
                            x1="20"
                            y1="220"
                            x2="780"
                            y2="220"
                            class="stroke-border/60"
                            stroke-width="1"
                        />

                        <!-- Gradient fill -->
                        <defs>
                            <linearGradient
                                id="listenersGradient"
                                x1="0"
                                y1="0"
                                x2="0"
                                y2="1"
                            >
                                <stop
                                    offset="0%"
                                    stop-color="var(--primary)"
                                    stop-opacity="0.25"
                                />
                                <stop
                                    offset="100%"
                                    stop-color="var(--primary)"
                                    stop-opacity="0.0"
                                />
                            </linearGradient>
                        </defs>

                        <polygon
                            :points="areaPoints"
                            fill="url(#listenersGradient)"
                            stroke="none"
                        />
                        <polyline
                            :points="points"
                            fill="none"
                            class="stroke-primary"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>

                    <div
                        class="mt-3 flex justify-between px-2 text-xs text-muted-foreground"
                    >
                        <span>{{ formatTime(props.data[0].time) }}</span>
                        <span>{{
                            formatTime(
                                props.data[Math.floor(props.data.length / 2)]
                                    .time,
                            )
                        }}</span>
                        <span>{{
                            formatTime(props.data[props.data.length - 1].time)
                        }}</span>
                    </div>
                </div>
            </template>
            <template v-else>
                <div
                    class="flex h-56 flex-col items-center justify-center rounded-md border border-dashed border-border bg-muted/20"
                >
                    <Users class="mb-2 size-8 text-muted-foreground/50" />
                    <p class="text-sm font-medium text-muted-foreground">
                        {{ $t('radio.analytics.no_trend_data') }}
                    </p>
                </div>
            </template>
        </CardContent>
    </Card>
</template>
