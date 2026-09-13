<script setup lang="ts">
import { Deferred, Head, router } from '@inertiajs/vue3';
import { AlertCircle, TrendingUp } from '@lucide/vue';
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
    }>(),
    {},
);

const selectedTrack = ref<ChartTrack | null>(null);
const dialogOpen = ref(false);

const topArtworks = computed(() => {
    const urls = (props.tracks ?? [])
        .map((t) => t.artwork_url)
        .filter((url): url is string => Boolean(url && url.trim()));

    return Array.from(new Set(urls)).slice(0, 20);
});

function selectTrack(track: ChartTrack): void {
    selectedTrack.value = track;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('front.chart.title')">
        <meta
            name="description"
            :content="$t('front.meta.chart_description')"
        />
    </Head>

    <Deferred data="tracks">
        <template #fallback>
            <Transition name="fade" mode="out-in" appear>
                <TopChartSkeleton />
            </Transition>
        </template>

        <template #rescue="{ reloading }">
            <div
                class="flex min-h-[60vh] flex-col items-center justify-center gap-3 text-center"
            >
                <div class="rounded-full bg-muted p-3 text-muted-foreground">
                    <AlertCircle class="size-6" />
                </div>
                <p class="text-sm font-medium text-foreground">
                    {{ $t('front.chart.load_error') }}
                </p>
                <button
                    type="button"
                    class="mt-1 inline-flex items-center gap-2 rounded-lg border border-border bg-background px-4 py-2 text-sm font-medium text-foreground shadow-sm transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :disabled="reloading"
                    @click="router.reload({ only: ['tracks'] })"
                >
                    {{ $t('front.chart.retry') }}
                </button>
            </div>
        </template>

        <template #default>
            <Transition name="fade" mode="out-in" appear>
                <div class="relative -mx-6 -mt-6 overflow-x-clip pt-6">
                    <ChartWheel :artworks="topArtworks" />

                    <div
                        class="relative mx-auto flex w-full max-w-3xl flex-col gap-6 px-6 pb-16 md:pt-24"
                    >
                        <ChartHeader :count="props.tracks?.length ?? 0" />

                        <section
                            v-if="props.tracks?.length"
                            class="flex flex-col gap-2"
                        >
                            <ChartRow
                                v-for="(track, index) in props.tracks"
                                :key="`${track.rank}-${track.title}-${track.artist}`"
                                :track="track"
                                :index="index"
                                @select="selectTrack"
                            />
                        </section>

                        <section
                            v-else
                            class="flex h-60 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-border bg-muted/20 text-center"
                        >
                            <div
                                class="rounded-full bg-muted p-3 text-muted-foreground"
                            >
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
                            :track="dialogOpen ? selectedTrack : null"
                        />
                    </div>
                </div>
            </Transition>
        </template>
    </Deferred>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition:
        opacity 0.3s ease,
        transform 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
    transform: translateY(4px);
}
</style>
