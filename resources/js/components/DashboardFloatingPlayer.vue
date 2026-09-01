<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp, Loader2, Pause, Play, X } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import AndoruTextEffect from '@/components/AndoruTextEffect.vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { Button } from '@/components/ui/button';
import { useStationTitleEffect } from '@/composables/useStationTitleEffect';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import {
    applyAndoruInkTokens,
    resolveStationSeedColor,
} from '@/lib/andoruColorSystem';
import { getPublicStationUrl } from '@/lib/stationUrl';

const { state, pause, resume, stop } = useXLocalPlayer();
const containerRef = ref<HTMLElement | null>(null);
const isMinimized = ref(false);

function toggleMinimize() {
    isMinimized.value = !isMinimized.value;
}

const isStationPremium = computed(() => {
    return Boolean(state.station?.isPremium || state.station?.is_premium);
});

const { titleEffect, titleEffectTrigger } = useStationTitleEffect(
    () => state.station,
    () => isStationPremium.value,
    () => state.isPlaying,
);

function updateStationColor() {
    if (state.station && containerRef.value) {
        const seedColor = resolveStationSeedColor(state.station);
        applyAndoruInkTokens(containerRef.value, seedColor);
    }
}

onMounted(() => {
    updateStationColor();
});

watch(
    () => state.station,
    () => {
        updateStationColor();
    },
    { deep: true },
);

function handleTogglePlay() {
    if (state.isPlaying) {
        pause();
    } else if (state.station) {
        resume();
    }
}

function handleClose() {
    stop();
}
</script>

<template>
    <div
        v-if="state.station"
        ref="containerRef"
        class="fixed right-6 bottom-6 z-50 flex animate-in items-center gap-3 rounded-2xl border border-border/80 bg-card/95 p-2.5 shadow-2xl backdrop-blur-md transition-all duration-300 slide-in-from-bottom-5 fade-in hover:border-primary/40"
        :class="{
            'translate-y-[calc(100%+1.5rem-12px)] cursor-pointer hover:translate-y-[calc(100%+1.5rem-16px)]':
                isMinimized,
        }"
        @click="isMinimized ? toggleMinimize() : undefined"
    >
        <!-- Minimize / Expand Toggle Handle (Center Top) -->
        <button
            type="button"
            class="absolute -top-3 left-1/2 z-10 flex h-5 -translate-x-1/2 cursor-pointer items-center justify-center rounded-full border border-border/80 bg-card/95 px-2.5 text-muted-foreground shadow-md backdrop-blur-md transition-all duration-200 hover:border-primary/40 hover:bg-accent hover:text-foreground active:scale-95"
            :aria-label="
                isMinimized ? $t('player.expand') : $t('player.collapse')
            "
            :aria-expanded="!isMinimized"
            :title="isMinimized ? $t('player.expand') : $t('player.collapse')"
            @click.stop="toggleMinimize"
        >
            <ChevronUp v-if="isMinimized" class="size-3.5" />
            <ChevronDown v-else class="size-3.5" />
            <span
                v-if="isMinimized && state.isPlaying"
                class="ml-1.5 size-1.5 animate-pulse rounded-full bg-emerald-500"
            />
        </button>

        <!-- Clickable Station Card -->
        <Link
            :href="getPublicStationUrl(state.station)"
            class="flex items-center gap-3 text-left transition-opacity hover:opacity-80"
            :class="{ 'pointer-events-none': isMinimized }"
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
                <StationPlaceholderIcon v-else variant="player" />
            </div>

            <!-- Station Info & Track Title -->
            <div
                class="flex max-w-[220px] min-w-[140px] flex-col justify-center text-left"
            >
                <div class="flex items-center gap-1.5 overflow-visible">
                    <span
                        class="-mx-1 -my-2 max-w-full px-1 py-2 text-xs font-bold text-foreground"
                    >
                        <AndoruTextEffect
                            v-if="titleEffect"
                            :text="state.station.name"
                            :effect="titleEffect"
                            :trigger="titleEffectTrigger"
                            custom-class="andoru-fx-compact"
                            :seed-color="resolveStationSeedColor(state.station)"
                        />
                        <template v-else>
                            {{ state.station.name }}
                        </template>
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
                        state.metadata.artist
                            ? `${state.metadata.artist} — `
                            : ''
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
                    {{
                        state.isPlaying
                            ? $t('player.live')
                            : $t('player.paused')
                    }}
                </p>
            </div>
        </Link>

        <!-- Action Controls -->
        <div
            class="flex items-center gap-1 pl-1"
            :class="{ 'pointer-events-none': isMinimized }"
        >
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
                :title="$t('common.actions.close')"
                @click="handleClose"
            >
                <X class="size-4" />
            </Button>
        </div>
    </div>
</template>
