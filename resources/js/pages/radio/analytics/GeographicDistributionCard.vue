<script setup lang="ts">
import { Building2, Globe } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export interface GeoItem {
    name: string;
    count: number;
}

export interface GeographicBreakdown {
    cities: GeoItem[];
    countries: GeoItem[];
}

const props = defineProps<{
    breakdown?: GeographicBreakdown;
}>();

const activeTab = ref<'cities' | 'countries'>('cities');

const items = computed(() => {
    if (!props.breakdown) {
        return [];
    }

    return activeTab.value === 'cities'
        ? props.breakdown.cities || []
        : props.breakdown.countries || [];
});

const maxCount = computed(() => {
    const list = items.value;

    if (!list.length) {
        return 1;
    }

    return Math.max(...list.map((i) => i.count), 1);
});

const barColors = [
    'bg-primary',
    'bg-sky-500',
    'bg-indigo-500',
    'bg-emerald-500',
    'bg-amber-500',
    'bg-rose-500',
    'bg-teal-500',
    'bg-violet-500',
];
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader
            class="flex flex-row items-center justify-between space-y-0 pb-3"
        >
            <CardTitle class="flex items-center gap-2 text-base font-semibold">
                <Globe class="size-5 text-primary" />
                {{ $t('radio.analytics.geo_distribution_title') }}
            </CardTitle>
            <div
                class="flex items-center rounded-lg border border-border bg-muted/40 p-0.5"
            >
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="
                        activeTab === 'cities'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'cities'"
                >
                    <Building2 class="size-3" />
                    {{ $t('radio.analytics.geo_top_cities') }}
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="
                        activeTab === 'countries'
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'countries'"
                >
                    <Globe class="size-3" />
                    {{ $t('radio.analytics.geo_top_countries') }}
                </button>
            </div>
        </CardHeader>
        <CardContent>
            <div
                v-if="!items.length"
                class="flex h-[200px] items-center justify-center rounded-lg border border-dashed border-border bg-muted/20"
            >
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.analytics.geo_no_data') }}
                </p>
            </div>
            <div v-else class="space-y-3.5">
                <div
                    v-for="(item, idx) in items"
                    :key="`${activeTab}-${item.name}`"
                    class="space-y-1.5"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span
                            class="flex items-center gap-2 font-medium text-foreground"
                        >
                            <span
                                class="size-2 rounded-full"
                                :class="barColors[idx % barColors.length]"
                            />
                            {{ item.name }}
                        </span>
                        <span class="font-mono text-muted-foreground">
                            {{ item.count }}
                        </span>
                    </div>
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="barColors[idx % barColors.length]"
                            :style="{
                                width: `${Math.round((item.count / maxCount) * 100)}%`,
                            }"
                        />
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
