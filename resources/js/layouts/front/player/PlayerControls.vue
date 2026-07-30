<script setup lang="ts">
import { ChevronUp, Loader2, Pause, Play, Volume2, VolumeX } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { PlayerState } from '@/composables/useXlocalPlayer';

interface Props {
    state: PlayerState;
    volumePercent: number;
    accentColor: string;
    accentForeground: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'toggleMute'): void;
    (e: 'volumeChange', event: Event): void;
    (e: 'togglePlay'): void;
    (e: 'toggleExpanded'): void;
}>();
</script>

<template>
    <div class="flex items-center gap-1">
        <Button
            variant="ghost"
            size="icon-sm"
            class="hidden sm:inline-flex"
            :aria-label="
                props.state.isMuted ? $t('player.unmute') : $t('player.mute')
            "
            @click="emit('toggleMute')"
        >
            <VolumeX v-if="props.state.isMuted" class="size-4" />
            <Volume2 v-else class="size-4" />
        </Button>

        <input
            type="range"
            min="0"
            max="100"
            :value="props.volumePercent"
            :aria-label="$t('player.volume')"
            class="hidden h-1 w-20 cursor-pointer appearance-none rounded-full bg-muted sm:block [&::-webkit-slider-thumb]:size-3 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-foreground"
            :style="{ accentColor: props.accentColor }"
            @input="emit('volumeChange', $event)"
        />

        <Button
            variant="default"
            size="icon"
            class="play-btn-accent rounded-full"
            :disabled="props.state.isLoading"
            :aria-label="
                props.state.isLoading
                    ? $t('player.reconnecting')
                    : props.state.isPlaying
                      ? $t('player.pause')
                      : $t('player.play')
            "
            :style="{
                '--player-accent': props.accentColor,
                '--player-accent-foreground': props.accentForeground,
            }"
            @click="emit('togglePlay')"
        >
            <Loader2
                v-if="props.state.isLoading"
                class="size-4 animate-spin"
            />
            <Pause
                v-else-if="props.state.isPlaying"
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
                props.state.station?.lyricsEnabled ||
                props.state.station?.supportsRequests
            "
            variant="ghost"
            size="icon-sm"
            class="hidden sm:inline-flex"
            :aria-label="
                props.state.isExpanded
                    ? $t('player.collapse')
                    : $t('player.expand')
            "
            @click="emit('toggleExpanded')"
        >
            <ChevronUp
                class="size-4 transition-transform duration-300"
                :class="{ 'rotate-180': props.state.isExpanded }"
            />
        </Button>
    </div>
</template>

<style scoped>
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
