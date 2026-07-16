<script setup lang="ts">
import { Pause, Play, Volume2, VolumeX, ChevronUp, X } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { useDockProgress } from '@/composables/useDockProgress';
import { usePlayerStore } from '@/composables/usePlayerStore';
import { usePlayerTheme } from '@/composables/usePlayerTheme';

const { state, pause, resume, toggleMute, setVolume, toggleExpanded } = usePlayerStore();
const { progressPercent, isVisible: progressVisible } = useDockProgress();
const { accentColor } = usePlayerTheme();

const modalRef = ref<HTMLElement | null>(null);

// Focus the modal when it opens so Escape and keyboard interaction work
watch(() => state.isExpanded, (expanded) => {
    if (expanded) {
        nextTick(() => modalRef.value?.focus());
    }
});

const volumePercent = computed(() => Math.round(state.volume * 100));
const hasAccentColor = computed(() => !!accentColor.value && accentColor.value !== 'var(--primary)');

function handleVolumeChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    setVolume(parseFloat(target.value) / 100);
}

function formatTime(seconds: number): string {
    const m = Math.floor(seconds / 60);
    const s = Math.floor(seconds % 60);

    return `${m}:${s.toString().padStart(2, '0')}`;
}

const elapsedDisplay = computed(() => {
    if (!state.metadata.playedAt) {
return '0:00';
}

    return formatTime(Math.max(0, Math.floor(Date.now() / 1000) - state.metadata.playedAt));
});

const durationDisplay = computed(() => {
    if (!state.metadata.duration) {
return '0:00';
}

    return formatTime(state.metadata.duration);
});
</script>

<template>
    <div>
        <!-- Bar -->
        <div class="flex h-14 shrink-0 items-center border-t border-sidebar-border/70 bg-background/95 backdrop-blur-md px-4 sm:px-6 md:rounded-b-xl">
        <div
            v-if="progressVisible"
            class="absolute top-0 right-0 left-0 h-0.5 transition-all duration-1000 ease-linear"
            :style="{ width: progressPercent + '%', backgroundColor: accentColor }"
        />

        <div class="flex min-w-0 flex-1 items-center gap-3">
            <div class="size-9 shrink-0 overflow-hidden rounded-md bg-muted">
                <img
                    v-if="state.station?.logoUrl"
                    :src="state.station.logoUrl"
                    :alt="state.station?.name"
                    class="size-full object-cover"
                />
                <div v-else class="flex size-full items-center justify-center">
                    <Play class="size-4 text-muted-foreground" />
                </div>
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium">{{ state.station?.name }}</p>
                <p v-if="state.metadata?.title" class="truncate text-xs text-muted-foreground">
                    {{ state.metadata.artist ? `${state.metadata.artist} — ` : '' }}{{ state.metadata.title }}
                </p>
                <p v-else-if="state.isLoading" class="text-xs text-muted-foreground">
                    {{ $t('player.loading') }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1">
            <Button variant="ghost" size="icon-sm" class="hidden sm:inline-flex" @click="toggleMute()">
                <VolumeX v-if="state.isMuted" class="size-4" />
                <Volume2 v-else class="size-4" />
            </Button>

            <input
                type="range" min="0" max="100" :value="volumePercent"
                class="hidden h-1 w-20 cursor-pointer appearance-none rounded-full bg-muted sm:block [&::-webkit-slider-thumb]:size-3 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-foreground"
                :style="{ accentColor: accentColor }"
                @input="handleVolumeChange"
            />

            <Button
                variant="default" size="icon" class="rounded-full"
                :style="hasAccentColor ? { backgroundColor: accentColor } : {}"
                @click="state.isPlaying ? pause() : resume()"
            >
                <Pause v-if="state.isPlaying" class="size-4" fill="currentColor" />
                <Play v-else class="size-4 translate-x-px" fill="currentColor" />
            </Button>

            <Button variant="ghost" size="icon-sm" class="hidden sm:inline-flex" @click="toggleExpanded()">
                <ChevronUp class="size-4" />
            </Button>
        </div>
    </div>

    <!-- Modal -->
    <Transition name="player-modal">
        <div
            v-if="state.isExpanded"
            class="fixed inset-0 z-[60] flex items-center justify-center p-4 outline-none"
            tabindex="-1"
            ref="modalRef"
            @click.self="toggleExpanded()"
            @keydown.escape="toggleExpanded()"
        >
            <div class="absolute inset-0 bg-background/80 backdrop-blur-sm" />

            <div class="relative z-10 w-full max-w-sm rounded-xl border bg-card p-6 shadow-2xl">
                <Button variant="ghost" size="icon" class="absolute top-2 right-2" @click="toggleExpanded()">
                    <X class="size-5" />
                </Button>

                <div class="mx-auto mb-4 size-28 overflow-hidden rounded-xl bg-muted">
                    <img
                        v-if="state.station?.logoUrl"
                        :src="state.station.logoUrl"
                        :alt="state.station?.name"
                        class="size-full object-cover"
                    />
                    <div v-else class="flex size-full items-center justify-center">
                        <Play class="size-10 text-muted-foreground" />
                    </div>
                </div>

                <div class="mb-4 text-center">
                    <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">
                        {{ $t('player.now_playing') }}
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ state.station?.name }}</p>
                    <p class="mt-1 text-lg font-semibold">{{ state.metadata.title || '—' }}</p>
                    <p v-if="state.metadata.artist" class="text-sm text-muted-foreground">{{ state.metadata.artist }}</p>
                </div>

                <div v-if="progressVisible" class="mb-4 flex items-center gap-2">
                    <span class="text-xs tabular-nums text-muted-foreground">{{ elapsedDisplay }}</span>
                    <div class="h-1.5 flex-1 rounded-full bg-muted">
                        <div
                            class="h-full rounded-full transition-all duration-1000 ease-linear"
                            :style="{ width: progressPercent + '%', backgroundColor: accentColor }"
                        />
                    </div>
                    <span class="text-xs tabular-nums text-muted-foreground">{{ durationDisplay }}</span>
                </div>

                <div class="flex items-center justify-center gap-4">
                    <Button
                        variant="default" size="icon-lg" class="rounded-full"
                        :style="hasAccentColor ? { backgroundColor: accentColor } : {}"
                        @click="state.isPlaying ? pause() : resume()"
                    >
                        <Pause v-if="state.isPlaying" class="size-5" fill="currentColor" />
                        <Play v-else class="size-5 translate-x-px" fill="currentColor" />
                    </Button>

                    <div class="flex items-center gap-2">
                        <Button variant="ghost" size="icon" @click="toggleMute()">
                            <VolumeX v-if="state.isMuted" class="size-4" />
                            <Volume2 v-else class="size-4" />
                        </Button>
                        <input
                            type="range" min="0" max="100" :value="volumePercent"
                            class="h-1 w-24 cursor-pointer appearance-none rounded-full bg-muted [&::-webkit-slider-thumb]:size-3 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-foreground"
                            :style="{ accentColor: accentColor }"
                            @input="handleVolumeChange"
                        />
                    </div>
                </div>
            </div>
        </div>
    </Transition>
    </div>
</template>

<style scoped>
.player-modal-enter-active { transition: all 0.2s ease-out; }
.player-modal-leave-active { transition: all 0.15s ease-in; }
.player-modal-enter-from,
.player-modal-leave-to { opacity: 0; }
.player-modal-enter-from > div:last-child,
.player-modal-leave-to > div:last-child { opacity: 0; transform: scale(0.95); }
</style>
