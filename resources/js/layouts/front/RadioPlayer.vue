<script setup lang="ts">
import { Pause, Play, Volume2, VolumeX, ChevronUp, X, Music, RefreshCw, Loader2, AlertCircle, Maximize2, Minimize2 } from '@lucide/vue';
import { computed, ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { Button } from '@/components/ui/button';
import { useArtworkTransition, CROSS_FADE_MS } from '@/composables/useArtworkTransition';
import { useDockProgress } from '@/composables/useDockProgress';
import { usePlayerStore } from '@/composables/usePlayerStore';
import { usePlayerTheme, notifyArtworkReady } from '@/composables/usePlayerTheme';
import { translate } from '@/lib/i18n';
import { requests as requestsRoute, submitRequest as submitRequestRoute } from '@/routes/radio';

const { state, pause, resume, toggleMute, setVolume, toggleExpanded, retryLyrics } = usePlayerStore();
const { progressPercent, isVisible: progressVisible } = useDockProgress();
const { accentColor, accentForeground } = usePlayerTheme();

const isFullscreen = computed({
    get: () => state.isFullscreen,
    set: (val) => {
        state.isFullscreen = val;
    }
});

watch(
    () => state.isExpanded,
    (expanded) => {
        if (!expanded) {
            state.isFullscreen = false;
        }
    }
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
            // Clear stale requests data from the previous station
            requestableSongsList.value = [];
            searchQuery.value = '';
            requestError.value = null;
            requestSuccess.value = null;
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
const activeTab = ref<'lyrics' | 'requests'>('lyrics');
const searchQuery = ref('');
const loadingSongs = ref(false);
const requestingSongId = ref<string | null>(null);
const requestError = ref<string | null>(null);
const requestSuccess = ref<string | null>(null);
const requestableSongsList = ref<Array<{ request_id: string; title: string; artist: string }>>([]);
const showingSkeleton = ref(false);

const filteredSongs = computed(() => {
    const q = searchQuery.value.toLowerCase().trim();

    if (!q) {
        return requestableSongsList.value;
    }

    return requestableSongsList.value.filter(
        (s) => s.title.toLowerCase().includes(q) || s.artist.toLowerCase().includes(q)
    );
});

// ── Synced Lyrics (.lrc) Parser & Animator ───────────────────────────────

interface LyricLine {
    time: number;
    text: string;
}

const parsedLyrics = computed<LyricLine[] | null>(() => {
    const raw = state.metadata.lyrics;

    if (!raw) {
        return null;
    }

    // Check if it has timestamps like [00:00.00] or [00:00]
    const hasTimestamps = /\[\d{2}:\d{2}(?:\.\d{2,3})?\]/.test(raw);

    if (!hasTimestamps) {
        return null;
    }

    const lines = raw.split('\n');
    const result: LyricLine[] = [];
    const timeRegex = /\[(\d{2}):(\d{2})(?:\.(\d{2,3}))?\]/;

    for (const line of lines) {
        const match = timeRegex.exec(line);

        if (match) {
            const minutes = parseInt(match[1], 10);
            const seconds = parseInt(match[2], 10);
            const msStr = match[3] || '0';
            const milliseconds = parseInt(msStr, 10);
            const time = minutes * 60 + seconds + (milliseconds / (msStr.length === 3 ? 1000 : 100));
            
            let text = line.replace(/\[\d{2}:\d{2}(?:\.\d{2,3})?\]/g, '').trim();
            // Clean up glitched "undefined" strings from third-party lyric downloaders
            text = text.replace(/\bundefined\b/gi, '').replace(/\s+/g, ' ').trim();

            result.push({ time, text });
        }
    }

    const sorted = result.sort((a, b) => a.time - b.time);

    return sorted;
});

const cleanPlainLyrics = computed((): string => {
    const raw = state.metadata.lyrics;

    if (!raw) {
        return '';
    }

    return raw.replace(/\bundefined\b/gi, '').replace(/[ \t]+/g, ' ').trim();
});

const currentTime = ref(0);
const lyricsOffset = ref(2.0); // Default +2s offset to compensate for stream latency
let lyricTimer: ReturnType<typeof setInterval> | null = null;
let skeletonTimer: ReturnType<typeof setTimeout> | null = null;

function adjustOffset(amount: number): void {
    // Clamp between -5.0s and +5.0s
    lyricsOffset.value = Math.max(-5.0, Math.min(5.0, lyricsOffset.value + amount));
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
    () => [state.isExpanded, activeTab.value, state.isPlaying, state.metadata.playedAt] as const,
    ([expanded, tab, isPlaying, playedAt]) => {
        if (expanded && tab === 'lyrics' && isPlaying && playedAt) {
            startLyricTimer();
        } else {
            stopLyricTimer();
        }
    },
    { immediate: true }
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

const updateTranslation = async () => {
    await nextTick();
    const index = activeLineIndex.value !== -1 ? activeLineIndex.value : 0;
    const container = containerRef.value;

    if (container && parsedLyrics.value && parsedLyrics.value.length > 0) {
        const el = lyricRefs.value[index];

        if (el) {
            const containerHeight = container.clientHeight;
            const elOffsetTop = el.offsetTop;
            const elHeight = el.clientHeight;
            translateY.value = (containerHeight / 2) - elOffsetTop - (elHeight / 2);
        }
    } else {
        translateY.value = 0;
    }
};

watch([activeLineIndex, isFullscreen, parsedLyrics], () => {
    updateTranslation();
});

watch(
    () => parsedLyrics.value,
    () => {
        lyricRefs.value = {};
    }
);

onMounted(() => {
    window.addEventListener('resize', updateTranslation);
    // Initial calculation
    updateTranslation();
});

onUnmounted(() => {
    window.removeEventListener('resize', updateTranslation);
    stopLyricTimer();

    if (skeletonTimer) {
        clearTimeout(skeletonTimer);
        skeletonTimer = null;
    }
});

async function loadRequestableSongs(): Promise<void> {
    if (!state.station) {
        return;
    }

    loadingSongs.value = true;
    requestError.value = null;
    requestSuccess.value = null;

    try {
        const res = await fetch(requestsRoute.url(state.station.id));

        if (res.ok) {
            requestableSongsList.value = await res.json();
        }
    } catch {
        requestError.value = translate('radio.stations.requests.failed_load');
    } finally {
        loadingSongs.value = false;
    }
}

async function submitSongRequest(songId: string): Promise<void> {
    if (!state.station) {
        return;
    }

    requestingSongId.value = songId;
    requestError.value = null;
    requestSuccess.value = null;

    try {
        const res = await fetch(submitRequestRoute.url(state.station.id), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify({ request_id: songId }),
        });
        const data = await res.json();

        if (res.ok && data.success) {
            requestSuccess.value = translate('radio.stations.requests.request_success');
        } else {
            requestError.value = data.error || translate('radio.stations.requests.failed_request');
        }
    } catch {
        requestError.value = translate('radio.stations.requests.failed_request');
    } finally {
        requestingSongId.value = null;
    }
}

// When expanded is toggled, if we switch to requests and list is empty, load it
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

            // Set default tab based on what's available
            if (state.station?.lyricsEnabled) {
                activeTab.value = 'lyrics';
            } else if (state.station?.supportsRequests) {
                activeTab.value = 'requests';
            }

            if (activeTab.value === 'requests' && requestableSongsList.value.length === 0) {
                loadRequestableSongs();
            }
        } else {
            // Clear feedback messages when panel closes
            requestError.value = null;
            requestSuccess.value = null;
        }
    }
);

watch(activeTab, (tab) => {
    // Clear feedback messages when switching tabs
    requestError.value = null;
    requestSuccess.value = null;

    if (tab === 'requests' && requestableSongsList.value.length === 0) {
        loadRequestableSongs();
    }
});

function handleBarClick(): void {
    if (state.station?.lyricsEnabled || state.station?.supportsRequests) {
        toggleExpanded();
    }
}
</script>

<template>
    <div
        :class="[
            isFullscreen 
                ? 'absolute inset-x-0 bottom-0 top-16 z-40 bg-background/98 backdrop-blur-xl overflow-hidden flex flex-col transition-[height,top,left,right,bottom] duration-300 md:rounded-b-xl' 
                : 'relative shrink-0 border-t border-sidebar-border/70 bg-background/95 backdrop-blur-md transition-[height] duration-300 md:rounded-b-xl overflow-hidden'
        ]"
        :style="{ height: isFullscreen ? 'auto' : (state.isExpanded ? '380px' : '56px') }"
    >
        <!-- Expanded panel containing Lyrics or Requests -->
        <div
            v-if="state.isExpanded"
            :class="[
                'absolute top-0 bottom-14 left-0 right-0 flex flex-col min-h-0 border-b border-sidebar-border/50 transition-all duration-300',
                isFullscreen ? 'p-6 md:p-12' : 'p-4'
            ]"
        >
            <!-- Tabs header -->
            <div class="flex items-center justify-between border-b pb-2 mb-3">
                <div class="flex gap-2 items-center">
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
                        :variant="activeTab === 'requests' ? 'default' : 'ghost'"
                        @click="activeTab = 'requests'"
                    >
                        {{ $t('radio.stations.song_requests') }}
                    </Button>
                </div>

                <div class="flex items-center gap-1.5">
                    <!-- Lyrics Sync Offset Controller -->
                    <div v-if="activeTab === 'lyrics' && parsedLyrics" class="flex items-center gap-1.5 px-2.5 py-0.5 bg-muted/80 hover:bg-muted border border-border/40 rounded-full text-xs text-muted-foreground select-none transition-all shadow-xs shrink-0 mr-1 h-7">
                        <span class="font-semibold text-[8px] uppercase tracking-wider opacity-85">Sync</span>
                        <button 
                            class="size-4 flex items-center justify-center rounded-full hover:bg-accent hover:text-accent-foreground font-bold text-xs leading-none transition-all active:scale-90" 
                            @click="adjustOffset(-1)"
                        >
                            -
                        </button>
                        <span class="font-mono font-bold text-foreground min-w-[1.25rem] text-center text-[11px]">
                            {{ lyricsOffset > 0 ? '+' : '' }}{{ lyricsOffset.toFixed(0) }}s
                        </span>
                        <button 
                            class="size-4 flex items-center justify-center rounded-full hover:bg-accent hover:text-accent-foreground font-bold text-xs leading-none transition-all active:scale-90" 
                            @click="adjustOffset(1)"
                        >
                            +
                        </button>
                    </div>

                    <!-- Fullscreen Toggle Button -->
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="h-8 w-8 text-muted-foreground hover:text-foreground hover:bg-accent/50 rounded-lg transition-colors"
                        :title="isFullscreen ? $t('player.exit_fullscreen') : $t('player.enter_fullscreen')"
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
            <div class="flex-1 min-h-0 relative">
                <!-- Skeleton Loader (shown during height transition) -->
                <div v-if="showingSkeleton" class="absolute inset-0 flex flex-col gap-3 py-2 animate-pulse">
                    <template v-if="activeTab === 'lyrics'">
                        <div class="h-4 bg-muted rounded w-2/3 mx-auto mt-4"></div>
                        <div class="h-4 bg-muted rounded w-1/2 mx-auto"></div>
                        <div class="h-4 bg-muted rounded w-3/4 mx-auto"></div>
                        <div class="h-4 bg-muted rounded w-2/5 mx-auto"></div>
                        <div class="h-4 bg-muted rounded w-3/5 mx-auto"></div>
                        <div class="h-4 bg-muted rounded w-1/2 mx-auto"></div>
                    </template>
                    <template v-else>
                        <div class="flex gap-2 mb-2">
                            <div class="h-8 bg-muted rounded flex-1"></div>
                            <div class="h-8 bg-muted rounded w-8"></div>
                        </div>
                        <div class="border rounded-lg bg-card/50 divide-y divide-border/50">
                            <div v-for="i in 3" :key="i" class="flex justify-between items-center p-3">
                                <div class="space-y-2 flex-1">
                                    <div class="h-3 bg-muted rounded w-1/3"></div>
                                    <div class="h-2 bg-muted rounded w-1/4"></div>
                                </div>
                                <div class="h-7 bg-muted rounded w-16"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Actual Content (shown after height transition completes) -->
                <div v-else class="h-full overflow-y-auto pr-1">
                    <!-- Lyrics Tab -->
                    <div v-if="activeTab === 'lyrics'" class="h-full">
                        <!-- Loading -->
                        <div v-if="state.lyricsLoading" class="flex flex-col items-center justify-center py-12 text-muted-foreground">
                            <Loader2 class="size-6 animate-spin mb-2" />
                            <p class="text-xs">{{ $t('player.loading') }}</p>
                        </div>
                        <!-- No track playing yet -->
                        <div v-else-if="!state.metadata.title" class="flex flex-col items-center justify-center py-12 text-muted-foreground">
                            <Music class="size-8 mb-2 opacity-30" />
                            <p class="text-xs">{{ $t('radio.stations.requests.no_lyrics') }}</p>
                        </div>
                        <!-- Lyrics not found — show retry -->
                        <div v-else-if="!state.metadata.lyrics" class="flex flex-col items-center justify-center py-12 gap-3 text-muted-foreground">
                            <Music class="size-8 opacity-30" />
                            <p class="text-xs">{{ $t('radio.stations.requests.no_lyrics') }}</p>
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
                        <div v-else class="h-full overflow-hidden flex flex-col min-h-0 relative">
                            <!-- Synced LRC Lyrics Viewport (Outer) -->
                            <div 
                                ref="containerRef"
                                v-if="parsedLyrics" 
                                :class="[
                                    'w-full overflow-hidden relative select-none',
                                    isFullscreen ? 'flex-1' : 'h-[280px]'
                                ]"
                            >
                                <!-- Synced LRC Lyrics Canvas (Inner container that actually translates) -->
                                <div 
                                    class="absolute left-0 right-0 flex flex-col items-center transition-transform duration-[600ms] ease-[cubic-bezier(0.25,1,0.5,1)] transform-gpu"
                                    :class="[
                                        isFullscreen ? 'gap-10 px-6 py-[25vh]' : 'gap-6 px-4 py-[140px]'
                                    ]"
                                    :style="{ transform: `translateY(${translateY}px)` }"
                                >
                                    <div
                                        v-for="(line, index) in parsedLyrics"
                                        :key="index"
                                        :ref="el => setLyricRef(el, index)"
                                        class="transition-all duration-[600ms] ease-[cubic-bezier(0.25,1,0.5,1)] text-center select-none max-w-lg leading-snug tracking-tight transform-gpu"
                                        :class="[
                                            index === activeLineIndex
                                                ? (isFullscreen ? 'text-2xl font-extrabold opacity-100 blur-none' : 'text-lg font-extrabold opacity-100 blur-none')
                                                : (index < activeLineIndex
                                                    ? (isFullscreen ? 'text-2xl font-semibold opacity-20 blur-[1px]' : 'text-lg font-semibold opacity-30 blur-[0.5px]')
                                                    : (isFullscreen ? 'text-2xl font-semibold opacity-40 blur-[1px]' : 'text-lg font-semibold opacity-45 blur-[0.5px]'))
                                        ]"
                                        :style="{
                                            color: index === activeLineIndex ? accentColor : 'inherit'
                                        }"
                                    >
                                        {{ (line.text && line.text.trim()) ? line.text : '...' }}
                                    </div>
                                </div>
                            </div>
                            <!-- Fallback: Plain Text Lyrics -->
                            <div v-else class="h-full overflow-y-auto text-center font-sans whitespace-pre-wrap leading-relaxed text-sm text-foreground py-2 selection:bg-primary/20">
                                {{ cleanPlainLyrics }}
                            </div>
                        </div>
                    </div>

                    <!-- Requests Tab -->
                    <div v-if="activeTab === 'requests'" class="space-y-4">
                        <div class="flex gap-2">
                            <input
                                v-model="searchQuery"
                                type="text"
                                :placeholder="$t('radio.stations.search_requestable_placeholder')"
                                class="flex h-8 w-full rounded-md border border-input bg-transparent px-3 py-1 text-xs shadow-xs transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
                            />
                            <Button
                                size="sm"
                                class="h-8 w-8 p-0 shrink-0"
                                variant="secondary"
                                :aria-label="$t('radio.stations.refresh_metadata')"
                                @click="loadRequestableSongs"
                            >
                                <RefreshCw class="size-3.5" :class="{ 'animate-spin': loadingSongs }" />
                            </Button>
                        </div>

                        <div v-if="requestError" class="rounded-lg bg-red-500/10 p-2 text-xs text-red-500">
                            {{ requestError }}
                        </div>
                        <div v-if="requestSuccess" class="rounded-lg bg-green-500/10 p-2 text-xs text-green-500">
                            {{ requestSuccess }}
                        </div>

                        <div v-if="loadingSongs" class="flex items-center justify-center py-12 text-muted-foreground">
                            <Loader2 class="size-6 animate-spin" />
                        </div>
                        <div v-else-if="filteredSongs.length === 0" class="text-center py-12 text-xs text-muted-foreground">
                            {{ $t('radio.stations.requests.no_requests') }}
                        </div>
                        <div v-else class="divide-y divide-border border rounded-lg bg-card text-xs">
                            <div
                                v-for="song in filteredSongs"
                                :key="song.request_id"
                                class="flex items-center justify-between p-2.5 gap-4 hover:bg-muted/30 transition-colors"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium truncate text-foreground">{{ song.title }}</p>
                                    <p class="text-muted-foreground truncate">{{ song.artist }}</p>
                                </div>
                                <Button
                                    size="sm"
                                    class="h-7 px-3 shrink-0"
                                    :disabled="requestingSongId === song.request_id"
                                    @click="submitSongRequest(song.request_id)"
                                >
                                    <Loader2 v-if="requestingSongId === song.request_id" class="size-3 animate-spin mr-1" />
                                    <span>{{ $t('radio.stations.requests.submit') }}</span>
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Player Bar (56px h-14) -->
        <div class="absolute bottom-0 left-0 right-0 h-14 flex items-center px-4 sm:px-6">

            <!-- Progress bar (top edge) -->
            <div
                v-if="progressVisible"
                class="absolute top-0 right-0 left-0 h-0.5 transition-all duration-1000 ease-linear"
                :style="{ width: progressPercent + '%', backgroundColor: accentColor }"
            />

            <!-- Left: artwork thumbnail + track info -->
            <div
                class="flex min-w-0 flex-1 items-center gap-3 select-none"
                :class="{ 'cursor-pointer hover:opacity-85 transition-opacity': state.station?.lyricsEnabled || state.station?.supportsRequests }"
                @click="handleBarClick"
            >
                <div class="relative size-9 shrink-0 overflow-hidden rounded-md bg-muted">
                    <!-- Layer A -->
                    <img
                        v-if="barTransition.layerA.value"
                        :src="barTransition.layerA.value"
                        :alt="state.station?.name ?? ''"
                        class="absolute inset-0 size-full object-cover"
                        :style="{
                            opacity: barTransition.activeLayer.value === 'a' ? 1 : 0,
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
                            opacity: barTransition.activeLayer.value === 'b' ? 1 : 0,
                            transition: `opacity ${barTransition.isTransitioning.value ? crossFadeDuration : '0ms'} ease-in-out`,
                            willChange: 'opacity',
                        }"
                        aria-hidden="true"
                    />
                    <!-- Placeholder icon -->
                    <div
                        v-if="!barTransition.layerA.value && !barTransition.layerB.value"
                        class="flex size-full items-center justify-center"
                    >
                        <Music class="size-4 text-muted-foreground" />
                    </div>
                </div>

                <!-- Track info / error -->
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ state.station?.name }}</p>
                    <p v-if="state.error" class="flex items-center gap-1 truncate text-xs text-destructive">
                        <AlertCircle class="size-3 shrink-0" />
                        {{ state.error }}
                    </p>
                    <p v-else-if="state.metadata?.title" class="truncate text-xs text-muted-foreground">
                        {{ state.metadata.artist ? `${state.metadata.artist} — ` : '' }}{{ state.metadata.title }}
                    </p>
                    <p v-else-if="state.isLoading" class="text-xs text-muted-foreground">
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
                    :aria-label="state.isMuted ? $t('player.unmute') : $t('player.mute')"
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
                    class="rounded-full play-btn-accent"
                    :aria-label="state.isPlaying ? $t('player.pause') : $t('player.play')"
                    :style="{
                        '--player-accent': accentColor,
                        '--player-accent-foreground': accentForeground
                    }"
                    @click="state.isPlaying ? pause() : resume()"
                >
                    <Pause v-if="state.isPlaying" class="size-4" fill="currentColor" />
                    <Play v-else class="size-4 translate-x-px" fill="currentColor" />
                </Button>

                <!-- Expand button: only shown if station has lyrics or supports song requests -->
                <Button
                    v-if="state.station?.lyricsEnabled || state.station?.supportsRequests"
                    variant="ghost"
                    size="icon-sm"
                    class="hidden sm:inline-flex"
                    :aria-label="state.isExpanded ? $t('player.collapse') : $t('player.expand')"
                    @click="toggleExpanded()"
                >
                    <ChevronUp class="size-4 transition-transform duration-300" :class="{ 'rotate-180': state.isExpanded }" />
                </Button>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* ── Premium Play Button Accent Transition ────────────────────────────────── */
.play-btn-accent {
    background-color: var(--player-accent, var(--primary)) !important;
    color: var(--player-accent-foreground, var(--primary-foreground)) !important;
    transition: background-color 500ms ease-in-out, color 500ms ease-in-out, opacity 200ms ease-in-out, transform 200ms ease-out !important;
}
.play-btn-accent:hover {
    opacity: 0.9;
}
.play-btn-accent:active {
    transform: scale(0.95);
}
</style>
