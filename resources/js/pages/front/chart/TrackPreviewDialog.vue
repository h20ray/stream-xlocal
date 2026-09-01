<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Music, Pause, Play } from '@lucide/vue';
import { computed, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { recategorize } from '@/routes/admin/radio/analytics';
import ServiceIcon from './ServiceIcon.vue';
import type { ServiceName } from './ServiceIcon.vue';
import TrackPreviewDialogAdminActions from './TrackPreviewDialogAdminActions.vue';
import type { ChartTrack } from './types';

type RadioCan = { manage?: boolean };

const props = defineProps<{
    open: boolean;
    track: ChartTrack | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const { t } = useI18n();
const page = usePage();
const { state, duck, unDuck } = useXLocalPlayer();

const audio = ref<HTMLAudioElement | null>(null);
const isPlaying = ref(false);
const isStarting = ref(false);
const progress = ref(0);
const pendingAutoPlay = ref(false);
const isReclassifying = ref(false);
const reclassifyController = ref<AbortController | null>(null);

// The server shares the authoritative radio-manager gate; never duplicate the
// role list client-side so the UI can't drift from the middleware.
const isAdmin = computed(() => {
    const can = page.props.auth?.can as { radio?: RadioCan } | null | undefined;

    return Boolean(can?.radio?.manage);
});

interface Service {
    key: ServiceName;
    label: string;
    href: string;
    classes: string;
}

const services = computed<Service[]>(() => {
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
    isStarting.value = false;
    pendingAutoPlay.value = false;

    if (audio.value) {
        audio.value.pause();
        audio.value.currentTime = 0;
    }

    isPlaying.value = false;
    progress.value = 0;
    unDuck();
}

function playPreview(): void {
    if (!audio.value || isPlaying.value || isStarting.value) {
        return;
    }

    isStarting.value = true;

    void audio.value
        .play()
        .then(() => {
            if (!isStarting.value) {
                // Preview was stopped while play() was pending (e.g. dialog closed).
                return;
            }

            isStarting.value = false;
            isPlaying.value = true;
            duck();
        })
        .catch(() => {
            // play() can reject if the src is swapped or the element is unloaded.
            stopPreview();
        });
}

function togglePreview(): void {
    if (isPlaying.value || isStarting.value) {
        stopPreview();

        return;
    }

    playPreview();
}

async function handleReclassify(newType: string): Promise<void> {
    if (!props.track || isReclassifying.value) {
        return;
    }

    isReclassifying.value = true;
    const controller = new AbortController();
    reclassifyController.value = controller;

    try {
        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';

        const res = await fetch(recategorize.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                title: props.track.title,
                artist: props.track.artist,
                new_type: newType,
            }),
            signal: controller.signal,
        });

        if (!res.ok) {
            const body = (await res.json().catch(() => ({}))) as {
                message?: string;
            };

            throw new Error(body.message ?? `HTTP ${res.status}`);
        }

        toast.success(t('front.chart.recategorize_success'));
        stopPreview();
        emit('update:open', false);
        router.reload({ only: ['tracks'] });
    } catch (e) {
        if (e instanceof DOMException && e.name === 'AbortError') {
            return;
        }

        console.error('Failed to recategorize track:', e);
        toast.error(t('front.chart.recategorize_error'));
    } finally {
        reclassifyController.value = null;
        isReclassifying.value = false;
    }
}

// Abort any in-flight re-categorization when the dialog is torn down so a stale
// success toast / router.reload can never fire after close.
onUnmounted(() => {
    reclassifyController.value?.abort();
    reclassifyController.value = null;
});

// Reset the player whenever the dialog closes, re-opens, or the track changes.
// `immediate` also covers mounting the dialog already open. After resetting,
// auto-start the preview when the dialog opens — but only while no radio stream
// is playing. If the user is already listening to a station, leave the stream
// untouched and require an explicit play.
watch(
    () => [props.open, props.track?.rank] as const,
    () => {
        stopPreview();

        if (
            props.open &&
            props.track?.preview_url &&
            !(state.station && state.isPlaying)
        ) {
            if (audio.value) {
                playPreview();
            } else {
                pendingAutoPlay.value = true;
            }
        }
    },
    { immediate: true },
);

// The <audio> element mounts asynchronously with the dialog content, so start
// the pending preview once the element is present.
watch(audio, (el) => {
    if (el && pendingAutoPlay.value) {
        pendingAutoPlay.value = false;
        playPreview();
    }
});

function onTimeUpdate(): void {
    if (audio.value && audio.value.duration > 0) {
        progress.value = (audio.value.currentTime / audio.value.duration) * 100;
    }
}

function onEnded(): void {
    isPlaying.value = false;
    progress.value = 0;
    unDuck();
}
</script>

<template>
    <Dialog
        :open="open"
        @update:open="(value: boolean) => emit('update:open', value)"
    >
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-md">
            <DialogHeader class="space-y-1">
                <DialogTitle
                    class="line-clamp-2 text-left text-base leading-snug font-bold break-words sm:text-lg"
                    :title="track?.title"
                >
                    {{ track?.title }}
                </DialogTitle>
                <DialogDescription
                    class="truncate text-left text-xs text-muted-foreground sm:text-sm"
                    :title="track?.artist"
                >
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
                        <p
                            class="mb-1.5 truncate text-xs font-medium text-muted-foreground"
                            :title="`${track.artist} — ${track.title}`"
                        >
                            {{ track.artist }} — {{ track.title }}
                        </p>
                        <div class="flex items-center gap-1.5">
                            <ServiceIcon
                                name="apple_music"
                                icon-class="size-3.5 shrink-0 text-muted-foreground"
                            />
                            <div
                                class="h-1.5 flex-1 overflow-hidden rounded-full bg-border"
                            >
                                <div
                                    class="h-full rounded-full bg-primary transition-[width] duration-150"
                                    :style="{ width: `${progress}%` }"
                                />
                            </div>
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

                <!-- Admin Quick Actions (server-gated; radio managers / admins only) -->
                <TrackPreviewDialogAdminActions
                    v-if="isAdmin"
                    :track="track"
                    :is-reclassifying="isReclassifying"
                    @reclassify="handleReclassify"
                />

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
                                class="flex items-center justify-center gap-2"
                            >
                                <ServiceIcon
                                    :name="service.key"
                                    icon-class="size-4 shrink-0"
                                />
                                {{ service.label }}
                            </a>
                        </Button>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
