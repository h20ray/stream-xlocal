<script setup lang="ts">
import { Pause, Play, Volume2, VolumeX, Maximize2, Minimize2 } from '@lucide/vue';
import { computed } from 'vue';
import { usePlayerStore } from '@/composables/usePlayerStore';

const { state, pause, resume, toggleMute, setVolume, toggleExpanded } = usePlayerStore();

const volumePercent = computed(() => Math.round(state.volume * 100));

function handleVolumeChange(event: Event): void {
    const target = event.target as HTMLInputElement;

    setVolume(parseFloat(target.value) / 100);
}
</script>

<template>
    <div
        class="fixed right-0 bottom-0 left-0 z-50 border-t border-white/10 bg-black/80 backdrop-blur-2xl"
    >
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
            <!-- Station Info -->
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <div
                    class="size-10 shrink-0 overflow-hidden rounded-lg bg-white/10"
                >
                    <img
                        v-if="state.station?.logoUrl"
                        :src="state.station.logoUrl"
                        :alt="state.station?.name"
                        class="size-full object-cover"
                    />
                    <div v-else class="flex size-full items-center justify-center">
                        <Play class="size-4 text-white/40" />
                    </div>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-white">
                        {{ state.station?.name }}
                    </p>
                    <p
                        v-if="state.metadata?.title"
                        class="truncate text-xs text-white/50"
                    >
                        {{ state.metadata.artist ? `${state.metadata.artist} — ` : '' }}{{ state.metadata.title }}
                    </p>
                    <p v-else-if="state.isLoading" class="text-xs text-white/40">
                        {{ $t('player.loading') }}
                    </p>
                </div>
            </div>

            <!-- Controls -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Play/Pause -->
                <button
                    class="flex size-9 items-center justify-center rounded-full bg-white text-black transition-transform hover:scale-110"
                    :title="state.isPlaying ? $t('player.pause') : $t('player.play')"
                    @click="state.isPlaying ? pause() : resume()"
                >
                    <Pause v-if="state.isPlaying" class="size-4" />
                    <Play v-else class="size-4 translate-x-px" />
                </button>

                <!-- Volume -->
                <div class="hidden items-center gap-2 sm:flex">
                    <button
                        class="text-white/60 transition-colors hover:text-white"
                        :title="state.isMuted ? $t('player.unmute') : $t('player.mute')"
                        @click="toggleMute()"
                    >
                        <VolumeX v-if="state.isMuted" class="size-4" />
                        <Volume2 v-else class="size-4" />
                    </button>
                    <input
                        type="range"
                        min="0"
                        max="100"
                        :value="volumePercent"
                        class="h-1 w-20 cursor-pointer appearance-none rounded-full bg-white/20 accent-purple-500 [&::-webkit-slider-thumb]:size-3 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-white"
                        :title="$t('player.volume')"
                        @input="handleVolumeChange"
                    />
                </div>

                <!-- Expand -->
                <button
                    class="hidden text-white/60 transition-colors hover:text-white sm:inline-flex"
                    :title="state.isExpanded ? $t('player.collapse') : $t('player.expand')"
                    @click="toggleExpanded()"
                >
                    <Minimize2 v-if="state.isExpanded" class="size-4" />
                    <Maximize2 v-else class="size-4" />
                </button>
            </div>
        </div>
    </div>
</template>
