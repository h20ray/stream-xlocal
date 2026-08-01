<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { TrendingUp } from '@lucide/vue';
import { ref } from 'vue';
import ChartHeader from '@/pages/front/chart/ChartHeader.vue';
import ChartRow from '@/pages/front/chart/ChartRow.vue';
import TrackPreviewDialog from '@/pages/front/chart/TrackPreviewDialog.vue';
import type { ChartTrack } from '@/pages/front/chart/types';

const props = defineProps<{
    tracks: ChartTrack[];
}>();

const selectedTrack = ref<ChartTrack | null>(null);
const dialogOpen = ref(false);

function selectTrack(track: ChartTrack): void {
    selectedTrack.value = track;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('front.chart.title')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
        <ChartHeader :count="props.tracks.length" />

        <section v-if="props.tracks.length" class="flex flex-col gap-2">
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
</template>
