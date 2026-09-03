<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { AlignLeft, ListMusic, Maximize2, Minimize2, X } from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import SongRequestPanel from '@/components/SongRequestPanel.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import {
    useArtworkTransition,
    CROSS_FADE_MS,
} from '@/composables/useArtworkTransition';
import { useDockProgress } from '@/composables/useDockProgress';
import {
    usePlayerTheme,
    notifyArtworkReady,
} from '@/composables/usePlayerTheme';
import { useRequestPlayedNotification } from '@/composables/useRequestPlayedNotification';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import LyricView from '@/layouts/front/player/LyricView.vue';
import PlayerControls from '@/layouts/front/player/PlayerControls.vue';
import PlayerPlayedModal from '@/layouts/front/player/PlayerPlayedModal.vue';
import PlayerTrackInfo from '@/layouts/front/player/PlayerTrackInfo.vue';
import {
    cleanPlainLyrics as cleanPlainLyricsFromRaw,
    parseLyricMetadata,
    parseLyrics,
} from '@/lib/lyrics';

const {
    state,
    pause,
    resume,
    toggleMute,
    setVolume,
    toggleExpanded,
    retryLyrics,
} = useXLocalPlayer();
const { progressPercent, isVisible: progressVisible } = useDockProgress();
const { accentColor, accentForeground, textAccentColor } = usePlayerTheme();
const { playedRequest, dismiss: dismissPlayed } =
    useRequestPlayedNotification();

const playerRef = ref<HTMLElement | null>(null);

let unbindNavigate: (() => void) | null = null;

function handleKeyDown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && state.isFullscreen) {
        state.isFullscreen = false;
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
    unbindNavigate = router.on('navigate', () => {
        state.isExpanded = false;
        state.isFullscreen = false;
    });
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);

    if (unbindNavigate) {
        unbindNavigate();
    }
});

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

const isFullscreen = computed({
    get: () => state.isFullscreen,
    set: (val) => {
        state.isFullscreen = val;

        if (val) {
            state.isExpanded = true;
        }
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

const artworkSource = computed(() => {
    if (!state.station) {
        return null;
    }

    return state.metadata.artworkUrl ?? state.station.logoUrl ?? null;
});

const fallbackUrl = computed(() => state.station?.logoUrl ?? null);

const barTransition = useArtworkTransition(artworkSource, { fallbackUrl });
barTransition.onReady((url) => notifyArtworkReady(url));

watch(
    () => state.station?.id,
    (newId, oldId) => {
        if (newId !== oldId) {
            barTransition.reset();
        }
    },
);

const volumePercent = computed(() => Math.round(state.volume * 100));

function handleVolumeChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    setVolume(parseFloat(target.value) / 100);
}

const crossFadeDuration = `${CROSS_FADE_MS}ms`;

const activeTab = computed({
    get: () => state.activeTab,
    set: (val) => {
        state.activeTab = val;
    },
});
const showingSkeleton = ref(false);

const lyricMetadata = computed(() => {
    const metadata = parseLyricMetadata(state.metadata.lyrics ?? '');

    return Object.keys(metadata).length > 0 ? metadata : null;
});

const parsedLyrics = computed(() => {
    return parseLyrics(state.metadata.lyrics ?? '');
});

const cleanPlainLyrics = computed(() => {
    return cleanPlainLyricsFromRaw(state.metadata.lyrics ?? '');
});

const currentTime = ref(0);
const lyricsOffset = ref(2.0);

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

onUnmounted(() => {
    stopLyricTimer();

    if (skeletonTimer) {
        clearTimeout(skeletonTimer);
        skeletonTimer = null;
    }

    if (unbindNavigate) {
        unbindNavigate();
        unbindNavigate = null;
    }
});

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
    <Teleport to="body" :disabled="!isFullscreen">
        <div
            ref="playerRef"
            data-slot="radio-player"
            :class="[
                isFullscreen
                    ? 'fixed inset-0 z-50 flex flex-col overflow-hidden bg-background/98 backdrop-blur-xl transition-all duration-300'
                    : 'relative shrink-0 overflow-hidden border-t border-sidebar-border/70 bg-background/95 backdrop-blur-md transition-[height] duration-300 md:rounded-b-xl',
            ]"
            :style="{
                height: isFullscreen
                    ? '100dvh'
                    : state.isExpanded
                      ? '380px'
                      : '56px',
            }"
        >
            <!-- Expanded panel containing Lyrics or Requests -->
            <div
                v-if="state.isExpanded"
                :class="[
                    'absolute top-0 right-0 bottom-14 left-0 z-10 flex min-h-0 flex-col overflow-hidden border-b border-sidebar-border/50 bg-background/98 backdrop-blur-md transition-all duration-300',
                    isFullscreen
                        ? 'px-6 pt-3 pb-2 md:px-12 md:pt-4 md:pb-3'
                        : 'px-4 pb-2',
                ]"
            >
                <!-- Tabs header Skeleton -->
                <div
                    v-if="showingSkeleton"
                    class="mb-2.5 flex items-center justify-between gap-1.5 border-b py-2.5"
                >
                    <div class="flex items-center gap-1.5">
                        <Skeleton class="h-7 w-16 sm:h-8 sm:w-20" />
                        <Skeleton
                            v-if="state.station?.supportsRequests"
                            class="h-7 w-20 sm:h-8 sm:w-28"
                        />
                    </div>
                    <div class="flex items-center gap-1 sm:gap-1.5">
                        <Skeleton class="h-7 w-16 rounded-full" />
                        <Skeleton class="h-7 w-7 sm:h-8 sm:w-8" />
                        <Skeleton class="h-7 w-7 sm:h-8 sm:w-8" />
                    </div>
                </div>

                <!-- Actual Tabs header -->
                <div
                    v-else
                    class="mb-2.5 flex items-center justify-between gap-1.5 border-b py-2.5"
                >
                    <!-- Left: Tab Buttons -->
                    <div class="flex min-w-0 items-center gap-1 sm:gap-2">
                        <Button
                            v-if="state.station?.lyricsEnabled"
                            size="sm"
                            class="h-7 px-2 text-xs sm:h-8 sm:px-3"
                            :variant="
                                activeTab === 'lyrics' ? 'default' : 'ghost'
                            "
                            @click="activeTab = 'lyrics'"
                        >
                            <AlignLeft class="size-3.5 shrink-0 sm:mr-1.5" />
                            <span class="hidden sm:inline">{{
                                $t('radio.stations.tab_lyrics')
                            }}</span>
                            <span class="sm:hidden">{{
                                $t('radio.stations.tab_lyrics_short')
                            }}</span>
                        </Button>
                        <Button
                            v-if="state.station?.supportsRequests"
                            size="sm"
                            class="h-7 px-2 text-xs sm:h-8 sm:px-3"
                            :variant="
                                activeTab === 'requests' ? 'default' : 'ghost'
                            "
                            @click="activeTab = 'requests'"
                        >
                            <ListMusic class="size-3.5 shrink-0 sm:mr-1.5" />
                            <span class="hidden sm:inline">{{
                                $t('radio.stations.song_requests')
                            }}</span>
                            <span class="sm:hidden">{{
                                $t('radio.stations.tab_requests_short')
                            }}</span>
                        </Button>
                    </div>

                    <!-- Right: Action Buttons Group -->
                    <div class="flex shrink-0 items-center gap-1 sm:gap-1.5">
                        <!-- Lyrics Sync Offset Controller -->
                        <div
                            v-if="activeTab === 'lyrics' && parsedLyrics"
                            class="flex h-7 shrink-0 items-center gap-1 rounded-full border border-border/40 bg-muted/80 px-2 py-0.5 text-xs text-muted-foreground shadow-xs transition-all select-none hover:bg-muted"
                        >
                            <span
                                class="hidden text-[8px] font-semibold tracking-wider uppercase opacity-85 sm:inline"
                            >
                                {{ $t('radio.stations.tab_lyrics_sync') }}
                            </span>
                            <button
                                class="flex size-4 items-center justify-center rounded-full text-xs leading-none font-bold transition-all hover:bg-accent hover:text-accent-foreground active:scale-90"
                                @click="adjustOffset(-1)"
                            >
                                -
                            </button>
                            <span
                                class="min-w-[1.1rem] text-center font-mono text-[11px] font-bold text-foreground"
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
                            class="h-7 w-7 rounded-lg text-muted-foreground transition-colors hover:bg-accent/50 hover:text-foreground sm:h-8 sm:w-8"
                            :title="
                                isFullscreen
                                    ? $t('player.exit_fullscreen')
                                    : $t('player.enter_fullscreen')
                            "
                            @click="isFullscreen = !isFullscreen"
                        >
                            <Minimize2
                                v-if="isFullscreen"
                                class="size-3.5 sm:size-4"
                            />
                            <Maximize2 v-else class="size-3.5 sm:size-4" />
                        </Button>

                        <!-- Collapse Button -->
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            class="h-7 w-7 rounded-lg text-muted-foreground transition-colors hover:bg-accent/50 hover:text-foreground sm:h-8 sm:w-8"
                            :aria-label="$t('player.collapse')"
                            @click="toggleExpanded()"
                        >
                            <X class="size-3.5 sm:size-4" />
                        </Button>
                    </div>
                </div>

                <!-- Content Area -->
                <div class="relative min-h-0 flex-1">
                    <!-- Skeleton Loader -->
                    <div
                        v-if="showingSkeleton"
                        class="absolute inset-0 flex flex-col gap-3 py-2"
                    >
                        <template v-if="activeTab === 'lyrics'">
                            <Skeleton class="mx-auto mt-4 h-4 w-2/3" />
                            <Skeleton class="mx-auto h-4 w-1/2" />
                            <Skeleton class="mx-auto h-4 w-3/4" />
                            <Skeleton class="mx-auto h-4 w-2/5" />
                            <Skeleton class="mx-auto h-4 w-3/5" />
                            <Skeleton class="mx-auto h-4 w-1/2" />
                        </template>
                        <template v-else>
                            <div class="mb-2 flex gap-2">
                                <Skeleton class="h-8 flex-1" />
                                <Skeleton class="h-8 w-8" />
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
                                        <Skeleton class="h-3 w-1/3" />
                                        <Skeleton class="h-2 w-1/4" />
                                    </div>
                                    <Skeleton class="h-7 w-16" />
                                </div>
                            </div>
                        </template>
                    </div>

                    <div
                        v-else
                        :class="[
                            activeTab === 'lyrics'
                                ? 'flex h-full min-h-0 flex-col'
                                : 'h-full overflow-y-auto pr-1',
                        ]"
                    >
                        <!-- Lyrics Tab -->
                        <LyricView
                            v-if="activeTab === 'lyrics'"
                            :state="state"
                            :parsed-lyrics="parsedLyrics"
                            :lyric-metadata="lyricMetadata"
                            :clean-plain-lyrics="cleanPlainLyrics"
                            :artwork-source="artworkSource"
                            :active-line-index="activeLineIndex"
                            :is-fullscreen="isFullscreen"
                            :text-accent-color="textAccentColor"
                            :lyrics-offset="lyricsOffset"
                            @retry-lyrics="retryLyrics"
                            @adjust-offset="adjustOffset"
                        />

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
                class="absolute right-0 bottom-0 left-0 z-20 flex h-14 items-center border-t border-sidebar-border/30 bg-background/95 px-4 backdrop-blur-md sm:px-6"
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
                <PlayerTrackInfo
                    :state="state"
                    :bar-transition="barTransition"
                    :cross-fade-duration="crossFadeDuration"
                    @click-bar="handleBarClick"
                    @artwork-error="barTransition.invalidate"
                />

                <!-- Right: controls -->
                <PlayerControls
                    :state="state"
                    :volume-percent="volumePercent"
                    :accent-color="accentColor"
                    :accent-foreground="accentForeground"
                    @toggle-mute="toggleMute"
                    @volume-change="handleVolumeChange"
                    @toggle-play="state.isPlaying ? pause() : resume()"
                    @toggle-expanded="toggleExpanded"
                />
            </div>

            <!-- Played Request Dialog Modal -->
            <PlayerPlayedModal
                :played-request="playedRequest"
                :state="state"
                @dismiss="dismissPlayed"
            />
        </div>
    </Teleport>
</template>
