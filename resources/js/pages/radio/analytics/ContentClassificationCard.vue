<script setup lang="ts">
import {
    AudioWaveform,
    Disc3,
    Megaphone,
    Newspaper,
    Radio,
    Sparkles,
    Tag,
} from '@lucide/vue';
import { computed } from 'vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface ContentBreakdown {
    song: number;
    station_id: number;
    ad_spot: number;
    promo: number;
    sweeper: number;
    cue_code: number;
    news: number;
}

const props = defineProps<{
    breakdown: ContentBreakdown;
}>();

const totalItems = computed(() => {
    return (
        (props.breakdown?.song || 0) +
        (props.breakdown?.station_id || 0) +
        (props.breakdown?.ad_spot || 0) +
        (props.breakdown?.promo || 0) +
        (props.breakdown?.sweeper || 0) +
        (props.breakdown?.cue_code || 0) +
        (props.breakdown?.news || 0)
    );
});

const items = computed(() => [
    {
        key: 'song',
        label: 'type_song',
        count: props.breakdown?.song || 0,
        icon: Disc3,
        color: 'text-emerald-500 bg-emerald-500/10 border-emerald-500/20',
    },
    {
        key: 'station_id',
        label: 'type_station_id',
        count: props.breakdown?.station_id || 0,
        icon: Radio,
        color: 'text-blue-500 bg-blue-500/10 border-blue-500/20',
    },
    {
        key: 'ad_spot',
        label: 'type_ad_spot',
        count: props.breakdown?.ad_spot || 0,
        icon: Megaphone,
        color: 'text-amber-500 bg-amber-500/10 border-amber-500/20',
    },
    {
        key: 'promo',
        label: 'type_promo',
        count: props.breakdown?.promo || 0,
        icon: Sparkles,
        color: 'text-purple-500 bg-purple-500/10 border-purple-500/20',
    },
    {
        key: 'sweeper',
        label: 'type_sweeper',
        count: props.breakdown?.sweeper || 0,
        icon: AudioWaveform,
        color: 'text-indigo-500 bg-indigo-500/10 border-indigo-500/20',
    },
    {
        key: 'cue_code',
        label: 'type_cue_code',
        count: props.breakdown?.cue_code || 0,
        icon: Tag,
        color: 'text-slate-500 bg-slate-500/10 border-slate-500/20',
    },
    {
        key: 'news',
        label: 'type_news',
        count: props.breakdown?.news || 0,
        icon: Newspaper,
        color: 'text-rose-500 bg-rose-500/10 border-rose-500/20',
    },
]);

const emit = defineEmits<{
    (e: 'select', key: string): void;
}>();

function getPercentage(count: number): number {
    if (totalItems.value === 0) {
        return 0;
    }

    return Math.round((count / totalItems.value) * 100);
}
</script>

<template>
    <Card class="border-border bg-card shadow-xs">
        <CardHeader>
            <CardTitle class="text-base font-semibold text-foreground">
                {{ $t('radio.analytics.content_classification_title') }}
            </CardTitle>
            <CardDescription class="text-xs text-muted-foreground">
                {{ $t('radio.analytics.content_classification_subtitle') }}
            </CardDescription>
        </CardHeader>
        <CardContent>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="item in items"
                    :key="item.key"
                    class="group flex cursor-pointer items-center justify-between rounded-lg border p-3.5 transition-all hover:scale-[1.02] hover:shadow-md"
                    :class="item.color"
                    @click="emit('select', item.key)"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-md p-2 transition-transform group-hover:scale-110"
                            :class="item.color"
                        >
                            <component :is="item.icon" class="size-4" />
                        </div>
                        <div>
                            <p class="text-xs font-medium text-foreground">
                                {{ $t(`radio.analytics.${item.label}`) }}
                            </p>
                            <p class="text-lg font-bold text-foreground">
                                {{ item.count.toLocaleString() }}
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-col items-end">
                        <span class="text-xs font-semibold opacity-80">
                            {{ getPercentage(item.count) }}%
                        </span>
                        <span
                            class="text-[10px] text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
                        >
                            {{ $t('radio.analytics.inspect') }}
                        </span>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
