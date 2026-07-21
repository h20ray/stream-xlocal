<script setup lang="ts">
import {
    Pause,
    Play,
    Volume2,
    VolumeX,
    ChevronUp,
    X,
    Music,
    RefreshCw,
    Loader2,
    AlertCircle,
    Maximize2,
    Minimize2,
    BadgeCheck,
    Gem,
} from '@lucide/vue';
import { Headphones } from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import { computed, ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import SongRequestPanel from '@/components/SongRequestPanel.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/components/ui/dialog';
import {
    useArtworkTransition,
    CROSS_FADE_MS,
} from '@/composables/useArtworkTransition';
import { useDockProgress } from '@/composables/useDockProgress';
import { usePlayerStore } from '@/composables/usePlayerStore';
import {
    usePlayerTheme,
    notifyArtworkReady,
} from '@/composables/usePlayerTheme';
import { useRequestPlayedNotification } from '@/composables/useRequestPlayedNotification';

const {
    state,
    pause,
    resume,
    toggleMute,
    setVolume,
    toggleExpanded,
    retryLyrics,
} = usePlayerStore();
const { progressPercent, isVisible: progressVisible } = useDockProgress();
const { accentColor, accentForeground, textAccentColor } = usePlayerTheme();

const { playedRequest, dismiss: dismissPlayed } =
    useRequestPlayedNotification();

const playerRef = ref<HTMLElement | null>(null);

onClickOutside(playerRef, (event) => {
    if (!state.isExpanded || state.isFullscreen) {
        return;
    }

    const target = event.target as HTMLElement;

    if (
        target?.closest('[role="dialog"]') ||
        target?.closest('[data-radix-portal]')
    ) {
        return;
    }

    state.isExpanded = false;
});

const showPlayedModal = computed({
    get: () => playedRequest.value !== null,
    set: (val) => {
        if (!val) {
            dismissPlayed();
        }
    },
});

const isFullscreen = computed({
    get: () => state.isFullscreen,
    set: (val) => {
        state.isFullscreen = val;
    },
});

watch(
    () => state.isExpanded,
    (expanded) => {
        if (!expanded) {
            state.isFullscreen = false;
        }
    },
);

// ── Artwork sources ────────────────────────────────────────────────────────

/**
 * Resolved artwork source for the transition composable.
 *
 * Only resolves when a station is actually loaded — returning null
 * during stop() prevents a spurious transition flash when station
 * and metadata are cleared in sequence.
 */
const artworkSource = computed(() => {
    if (!state.station) {
        return null;
    }

    return state.metadata.artworkUrl ?? state.station.logoUrl ?? null;
});

const fallbackUrl = computed(() => state.station?.logoUrl ?? null);

// ── Bar thumbnail (36px) ───────────────────────────────────────────────────

const barTransition = useArtworkTransition(artworkSource, { fallbackUrl });

barTransition.onReady((url) => notifyArtworkReady(url));

// ── Reset transitions when a new station starts ───────────────────────────
watch(
    () => state.station?.id,
    (newId, oldId) => {
        if (newId !== oldId) {
            barTransition.reset();
        }
    },
);

// ── Volume ────────────────────────────────────────────────────────────────

const volumePercent = computed(() => Math.round(state.volume * 100));

function handleVolumeChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    setVolume(parseFloat(target.value) / 100);
}

// ── Transition durations exposed to CSS ──────────────────────────────────
const crossFadeDuration = `${CROSS_FADE_MS}ms`;

// ── Extra Features Tabs State ─────────────────────────────────────────────
const activeTab = computed({
    get: () => state.activeTab,
    set: (val) => {
        state.activeTab = val;
    },
});
const showingSkeleton = ref(false);

// ── Synced Lyrics (.lrc) Parser & Animator ───────────────────────────────

interface LyricLine {
    time: number;
    text: string;
}

interface LyricMetadata {
    title?: string;
    artist?: string;
    album?: string;
}

const lyricMetadata = computed<LyricMetadata | null>(() => {
    const raw = state.metadata.lyrics;

    if (!raw) {
        return null;
    }

    const metadata: LyricMetadata = {};
    const lines = raw.split('\n');
    const tagRegex = /^\[([a-z]{2,5}):(.*)\]/i;

    for (const line of lines) {
        const match = tagRegex.exec(line.trim());

        if (match) {
            const tag = match[1].toLowerCase();
            const value = match[2].trim();

            if (tag === 'ti') {
                metadata.title = value;
            } else if (tag === 'ar') {
                metadata.artist = value;
            } else if (tag === 'al') {
                metadata.album = value;
            }
        }
    }

    return Object.keys(metadata).length > 0 ? metadata : null;
});

const parsedLyrics = computed<LyricLine[] | null>(() => {
    const raw = state.metadata.lyrics;

    if (!raw) {
        return null;
    }

    // Check if it has timestamps like [00:00.00], [0:00], [00:0], [0:0]
    const hasTimestamps = /\[\d{1,3}:\d{1,2}(?:[.:]\d{2,3})?\]/.test(raw);

    if (!hasTimestamps) {
        return null;
    }

    const lines = raw.split('\n');
    const result: LyricLine[] = [];
    const timeRegex = /\[(\d{1,3}):(\d{1,2})(?:[.:](\d{2,3}))?\]/;

    for (const line of lines) {
        const match = timeRegex.exec(line);

        if (match) {
            const minutes = parseInt(match[1], 10);
            const seconds = parseInt(match[2], 10);
            const msStr = match[3] || '0';
            const milliseconds = parseInt(msStr, 10);
            const time =
                minutes * 60 +
                seconds +
                milliseconds / (msStr.length === 3 ? 1000 : 100);

            let text = line
                .replace(/\[\d{1,3}:\d{1,2}(?:[.:]\d{2,3})?\]/g, '')
                .trim();
            // Clean up glitched "undefined" strings from third-party lyric downloaders
            text = text
                .replace(/\bundefined\b/gi, '')
                .replace(/\s+/g, ' ')
                .trim();

            if (!/^\[[a-z]{2,5}:.*\]/i.test(line.trim())) {
                result.push({ time, text });
            }
        }
    }

    const sorted = result.sort((a, b) => a.time - b.time);

    // If all timestamps are identical (e.g., all 0), treat it as plain text.
    if (sorted.length > 0) {
        const firstTime = sorted[0].time;
        const allSame = sorted.every((line) => line.time === firstTime);

        if (allSame) {
            return null;
        }
    }

    return sorted;
});

const cleanPlainLyrics = computed((): string => {
    const raw = state.metadata.lyrics;

    if (!raw) {
        return '';
    }

    const lines = raw.split('\n');
    const cleanedLines = [];

    for (const line of lines) {
        // Skip metadata tags like [ti:xxx]
        if (/^\[([a-z]{2,5}):(.*)\]/i.test(line.trim())) {
            continue;
        }

        // Strip timestamps like [00:00.00], [00:0], [0:00]
        const cleanedLine = line
            .replace(/\[\d{1,3}:\d{1,2}(?:[.:]\d{2,3})?\]/g, '')
            .trim();
        cleanedLines.push(cleanedLine);
    }

    const cleaned = cleanedLines.join('\n');

    return cleaned
        .replace(/\bundefined\b/gi, '')
        .replace(/[ \t]+/g, ' ')
        .trim();
});

const currentTime = ref(0);
const lyricsOffset = ref(2.0); // Default +2s offset to compensate for stream latency

watch(
    () => state.station?.lyricsSyncOffset,
    (offset) => {
        lyricsOffset.value =
            offset !== undefined && offset !== null ? offset : 2.0;
    },
    { immediate: true },
);
let lyricTimer: ReturnType<typeof setInterval> | null = null;
let skeletonTimer: ReturnType<typeof setTimeout> | null = null;

function adjustOffset(amount: number): void {
    // Clamp between -5.0s and +5.0s
    lyricsOffset.value = Math.max(
        -5.0,
        Math.min(5.0, lyricsOffset.value + amount),
    );
}

function startLyricTimer(): void {
    stopLyricTimer();
    const updateTime = (): void => {
        if (state.metadata.playedAt) {
            currentTime.value = Date.now() / 1000 - state.metadata.playedAt;
        }
    };
    updateTime();
    lyricTimer = setInterval(updateTime, 200);
}

function stopLyricTimer(): void {
    if (lyricTimer) {
        clearInterval(lyricTimer);
        lyricTimer = null;
    }
}

watch(
    () =>
        [
            state.isExpanded,
            activeTab.value,
            state.isPlaying,
            state.metadata.playedAt,
        ] as const,
    ([expanded, tab, isPlaying, playedAt]) => {
        if (expanded && tab === 'lyrics' && isPlaying && playedAt) {
            startLyricTimer();
        } else {
            stopLyricTimer();
        }
    },
    { immediate: true },
);

const activeLineIndex = computed(() => {
    if (!parsedLyrics.value) {
        return -1;
    }

    const time = currentTime.value + lyricsOffset.value;
    let active = -1;

    for (let i = 0; i < parsedLyrics.value.length; i++) {
        if (parsedLyrics.value[i].time <= time) {
            active = i;
        } else {
            break;
        }
    }

    return active;
});

const lyricRefs = ref<Record<number, HTMLElement>>({});

const setLyricRef = (el: any, index: number) => {
    if (el) {
        lyricRefs.value[index] = el;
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
    }, 5000); // Resume auto-scrolling after 5 seconds of inactivity
}

function handleWheel(event: WheelEvent) {
    if (!parsedLyrics.value || parsedLyrics.value.length === 0) {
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
    if (!parsedLyrics.value || parsedLyrics.value.length === 0) {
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

    if (container && parsedLyrics.value && parsedLyrics.value.length > 0) {
        const index = activeLineIndex.value !== -1 ? activeLineIndex.value : 0;
        const el = lyricRefs.value[index];

        if (el) {
            const containerHeight = container.clientHeight;
            const elOffsetTop = el.offsetTop;
            const elHeight = el.clientHeight;

            const baseTranslateY =
                containerHeight / 2 - elOffsetTop - elHeight / 2;

            const firstEl = lyricRefs.value[0];
            const lastEl = lyricRefs.value[parsedLyrics.value.length - 1];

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

watch([activeLineIndex, isFullscreen, parsedLyrics], () => {
    // If the user is scrolling, do not auto-scroll the view until they release/idle
    if (!isUserScrolling.value) {
        updateTranslation();
    }
});

watch(
    () => parsedLyrics.value,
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
    stopLyricTimer();

    if (skeletonTimer) {
        clearTimeout(skeletonTimer);
        skeletonTimer = null;
    }

    if (resumeTimer) {
        clearTimeout(resumeTimer);
        resumeTimer = null;
    }
});

// When expanded is toggled, if we switch to requests, set the correct default tab
watch(
    () => state.isExpanded,
    (expanded) => {
        if (expanded) {
            showingSkeleton.value = true;

            if (skeletonTimer) {
                clearTimeout(skeletonTimer);
            }

            skeletonTimer = setTimeout(() => {
                showingSkeleton.value = false;
                skeletonTimer = null;
            }, 300);

            // Set default tab based on what's available, keeping the current tab if it's supported
            const currentTabSupported =
                (activeTab.value === 'lyrics' &&
                    state.station?.lyricsEnabled) ||
                (activeTab.value === 'requests' &&
                    state.station?.supportsRequests);

            if (!currentTabSupported) {
                if (state.station?.lyricsEnabled) {
                    activeTab.value = 'lyrics';
                } else if (state.station?.supportsRequests) {
                    activeTab.value = 'requests';
                }
            }
        }
    },
);

function handleBarClick(): void {
    if (state.station?.lyricsEnabled || state.station?.supportsRequests) {
        toggleExpanded();
    }
}
</script>

<template>
    <div
        ref="playerRef"
        :class="[
            isFullscreen
                ? 'absolute inset-x-0 top-16 bottom-0 z-40 flex flex-col overflow-hidden bg-background/98 backdrop-blur-xl transition-[height,top,left,right,bottom] duration-300 md:rounded-b-xl'
                : 'relative shrink-0 overflow-hidden border-t border-sidebar-border/70 bg-background/95 backdrop-blur-md transition-[height] duration-300 md:rounded-b-xl',
        ]"
        :style="{
            height: isFullscreen ? 'auto' : state.isExpanded ? '380px' : '56px',
        }"
    >
        <!-- Expanded panel containing Lyrics or Requests -->
        <div
            v-if="state.isExpanded"
            :class="[
                'absolute top-0 right-0 bottom-14 left-0 flex min-h-0 flex-col border-b border-sidebar-border/50 transition-all duration-300',
                isFullscreen
                    ? 'px-6 pt-6 pb-2 md:px-12 md:pt-8 md:pb-3'
                    : 'px-4 pt-4 pb-2',
            ]"
        >
            <!-- Tabs header -->
            <div class="mb-3 flex items-center justify-between border-b pb-2">
                <div class="flex items-center gap-2">
                    <Button
                        v-if="state.station?.lyricsEnabled"
                        size="sm"
                        class="h-8"
                        :variant="activeTab === 'lyrics' ? 'default' : 'ghost'"
                        @click="activeTab = 'lyrics'"
                    >
                        {{ $t('radio.stations.tab_lyrics') }}
                    </Button>
                    <Button
                        v-if="state.station?.supportsRequests"
                        size="sm"
                        class="h-8"
                        :variant="
                            activeTab === 'requests' ? 'default' : 'ghost'
                        "
                        @click="activeTab = 'requests'"
                    >
                        {{ $t('radio.stations.song_requests') }}
                    </Button>
                </div>

                <div class="flex items-center gap-1.5">
                    <!-- Lyrics Sync Offset Controller -->
                    <div
                        v-if="activeTab === 'lyrics' && parsedLyrics"
                        class="mr-1 flex h-7 shrink-0 items-center gap-1.5 rounded-full border border-border/40 bg-muted/80 px-2.5 py-0.5 text-xs text-muted-foreground shadow-xs transition-all select-none hover:bg-muted"
                    >
                        <span
                            class="text-[8px] font-semibold tracking-wider uppercase opacity-85"
                            >Sync</span
                        >
                        <button
                            class="flex size-4 items-center justify-center rounded-full text-xs leading-none font-bold transition-all hover:bg-accent hover:text-accent-foreground active:scale-90"
                            @click="adjustOffset(-1)"
                        >
                            -
                        </button>
                        <span
                            class="min-w-[1.25rem] text-center font-mono text-[11px] font-bold text-foreground"
                        >
                            {{ lyricsOffset > 0 ? '+' : ''
                            }}{{ lyricsOffset.toFixed(0) }}s
                        </span>
                        <button
                            class="flex size-4 items-center justify-center rounded-full text-xs leading-none font-bold transition-all hover:bg-accent hover:text-accent-foreground active:scale-90"
                            @click="adjustOffset(1)"
                        >
                            +
                        </button>
                    </div>

                    <!-- Fullscreen Toggle Button -->
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="h-8 w-8 rounded-lg text-muted-foreground transition-colors hover:bg-accent/50 hover:text-foreground"
                        :title="
                            isFullscreen
                                ? $t('player.exit_fullscreen')
                                : $t('player.enter_fullscreen')
                        "
                        @click="isFullscreen = !isFullscreen"
                    >
                        <Minimize2 v-if="isFullscreen" class="size-4" />
                        <Maximize2 v-else class="size-4" />
                    </Button>

                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="h-8 w-8"
                        :aria-label="$t('player.collapse')"
                        @click="toggleExpanded()"
                    >
                        <X class="size-4" />
                    </Button>
                </div>
            </div>

            <!-- Content Area -->
            <div class="relative min-h-0 flex-1">
                <!-- Skeleton Loader (shown during height transition) -->
                <div
                    v-if="showingSkeleton"
                    class="absolute inset-0 flex animate-pulse flex-col gap-3 py-2"
                >
                    <template v-if="activeTab === 'lyrics'">
                        <div
                            class="mx-auto mt-4 h-4 w-2/3 rounded bg-muted"
                        ></div>
                        <div class="mx-auto h-4 w-1/2 rounded bg-muted"></div>
                        <div class="mx-auto h-4 w-3/4 rounded bg-muted"></div>
                        <div class="mx-auto h-4 w-2/5 rounded bg-muted"></div>
                        <div class="mx-auto h-4 w-3/5 rounded bg-muted"></div>
                        <div class="mx-auto h-4 w-1/2 rounded bg-muted"></div>
                    </template>
                    <template v-else>
                        <div class="mb-2 flex gap-2">
                            <div class="h-8 flex-1 rounded bg-muted"></div>
                            <div class="h-8 w-8 rounded bg-muted"></div>
                        </div>
                        <div
                            class="divide-y divide-border/50 rounded-lg border bg-card/50"
                        >
                            <div
                                v-for="i in 3"
                                :key="i"
                                class="flex items-center justify-between p-3"
                            >
                                <div class="flex-1 space-y-2">
                                    <div
                                        class="h-3 w-1/3 rounded bg-muted"
                                    ></div>
                                    <div
                                        class="h-2 w-1/4 rounded bg-muted"
                                    ></div>
                                </div>
                                <div class="h-7 w-16 rounded bg-muted"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Actual Content (shown after height transition completes) -->
                <div v-else class="h-full overflow-y-auto pr-1">
                    <!-- Lyrics Tab -->
                    <div v-if="activeTab === 'lyrics'" class="h-full">
                        <!-- Loading -->
                        <div
                            v-if="state.lyricsLoading"
                            class="flex flex-col items-center justify-center py-12 text-muted-foreground"
                        >
                            <Loader2 class="mb-2 size-6 animate-spin" />
                            <p class="text-xs">{{ $t('player.loading') }}</p>
                        </div>
                        <!-- No track playing yet -->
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
                                @click="retryLyrics"
                            >
                                <RefreshCw class="size-3" />
                                {{ $t('radio.stations.retry') }}
                            </Button>
                        </div>
                        <!-- Lyrics found -->
                        <div
                            v-else
                            class="relative flex h-full min-h-0 flex-col overflow-hidden"
                        >
                            <!-- Synced LRC Lyrics Viewport (Outer) -->
                            <div
                                ref="containerRef"
                                v-if="parsedLyrics"
                                :class="[
                                    'relative w-full cursor-grab overflow-hidden select-none active:cursor-grabbing',
                                    isFullscreen ? 'flex-1' : 'h-[280px]',
                                ]"
                                @wheel.prevent="handleWheel"
                                @touchstart="handleTouchStart"
                                @touchmove.prevent="handleTouchMove"
                                @mousedown="handleMouseDown"
                                @mousemove="handleMouseMove"
                                @mouseup="handleMouseUpOrLeave"
                                @mouseleave="handleMouseUpOrLeave"
                            >
                                <!-- Synced LRC Lyrics Canvas (Inner container that actually translates) -->
                                <div
                                    class="absolute right-0 left-0 flex transform-gpu flex-col items-center transition-transform duration-[600ms] ease-[cubic-bezier(0.25,1,0.5,1)]"
                                    :class="[
                                        isFullscreen
                                            ? 'gap-10 px-6 py-[25vh]'
                                            : 'gap-6 px-4 py-[140px]',
                                    ]"
                                    :style="{
                                        transform: `translateY(${translateY}px)`,
                                    }"
                                >
                                    <!-- Lyrics Metadata Header -->
                                    <div
                                        v-if="lyricMetadata"
                                        class="mb-6 flex flex-col items-center space-y-1.5 text-center select-text"
                                    >
                                        <!-- Album Art instead of "Lyrics Info" text -->
                                        <div
                                            class="mb-1.5 size-28 shrink-0 overflow-hidden rounded-xl bg-muted shadow-md"
                                        >
                                            <img
                                                v-if="artworkSource"
                                                :src="artworkSource"
                                                :alt="lyricMetadata.title || ''"
                                                class="size-full object-cover"
                                            />
                                            <div
                                                v-else
                                                class="flex size-full items-center justify-center border"
                                            >
                                                <Music
                                                    class="size-10 text-muted-foreground/30"
                                                />
                                            </div>
                                        </div>
                                        <p
                                            class="text-lg leading-snug font-bold text-foreground"
                                        >
                                            {{ lyricMetadata.title }}
                                        </p>
                                        <p
                                            v-if="lyricMetadata.album"
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ lyricMetadata.album }}
                                        </p>
                                        <p
                                            class="text-xs font-semibold text-muted-foreground"
                                        >
                                            {{ lyricMetadata.artist }}
                                        </p>
                                    </div>

                                    <div
                                        v-for="(line, index) in parsedLyrics"
                                        :key="index"
                                        :ref="(el) => setLyricRef(el, index)"
                                        class="max-w-lg transform-gpu text-center leading-snug tracking-tight transition-all duration-[600ms] ease-[cubic-bezier(0.25,1,0.5,1)] select-none"
                                        :class="[
                                            index === activeLineIndex
                                                ? isFullscreen
                                                    ? 'text-2xl font-extrabold opacity-100 blur-none'
                                                    : 'text-lg font-extrabold opacity-100 blur-none'
                                                : index < activeLineIndex
                                                  ? isFullscreen
                                                      ? 'text-2xl font-semibold opacity-20 blur-[1px]'
                                                      : 'text-lg font-semibold opacity-30 blur-[0.5px]'
                                                  : isFullscreen
                                                    ? 'text-2xl font-semibold opacity-40 blur-[1px]'
                                                    : 'text-lg font-semibold opacity-45 blur-[0.5px]',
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
                            <!-- Fallback: Plain Text Lyrics -->
                            <div
                                v-else
                                class="h-full overflow-y-auto py-2 text-center font-sans text-sm leading-relaxed whitespace-pre-wrap text-foreground selection:bg-primary/20"
                            >
                                <!-- Lyrics Metadata Header -->
                                <div
                                    v-if="lyricMetadata"
                                    class="mb-6 flex flex-col items-center space-y-1.5 border-b border-border/10 pb-4 text-center opacity-80"
                                >
                                    <!-- Album Art instead of "Lyrics Info" text -->
                                    <div
                                        class="mb-1.5 size-28 shrink-0 overflow-hidden rounded-xl bg-muted shadow-md"
                                    >
                                        <img
                                            v-if="artworkSource"
                                            :src="artworkSource"
                                            :alt="lyricMetadata.title || ''"
                                            class="size-full object-cover"
                                        />
                                        <div
                                            v-else
                                            class="flex size-full items-center justify-center border"
                                        >
                                            <Music
                                                class="size-10 text-muted-foreground/30"
                                            />
                                        </div>
                                    </div>
                                    <p
                                        class="text-base font-bold text-foreground"
                                    >
                                        {{ lyricMetadata.title }}
                                    </p>
                                    <p
                                        v-if="lyricMetadata.album"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ lyricMetadata.album }}
                                    </p>
                                    <p
                                        class="text-xs font-semibold text-muted-foreground"
                                    >
                                        {{ lyricMetadata.artist }}
                                    </p>
                                </div>
                                {{ cleanPlainLyrics }}
                            </div>
                        </div>
                    </div>

                    <!-- Requests Tab -->
                    <div v-if="activeTab === 'requests'" class="space-y-4">
                        <SongRequestPanel
                            v-if="state.station"
                            :station-id="state.station.id"
                            :station-name="state.station.name"
                            :station-slug="state.station.slug"
                            :station-logo-url="state.station.logoUrl"
                            :api-base-url="state.station.apiBaseUrl"
                            :station-identifier="
                                state.station.stationIdentifier
                            "
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Player Bar (56px h-14) -->
        <div
            class="absolute right-0 bottom-0 left-0 flex h-14 items-center px-4 sm:px-6"
        >
            <!-- Progress bar (top edge) -->
            <div
                v-if="progressVisible"
                class="absolute top-0 right-0 left-0 h-0.5 transition-all duration-1000 ease-linear"
                :style="{
                    width: progressPercent + '%',
                    backgroundColor: accentColor,
                }"
            />

            <!-- Left: artwork thumbnail + track info -->
            <div
                class="flex min-w-0 flex-1 items-center gap-3 select-none"
                :class="{
                    'cursor-pointer transition-opacity hover:opacity-85':
                        state.station?.lyricsEnabled ||
                        state.station?.supportsRequests,
                }"
                @click="handleBarClick"
            >
                <div
                    class="relative size-9 shrink-0 overflow-hidden rounded-md bg-muted"
                >
                    <!-- Layer A -->
                    <img
                        v-if="barTransition.layerA.value"
                        :src="barTransition.layerA.value"
                        :alt="state.station?.name ?? ''"
                        class="absolute inset-0 size-full object-cover"
                        :style="{
                            opacity:
                                barTransition.activeLayer.value === 'a' ? 1 : 0,
                            transition: `opacity ${barTransition.isTransitioning.value ? crossFadeDuration : '0ms'} ease-in-out`,
                            willChange: 'opacity',
                        }"
                        aria-hidden="true"
                    />
                    <!-- Layer B -->
                    <img
                        v-if="barTransition.layerB.value"
                        :src="barTransition.layerB.value"
                        :alt="state.station?.name ?? ''"
                        class="absolute inset-0 size-full object-cover"
                        :style="{
                            opacity:
                                barTransition.activeLayer.value === 'b' ? 1 : 0,
                            transition: `opacity ${barTransition.isTransitioning.value ? crossFadeDuration : '0ms'} ease-in-out`,
                            willChange: 'opacity',
                        }"
                        aria-hidden="true"
                    />
                    <!-- Placeholder icon -->
                    <div
                        v-if="
                            !barTransition.layerA.value &&
                            !barTransition.layerB.value
                        "
                        class="flex size-full items-center justify-center"
                    >
                        <Music class="size-4 text-muted-foreground" />
                    </div>
                </div>

                <!-- Track info / error -->
                <div class="min-w-0">
                    <div class="flex min-w-0 items-center gap-1">
                        <p class="truncate text-sm font-medium">
                            {{ state.station?.name }}
                        </p>
                        <BadgeCheck
                            v-if="state.station?.isVerified"
                            class="size-3.5 shrink-0 text-blue-400"
                        />
                        <Gem
                            v-else-if="state.station?.isPremium"
                            class="size-3.5 shrink-0 text-purple-400"
                        />
                    </div>
                    <p
                        v-if="state.error"
                        class="flex items-center gap-1 truncate text-xs text-destructive"
                    >
                        <AlertCircle class="size-3 shrink-0" />
                        {{ state.error }}
                    </p>
                    <p
                        v-else-if="state.metadata?.title"
                        class="truncate text-xs text-muted-foreground"
                    >
                        {{
                            state.metadata.artist
                                ? `${state.metadata.artist} — `
                                : ''
                        }}{{ state.metadata.title }}
                    </p>
                    <p
                        v-else-if="state.isLoading"
                        class="text-xs text-muted-foreground"
                    >
                        {{ $t('player.loading') }}
                    </p>
                </div>
            </div>

            <!-- Right: controls -->
            <div class="flex items-center gap-1">
                <Button
                    variant="ghost"
                    size="icon-sm"
                    class="hidden sm:inline-flex"
                    :aria-label="
                        state.isMuted ? $t('player.unmute') : $t('player.mute')
                    "
                    @click="toggleMute()"
                >
                    <VolumeX v-if="state.isMuted" class="size-4" />
                    <Volume2 v-else class="size-4" />
                </Button>

                <input
                    type="range"
                    min="0"
                    max="100"
                    :value="volumePercent"
                    :aria-label="$t('player.volume')"
                    class="hidden h-1 w-20 cursor-pointer appearance-none rounded-full bg-muted sm:block [&::-webkit-slider-thumb]:size-3 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-foreground"
                    :style="{ accentColor }"
                    @input="handleVolumeChange"
                />

                <Button
                    variant="default"
                    size="icon"
                    class="play-btn-accent rounded-full"
                    :aria-label="
                        state.isPlaying ? $t('player.pause') : $t('player.play')
                    "
                    :style="{
                        '--player-accent': accentColor,
                        '--player-accent-foreground': accentForeground,
                    }"
                    @click="state.isPlaying ? pause() : resume()"
                >
                    <Pause
                        v-if="state.isPlaying"
                        class="size-4"
                        fill="currentColor"
                    />
                    <Play
                        v-else
                        class="size-4 translate-x-px"
                        fill="currentColor"
                    />
                </Button>

                <!-- Expand button: only shown if station has lyrics or supports song requests -->
                <Button
                    v-if="
                        state.station?.lyricsEnabled ||
                        state.station?.supportsRequests
                    "
                    variant="ghost"
                    size="icon-sm"
                    class="hidden sm:inline-flex"
                    :aria-label="
                        state.isExpanded
                            ? $t('player.collapse')
                            : $t('player.expand')
                    "
                    @click="toggleExpanded()"
                >
                    <ChevronUp
                        class="size-4 transition-transform duration-300"
                        :class="{ 'rotate-180': state.isExpanded }"
                    />
                </Button>
            </div>
        </div>

        <!-- Played Request Dialog Modal -->
        <Dialog v-model:open="showPlayedModal">
            <DialogContent
                class="z-50 rounded-2xl border border-border/50 bg-background/95 p-6 text-center shadow-2xl backdrop-blur-md sm:max-w-md"
            >
                <DialogHeader class="flex flex-col items-center gap-2">
                    <div
                        class="relative mb-4 flex h-20 w-20 items-center justify-center rounded-full"
                    >
                        <!-- Pulse Ring Background -->
                        <span
                            class="absolute inset-0 animate-ping rounded-full bg-primary/20"
                        ></span>

                        <!-- Station Logo Image or fallback Headphones Icon -->
                        <div
                            class="relative z-10 flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted shadow-lg"
                        >
                            <img
                                v-if="
                                    playedRequest?.stationLogoUrl ||
                                    (state.station &&
                                        String(state.station.id) ===
                                            String(playedRequest?.stationId) &&
                                        state.station.logoUrl)
                                "
                                :src="
                                    playedRequest?.stationLogoUrl ||
                                    state.station?.logoUrl ||
                                    ''
                                "
                                :alt="playedRequest?.stationName"
                                class="size-full animate-pulse object-cover"
                            />
                            <Headphones v-else class="h-10 w-10 text-primary" />
                        </div>
                    </div>

                    <DialogTitle
                        class="text-xl font-bold tracking-tight text-foreground"
                    >
                        {{
                            playedRequest?.isPastPlayed
                                ? 'Your Request Has Been Played!'
                                : 'Your Request is Now Playing!'
                        }}
                    </DialogTitle>
                    <DialogDescription
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        <template v-if="playedRequest?.isPastPlayed">
                            Your requested song was played on
                            <span class="font-semibold text-foreground">{{
                                playedRequest?.stationName
                            }}</span
                            >.
                        </template>
                        <template v-else>
                            Tuned in to
                            <span class="font-semibold text-foreground">{{
                                playedRequest?.stationName
                            }}</span
                            >. Enjoy the vibe!
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div class="my-6 flex flex-col items-center gap-4">
                    <div
                        class="group relative h-28 w-28 shrink-0 overflow-hidden rounded-lg border border-border/40 bg-muted shadow-lg"
                    >
                        <img
                            v-if="playedRequest?.artworkUrl"
                            :src="playedRequest.artworkUrl"
                            :alt="playedRequest.title"
                            class="size-full transform rounded-lg object-cover transition-transform group-hover:scale-105"
                        />
                        <Music
                            v-else
                            class="absolute inset-0 m-auto h-12 w-12 text-muted-foreground/30"
                        />
                    </div>

                    <div class="w-full min-w-0 text-center">
                        <h3
                            class="truncate px-4 text-base font-bold text-foreground"
                        >
                            {{ playedRequest?.title }}
                        </h3>
                        <p class="mt-1 truncate text-sm text-muted-foreground">
                            {{ playedRequest?.artist }}
                        </p>
                    </div>
                </div>

                <DialogFooter class="flex sm:justify-center">
                    <Button
                        class="w-full px-8 sm:w-auto"
                        @click="showPlayedModal = false"
                    >
                        Awesome!
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>

<style scoped>
/* ── Premium Play Button Accent Transition ────────────────────────────────── */
.play-btn-accent {
    background-color: var(--player-accent, var(--primary)) !important;
    color: var(
        --player-accent-foreground,
        var(--primary-foreground)
    ) !important;
    transition:
        background-color 500ms ease-in-out,
        color 500ms ease-in-out,
        opacity 200ms ease-in-out,
        transform 200ms ease-out !important;
}
.play-btn-accent:hover {
    opacity: 0.9;
}
.play-btn-accent:active {
    transform: scale(0.95);
}
</style>
