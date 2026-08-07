<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Loader2, Pause, Play, Radio, X } from '@lucide/vue';
import AndoruTextEffect from '@/components/AndoruTextEffect.vue';
import { Button } from '@/components/ui/button';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { getPublicStationUrl } from '@/lib/stationUrl';

const { state, pause, resume, stop } = useXLocalPlayer();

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
        class="fixed right-6 bottom-6 z-50 flex animate-in items-center gap-3 rounded-2xl border border-border/80 bg-card/95 p-2.5 shadow-2xl backdrop-blur-md transition-all duration-300 slide-in-from-bottom-5 fade-in hover:border-primary/40"
    >
        <!-- Clickable Station Card -->
        <Link
            :href="getPublicStationUrl(state.station)"
            class="flex items-center gap-3 text-left transition-opacity hover:opacity-80"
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
            </div>

            <!-- Station Info & Track Title -->
            <div
                class="flex max-w-[220px] min-w-[140px] flex-col justify-center text-left"
            >
                <div class="flex items-center gap-1.5">
                    <span class="truncate text-xs font-bold text-foreground">
                        <AndoruTextEffect
                            v-if="
                                (state.station.isPremium ||
                                    state.station.is_premium) &&
                                state.station.settings_json?.title_effect
                            "
                            :text="state.station.name"
                            :effect="state.station.settings_json?.title_effect"
                            :trigger="state.isPlaying ? 'always' : 'disabled'"
                            :seed-color="
                                state.station.settings_json?.pwa_theme_color ||
                                state.station.primaryColor ||
                                state.station.secondaryColor
                            "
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
                :title="$t('common.actions.close')"
                @click="handleClose"
            >
                <X class="size-4" />
            </Button>
        </div>
    </div>
</template>
