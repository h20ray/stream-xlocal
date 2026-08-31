<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BadgeCheck, Gem, Loader2, Pause, Play } from '@lucide/vue';
import StationFrequencyBadge from '@/components/StationFrequencyBadge.vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { stationToPlayerStation } from '@/composables/player/stationToPlayerStation';
import type { StationLike } from '@/composables/player/stationToPlayerStation';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { getPublicStationUrl } from '@/lib/stationUrl';

export type StationItem = StationLike;

const props = defineProps<{
    station: StationItem;
}>();

const { play, pause, isStationPlaying, isStationLoading } = useXLocalPlayer();

function stationUrl(): string {
    return getPublicStationUrl(props.station as StationLike);
}

function stationSubtitle(): string {
    const s = props.station;

    // The frequency badge sits above this text, so this line is location only:
    // city first, then country as a fallback when the city is unknown.
    return s.city || s.country || '';
}

function handlePlayClick(e: MouseEvent): void {
    e.preventDefault();
    e.stopPropagation();

    if (isStationPlaying(props.station.id)) {
        pause();

        return;
    }

    play(stationToPlayerStation(props.station));
}
</script>

<template>
    <div
        class="group flex flex-col gap-2.5 rounded-xl p-2.5 transition-colors hover:bg-muted/50"
    >
        <!-- Artwork with slide-up play button -->
        <Link
            :href="stationUrl()"
            :aria-label="station.name"
            class="relative aspect-square w-full overflow-hidden rounded-lg bg-muted shadow-xs"
        >
            <img
                v-if="station.logo_url"
                :src="station.logo_url"
                :alt="station.name"
                class="size-full object-cover"
                loading="lazy"
            />
            <div
                v-else
                class="flex size-full items-center justify-center overflow-hidden"
            >
                <StationPlaceholderIcon />
            </div>

            <!-- Play button: slides up from bottom on hover -->
            <div
                class="absolute right-2.5 bottom-2.5 translate-y-2 opacity-0 transition-all duration-200 ease-out group-hover:translate-y-0 group-hover:opacity-100"
                :class="{
                    'translate-y-0 opacity-100':
                        isStationPlaying(station.id) ||
                        isStationLoading(station.id),
                }"
            >
                <button
                    type="button"
                    class="flex size-9 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg transition-transform hover:scale-105"
                    :aria-label="
                        isStationPlaying(station.id)
                            ? $t('player.pause')
                            : $t('player.play')
                    "
                    :disabled="isStationLoading(station.id)"
                    @click="handlePlayClick"
                >
                    <Loader2
                        v-if="isStationLoading(station.id)"
                        class="size-4 animate-spin"
                    />
                    <Pause
                        v-else-if="isStationPlaying(station.id)"
                        class="size-4 fill-current"
                    />
                    <Play v-else class="ml-0.5 size-4 fill-current" />
                </button>
            </div>
        </Link>

        <!-- Info: clean typography -->
        <Link :href="stationUrl()" class="flex min-w-0 flex-col">
            <div class="flex max-w-full items-center gap-1">
                <span class="truncate text-sm leading-snug font-medium">
                    {{ station.name }}
                </span>
                <BadgeCheck
                    v-if="station.is_verified"
                    class="size-3.5 shrink-0 text-blue-500"
                />
                <Gem
                    v-else-if="station.is_premium"
                    class="size-3.5 shrink-0 text-amber-500"
                />
            </div>
            <div class="mt-0.5 flex items-center gap-1.5 overflow-hidden">
                <StationFrequencyBadge
                    v-if="station.frequency"
                    :frequency="station.frequency"
                    size="sm"
                    class="shrink-0"
                />
                <p class="truncate text-xs text-muted-foreground">
                    {{ stationSubtitle() }}
                </p>
            </div>
        </Link>
    </div>
</template>
