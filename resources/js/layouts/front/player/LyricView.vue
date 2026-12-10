<script setup lang="ts">
import { Loader2, Music, RefreshCw } from '@lucide/vue';
import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { Button } from '@/components/ui/button';

interface LyricLine {
    time: number;
    text: string;
}

interface LyricMetadata {
    title?: string;
    artist?: string;
    album?: string;
}

const props = defineProps<{
    state: any;
    parsedLyrics: LyricLine[] | null;
    lyricMetadata: LyricMetadata | null;
    cleanPlainLyrics: string;
    artworkSource: string | null;
    activeLineIndex: number;
    isFullscreen: boolean;
    textAccentColor: string;
    lyricsOffset: number;
}>();

defineEmits<{
    (e: 'retryLyrics'): void;
    (e: 'adjustOffset', amount: number): void;
}>();

const lyricRefs = ref<Record<number, HTMLElement>>({});

const setLyricRef = (el: any, index: number) => {
    if (el) {
        lyricRefs.value[index] = el;
    } else {
        delete lyricRefs.value[index];
    }
};

const containerRef = ref<HTMLElement | null>(null);
const translateY = ref(0);
const userScrollOffset = ref(0);
const isUserScrolling = ref(false);
let resumeTimer: ReturnType<typeof setTimeout> | null = null;
let isMouseDown = false;
let dragStartY = 0;

function resetResumeTimer() {
    if (resumeTimer) {
        clearTimeout(resumeTimer);
    }

    resumeTimer = setTimeout(() => {
        userScrollOffset.value = 0;
        isUserScrolling.value = false;
        updateTranslation();
        resumeTimer = null;
    }, 5000);
}

function handleWheel(event: WheelEvent) {
    if (!props.parsedLyrics || props.parsedLyrics.length === 0) {
        return;
    }

    isUserScrolling.value = true;
    userScrollOffset.value -= event.deltaY;
    resetResumeTimer();
    updateTranslation();
}

function handleTouchStart(event: TouchEvent) {
    if (event.touches.length > 0) {
        dragStartY = event.touches[0].clientY;
        isUserScrolling.value = true;
        resetResumeTimer();
    }
}

function handleTouchMove(event: TouchEvent) {
    if (event.touches.length > 0 && isUserScrolling.value) {
        const currentY = event.touches[0].clientY;
        const deltaY = dragStartY - currentY;
        dragStartY = currentY;
        userScrollOffset.value -= deltaY;
        resetResumeTimer();
        updateTranslation();
    }
}

function handleMouseDown(event: MouseEvent) {
    if (!props.parsedLyrics || props.parsedLyrics.length === 0) {
        return;
    }

    isMouseDown = true;
    dragStartY = event.clientY;
    isUserScrolling.value = true;
    resetResumeTimer();
}

function handleMouseMove(event: MouseEvent) {
    if (isMouseDown && isUserScrolling.value) {
        const deltaY = dragStartY - event.clientY;
        dragStartY = event.clientY;
        userScrollOffset.value -= deltaY;
        resetResumeTimer();
        updateTranslation();
    }
}

function handleMouseUpOrLeave() {
    isMouseDown = false;
}

const updateTranslation = async () => {
    await nextTick();
    const container = containerRef.value;

    if (container && props.parsedLyrics && props.parsedLyrics.length > 0) {
        const index = props.activeLineIndex !== -1 ? props.activeLineIndex : 0;
        const el = lyricRefs.value[index];

        if (el) {
            const containerHeight = container.clientHeight;
            const elOffsetTop = el.offsetTop;
            const elHeight = el.clientHeight;

            const baseTranslateY =
                containerHeight / 2 - elOffsetTop - elHeight / 2;

            const firstEl = lyricRefs.value[0];
            const lastEl = lyricRefs.value[props.parsedLyrics.length - 1];

            let minTranslateY = baseTranslateY;
            let maxTranslateY = baseTranslateY;

            if (firstEl && lastEl) {
                maxTranslateY =
                    containerHeight / 2 -
                    firstEl.offsetTop -
                    firstEl.clientHeight / 2;
                minTranslateY =
                    containerHeight / 2 -
                    lastEl.offsetTop -
                    lastEl.clientHeight / 2;
            }

            if (isUserScrolling.value) {
                const targetTranslateY =
                    baseTranslateY + userScrollOffset.value;
                const clamped = Math.max(
                    minTranslateY - 100,
                    Math.min(maxTranslateY + 100, targetTranslateY),
                );
                translateY.value = clamped;
                userScrollOffset.value = clamped - baseTranslateY;
            } else {
                translateY.value = baseTranslateY;
                userScrollOffset.value = 0;
            }
        }
    } else {
        translateY.value = 0;
        userScrollOffset.value = 0;
    }
};

watch(
    [
        () => props.activeLineIndex,
        () => props.isFullscreen,
        () => props.parsedLyrics,
    ],
    async () => {
        await nextTick();

        if (!isUserScrolling.value) {
            updateTranslation();
        }
    },
);

watch(
    () => props.parsedLyrics,
    () => {
        lyricRefs.value = {};
    },
);

onMounted(() => {
    window.addEventListener('resize', updateTranslation);
    updateTranslation();
});

onUnmounted(() => {
    window.removeEventListener('resize', updateTranslation);

    if (resumeTimer) {
        clearTimeout(resumeTimer);
        resumeTimer = null;
    }
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col overflow-hidden">
        <!-- Loading -->
        <div
            v-if="state.lyricsLoading"
            class="flex flex-col items-center justify-center py-12 text-muted-foreground"
        >
            <Loader2 class="mb-2 size-6 animate-spin" />
            <p class="text-xs">{{ $t('player.loading') }}</p>
        </div>

        <!-- No track metadata -->
        <div
            v-else-if="!state.metadata.title"
            class="flex flex-col items-center justify-center py-12 text-muted-foreground"
        >
            <Music class="mb-2 size-8 opacity-30" />
            <p class="text-xs">
                {{ $t('radio.stations.requests.no_lyrics') }}
            </p>
        </div>

        <!-- Lyrics not found — show retry -->
        <div
            v-else-if="!state.metadata.lyrics"
            class="flex flex-col items-center justify-center gap-3 py-12 text-muted-foreground"
        >
            <Music class="size-8 opacity-30" />
            <p class="text-xs">
                {{ $t('radio.stations.requests.no_lyrics') }}
            </p>
            <Button
                size="sm"
                variant="outline"
                class="h-7 gap-1.5 text-xs"
                @click="$emit('retryLyrics')"
            >
                <RefreshCw class="size-3" />
                {{ $t('radio.stations.retry') }}
            </Button>
        </div>

        <!-- Lyrics View -->
        <div
            v-else
            class="relative flex h-full min-h-0 flex-col overflow-hidden"
        >
            <!-- Viewport Container -->
            <div
                :class="[
                    isFullscreen
                        ? 'flex min-h-0 flex-1 flex-col md:h-full md:flex-row md:items-center md:gap-8'
                        : 'flex min-h-0 flex-1 flex-col',
                ]"
            >
                <!-- Desktop Fullscreen Left Column (Large Album Cover & Info) -->
                <div
                    v-if="isFullscreen"
                    class="hidden select-text md:flex md:w-80 md:shrink-0 md:flex-col md:items-center md:text-center"
                >
                    <div
                        class="mb-4 size-56 shrink-0 overflow-hidden rounded-2xl border border-border/30 bg-muted shadow-2xl sm:size-64"
                    >
                        <img
                            v-if="artworkSource"
                            :src="artworkSource"
                            :alt="
                                lyricMetadata?.title ||
                                state.metadata.title ||
                                ''
                            "
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center overflow-hidden"
                        >
                            <StationPlaceholderIcon variant="player" />
                        </div>
                    </div>
                    <h2
                        class="text-2xl leading-snug font-extrabold text-foreground"
                    >
                        {{ lyricMetadata?.title || state.metadata.title }}
                    </h2>
                    <p class="mt-1 text-sm font-semibold text-muted-foreground">
                        {{ lyricMetadata?.artist || state.metadata.artist }}
                    </p>
                    <p
                        v-if="lyricMetadata?.album"
                        class="mt-0.5 text-xs text-muted-foreground/80"
                    >
                        {{ lyricMetadata.album }}
                    </p>
                </div>

                <!-- Right Column / Lyric Viewport for Synced Lyrics -->
                <div
                    v-if="parsedLyrics"
                    ref="containerRef"
                    class="relative h-full min-h-0 w-full flex-1 cursor-grab overflow-hidden select-none active:cursor-grabbing"
                    @wheel.prevent="handleWheel"
                    @touchstart="handleTouchStart"
                    @touchmove.prevent="handleTouchMove"
                    @mousedown="handleMouseDown"
                    @mousemove="handleMouseMove"
                    @mouseup="handleMouseUpOrLeave"
                    @mouseleave="handleMouseUpOrLeave"
                >
                    <!-- Top & Bottom Soft Fade Overlays -->
                    <div
                        class="pointer-events-none absolute inset-x-0 top-0 z-10 h-10 bg-gradient-to-b from-background via-background/80 to-transparent"
                    />
                    <div
                        class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-10 bg-gradient-to-t from-background via-background/80 to-transparent"
                    />

                    <!-- Synced LRC Lyrics Canvas -->
                    <div
                        class="absolute right-0 left-0 flex transform-gpu flex-col items-center py-[35%] transition-transform duration-[600ms] ease-[cubic-bezier(0.25,1,0.5,1)]"
                        :class="[isFullscreen ? 'gap-8 px-6' : 'gap-5 px-4']"
                        :style="{
                            transform: `translateY(${translateY}px)`,
                        }"
                    >
                        <div
                            v-for="(line, index) in parsedLyrics"
                            :key="index"
                            :ref="(el) => setLyricRef(el, index)"
                            class="max-w-xl transform-gpu text-center leading-snug tracking-tight transition-all duration-[600ms] ease-[cubic-bezier(0.25,1,0.5,1)] select-none"
                            :class="[
                                index === activeLineIndex
                                    ? isFullscreen
                                        ? 'scale-105 text-2xl font-extrabold opacity-100 blur-none sm:text-3xl'
                                        : 'text-lg font-extrabold opacity-100 blur-none'
                                    : index < activeLineIndex
                                      ? isFullscreen
                                          ? 'text-xl font-semibold opacity-30 blur-[0.5px] sm:text-2xl'
                                          : 'text-base font-semibold opacity-35 blur-[0.5px]'
                                      : isFullscreen
                                        ? 'text-xl font-semibold opacity-45 blur-[0.5px] sm:text-2xl'
                                        : 'text-base font-semibold opacity-50 blur-[0.5px]',
                            ]"
                            :style="{
                                color:
                                    index === activeLineIndex
                                        ? textAccentColor
                                        : 'inherit',
                            }"
                        >
                            {{
                                line.text && line.text.trim()
                                    ? line.text
                                    : '...'
                            }}
                        </div>
                    </div>
                </div>

                <!-- Plain Text Fallback Viewport -->
                <div
                    v-else
                    class="relative min-h-0 flex-1 overflow-y-auto py-3 text-center font-sans text-sm leading-relaxed whitespace-pre-wrap text-foreground selection:bg-primary/20"
                >
                    {{ cleanPlainLyrics }}
                </div>
            </div>
        </div>
    </div>
</template>
