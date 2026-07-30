<script setup lang="ts">
import { Loader2, Pause, Play, Radio, Square } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { usePlayerStore } from '@/composables/usePlayerStore';

const { state, pause, resume, stop } = usePlayerStore();

function handleTogglePlay() {
    if (state.isPlaying) {
        pause();
    } else if (state.station) {
        resume();
    }
}

function handleStop() {
    stop();
}
</script>

<template>
    <div
        v-if="state.station"
        class="fixed right-6 bottom-6 z-50 flex items-center gap-3 rounded-2xl border border-border/80 bg-card/95 p-2.5 shadow-2xl backdrop-blur-md transition-all duration-300 animate-in fade-in slide-in-from-bottom-5 hover:border-primary/40"
    >
        <!-- Station Artwork / Logo -->
        <div
            class="relative flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border/50 bg-muted shadow-inner"
        >
            <img
                v-if="
                    state.metadata.artworkUrl ||
                    state.station.cachedArtworkUrl ||
                    state.station.logoUrl
                "
                :src="
                    state.metadata.artworkUrl ||
                    state.station.cachedArtworkUrl ||
                    state.station.logoUrl ||
                    ''
                "
                :alt="state.station.name"
                class="size-full object-cover transition-transform duration-300"
                :class="{ 'scale-105': state.isPlaying }"
            />
            <Radio v-else class="size-5 text-muted-foreground/60" />

            <!-- Playing animated equalizer overlay -->
            <div
                v-if="state.isPlaying"
                class="absolute inset-0 flex items-center justify-center bg-black/35 backdrop-blur-[1px]"
            >
                <div class="flex h-4 items-end gap-0.5">
                    <span
                        class="h-full w-1 animate-bounce rounded-full bg-primary [animation-delay:0ms]"
                    />
                    <span
                        class="h-3 w-1 animate-bounce rounded-full bg-primary [animation-delay:150ms]"
                    />
                    <span
                        class="h-4 w-1 animate-bounce rounded-full bg-primary [animation-delay:300ms]"
                    />
                </div>
            </div>
        </div>

        <!-- Station Info & Track Title -->
        <div
            class="flex min-w-[140px] max-w-[220px] flex-col justify-center text-left"
        >
            <div class="flex items-center gap-1.5">
                <span class="truncate text-xs font-bold text-foreground">
                    {{ state.station.name }}
                </span>
                <span
                    v-if="state.isPlaying"
                    class="relative flex size-2 shrink-0"
                >
                    <span
                        class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75"
                    />
                    <span
                        class="relative inline-flex size-2 rounded-full bg-emerald-500"
                    />
                </span>
            </div>
            <p
                v-if="state.metadata?.title"
                class="truncate text-[11px] font-medium text-muted-foreground"
                :title="
                    state.metadata.artist
                        ? `${state.metadata.artist} — ${state.metadata.title}`
                        : state.metadata.title
                "
            >
                {{
                    state.metadata.artist ? `${state.metadata.artist} — ` : ''
                }}{{ state.metadata.title }}
            </p>
            <p
                v-else-if="state.isLoading"
                class="truncate text-[11px] text-muted-foreground"
            >
                {{ $t('player.loading') }}
            </p>
            <p v-else class="truncate text-[11px] text-muted-foreground/70">
                {{ $t('radio.monitoring.status') }}:
                {{ state.isPlaying ? 'Live' : 'Paused' }}
            </p>
        </div>

        <!-- Action Controls -->
        <div class="flex items-center gap-1 pl-1">
            <Button
                type="button"
                size="icon"
                variant="default"
                class="size-8 rounded-full shadow-md"
                :disabled="state.isLoading"
                :title="
                    state.isPlaying ? $t('player.pause') : $t('player.play')
                "
                @click="handleTogglePlay"
            >
                <Loader2 v-if="state.isLoading" class="size-4 animate-spin" />
                <Pause
                    v-else-if="state.isPlaying"
                    class="size-4 fill-current"
                />
                <Play v-else class="ml-0.5 size-4 fill-current" />
            </Button>

            <Button
                type="button"
                size="icon"
                variant="ghost"
                class="size-8 rounded-full text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                :title="$t('player.stop')"
                @click="handleStop"
            >
                <Square class="size-3.5 fill-current" />
            </Button>
        </div>
    </div>
</template>
