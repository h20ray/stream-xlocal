<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { TrendingUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import TopChartSkeleton from '@/components/skeleton/TopChartSkeleton.vue';
import ChartHeader from '@/pages/front/chart/ChartHeader.vue';
import ChartRow from '@/pages/front/chart/ChartRow.vue';
import ChartWheel from '@/pages/front/chart/ChartWheel.vue';
import TrackPreviewDialog from '@/pages/front/chart/TrackPreviewDialog.vue';
import type { ChartTrack } from '@/pages/front/chart/types';

const props = withDefaults(
    defineProps<{
        tracks?: ChartTrack[];
        isLoading?: boolean;
    }>(),
    {
        isLoading: false,
    },
);

const selectedTrack = ref<ChartTrack | null>(null);
const dialogOpen = ref(false);

const topArtworks = computed(() =>
    (props.tracks ?? [])
        .slice(0, 20)
        .map((t) => t.artwork_url)
        .filter((url): url is string => url !== null),
);

function selectTrack(track: ChartTrack): void {
    selectedTrack.value = track;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('front.chart.title')" />

    <TopChartSkeleton v-if="props.isLoading" />

    <div v-else class="relative -mx-6 -mt-6 overflow-x-clip pt-6">
        <ChartWheel :artworks="topArtworks" />

        <div
            class="relative mx-auto flex w-full max-w-3xl flex-col gap-6 px-6 pb-16 md:pt-24"
        >
            <ChartHeader :count="props.tracks?.length ?? 0" />

            <section v-if="props.tracks?.length" class="flex flex-col gap-2">
                <ChartRow
                    v-for="track in props.tracks"
                    :key="`${track.rank}-${track.title}-${track.artist}`"
                    :track="track"
                    @select="selectTrack"
                />
            </section>

            <section
                v-else
                class="flex h-60 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-border bg-muted/20 text-center"
            >
                <div class="rounded-full bg-muted p-3 text-muted-foreground">
                    <TrendingUp class="size-6" />
                </div>
                <div>
                    <p class="text-sm font-medium text-foreground">
                        {{ $t('front.chart.empty_title') }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t('front.chart.empty_subtitle') }}
                    </p>
                </div>
            </section>

            <TrackPreviewDialog
                v-model:open="dialogOpen"
                :track="selectedTrack"
            />
        </div>
    </div>
</template>
