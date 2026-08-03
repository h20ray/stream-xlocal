<script setup lang="ts">
import { Clock } from '@lucide/vue';
import { computed } from 'vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface HourlyData {
    hour: number;
    avg_listeners: number;
}

const props = defineProps<{
    data: HourlyData[];
}>();

const maxListeners = computed(() => {
    if (!props.data || props.data.length === 0) {
        return 1;
    }

    return Math.max(...props.data.map((d) => d.avg_listeners), 1);
});

const full24Hours = computed(() => {
    const map = new Map<number, number>();
    (props.data || []).forEach((item) => {
        map.set(item.hour, item.avg_listeners);
    });

    const hours = [];

    for (let h = 0; h < 24; h++) {
        hours.push({
            hour: h,
            label: `${h.toString().padStart(2, '0')}:00`,
            avg_listeners: map.get(h) || 0,
        });
    }

    return hours;
});
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader>
            <div class="flex items-center gap-2">
                <Clock class="size-4 text-muted-foreground" />
                <div>
                    <CardTitle class="text-base font-semibold text-foreground">
                        {{ $t('radio.analytics.hourly_distribution_title') }}
                    </CardTitle>
                    <CardDescription class="text-xs text-muted-foreground">
                        {{ $t('radio.analytics.hourly_distribution_subtitle') }}
                    </CardDescription>
                </div>
            </div>
        </CardHeader>
        <CardContent>
            <div class="flex h-36 items-end gap-1 pt-4">
                <div
                    v-for="item in full24Hours"
                    :key="item.hour"
                    class="group relative flex h-full flex-1 flex-col items-center justify-end"
                >
                    <!-- Tooltip -->
                    <div
                        class="pointer-events-none absolute -top-8 z-10 hidden rounded bg-popover px-2 py-1 text-[10px] text-popover-foreground shadow group-hover:block"
                    >
                        {{ item.label }}: {{ item.avg_listeners }}
                    </div>

                    <!-- Bar -->
                    <div
                        class="w-full rounded-t bg-primary/80 transition-all hover:bg-primary"
                        :style="{
                            height: `${Math.max(Math.round((item.avg_listeners / maxListeners) * 100), 4)}%`,
                        }"
                    />
                    <span
                        class="mt-1 text-[9px] text-muted-foreground"
                        v-if="item.hour % 3 === 0"
                    >
                        {{ item.hour }}h
                    </span>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
