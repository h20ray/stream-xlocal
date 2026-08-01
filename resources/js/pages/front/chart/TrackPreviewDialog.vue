<script setup lang="ts">
import { Music, Pause, Play } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { ChartTrack } from './types';

const props = defineProps<{
    open: boolean;
    track: ChartTrack | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const audio = ref<HTMLAudioElement | null>(null);
const isPlaying = ref(false);
const progress = ref(0);

const services = computed(() => {
    if (!props.track) {
        return [];
    }

    return [
        {
            key: 'spotify',
            label: 'Spotify',
            href: props.track.deep_links.spotify,
            classes: 'bg-[#1DB954] text-black hover:bg-[#1DB954]/90',
        },
        {
            key: 'apple_music',
            label: 'Apple Music',
            href: props.track.deep_links.apple_music,
            classes: 'bg-[#FA243C] text-white hover:bg-[#FA243C]/90',
        },
        {
            key: 'youtube_music',
            label: 'YouTube Music',
            href: props.track.deep_links.youtube_music,
            classes: 'bg-[#FF0000] text-white hover:bg-[#FF0000]/90',
        },
    ];
});

function stopPreview(): void {
    if (audio.value) {
        audio.value.pause();
        audio.value.currentTime = 0;
    }

    isPlaying.value = false;
    progress.value = 0;
}

function togglePreview(): void {
    if (!audio.value) {
        return;
    }

    if (isPlaying.value) {
        audio.value.pause();
        isPlaying.value = false;
    } else {
        void audio.value.play();
        isPlaying.value = true;
    }
}

function onTimeUpdate(): void {
    if (audio.value && audio.value.duration > 0) {
        progress.value = (audio.value.currentTime / audio.value.duration) * 100;
    }
}

function onEnded(): void {
    isPlaying.value = false;
    progress.value = 0;
}

// Reset the player whenever the dialog closes or the track changes.
watch(
    () => props.open,
    (open) => {
        if (!open) {
            stopPreview();
        }
    },
);

watch(
    () => props.track?.rank,
    () => {
        stopPreview();
    },
);
</script>

<template>
    <Dialog
        :open="open"
        @update:open="(value: boolean) => emit('update:open', value)"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="text-left">
                    {{ track?.title }}
                </DialogTitle>
                <DialogDescription class="text-left">
                    {{ track?.artist }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="track" class="space-y-5">
                <!-- Artwork -->
                <div
                    class="mx-auto aspect-square w-40 overflow-hidden rounded-xl bg-muted shadow-lg"
                >
                    <img
                        v-if="track.artwork_url"
                        :src="track.artwork_url"
                        :alt="track.title"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="flex size-full items-center justify-center text-muted-foreground"
                    >
                        <Music class="size-10" />
                    </div>
                </div>

                <!-- 30s Preview player -->
                <div
                    v-if="track.preview_url"
                    class="flex items-center gap-3 rounded-xl border border-border bg-muted/30 p-3"
                >
                    <button
                        type="button"
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground transition-transform hover:scale-105"
                        :aria-label="$t('front.chart.preview_toggle')"
                        @click="togglePreview"
                    >
                        <Pause v-if="isPlaying" class="size-4" />
                        <Play v-else class="size-4 translate-x-px" />
                    </button>
                    <div class="min-w-0 flex-1">
                        <p class="mb-1.5 text-xs font-medium text-muted-foreground">
                            {{ $t('front.chart.preview_label') }}
                        </p>
                        <div class="h-1.5 overflow-hidden rounded-full bg-border">
                            <div
                                class="h-full rounded-full bg-primary transition-[width] duration-150"
                                :style="{ width: `${progress}%` }"
                            />
                        </div>
                    </div>
                    <audio
                        ref="audio"
                        :src="track.preview_url"
                        preload="none"
                        @timeupdate="onTimeUpdate"
                        @ended="onEnded"
                    />
                </div>
                <p
                    v-else
                    class="rounded-xl border border-dashed border-border bg-muted/20 p-3 text-center text-xs text-muted-foreground"
                >
                    {{ $t('front.chart.preview_unavailable') }}
                </p>

                <!-- Listen on -->
                <div class="space-y-2">
                    <p
                        class="text-[11px] font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('front.chart.listen_on') }}
                    </p>
                    <div class="grid gap-2">
                        <Button
                            v-for="service in services"
                            :key="service.key"
                            as-child
                            class="w-full justify-center font-semibold"
                            :class="service.classes"
                        >
                            <a
                                :href="service.href"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {{ service.label }}
                            </a>
                        </Button>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
