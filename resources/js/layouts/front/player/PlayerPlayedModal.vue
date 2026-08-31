<script setup lang="ts">
import { Music } from '@lucide/vue';
import { computed } from 'vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { PlayedRequest } from '@/composables/useRequestPlayedNotification';
import type { PlayerState } from '@/composables/useXLocalPlayer';

interface Props {
    playedRequest: PlayedRequest | null;
    state: PlayerState;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'dismiss'): void;
}>();

const showPlayedModal = computed({
    get: () => props.playedRequest !== null,
    set: (val) => {
        if (!val) {
            emit('dismiss');
        }
    },
});
</script>

<template>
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
                                props.playedRequest?.stationLogoUrl ||
                                (props.state.station &&
                                    String(props.state.station.id) ===
                                        String(
                                            props.playedRequest?.stationId,
                                        ) &&
                                    props.state.station.logoUrl)
                            "
                            :src="
                                props.playedRequest?.stationLogoUrl ||
                                props.state.station?.logoUrl ||
                                ''
                            "
                            :alt="props.playedRequest?.stationName"
                            class="size-full animate-pulse object-cover"
                        />
                        <StationPlaceholderIcon v-else />
                    </div>
                </div>

                <DialogTitle
                    class="text-xl font-bold tracking-tight text-foreground"
                >
                    {{
                        props.playedRequest?.isPastPlayed
                            ? $t('player.request_has_been_played')
                            : $t('player.request_is_now_playing')
                    }}
                </DialogTitle>
                <DialogDescription class="mt-1 text-xs text-muted-foreground">
                    <template v-if="props.playedRequest?.isPastPlayed">
                        {{
                            $t('player.request_played_desc', {
                                station: props.playedRequest?.stationName ?? '',
                            })
                        }}
                    </template>
                    <template v-else>
                        {{
                            $t('player.request_playing_desc', {
                                station: props.playedRequest?.stationName ?? '',
                            })
                        }}
                    </template>
                </DialogDescription>
            </DialogHeader>

            <div class="my-6 flex flex-col items-center gap-4">
                <div
                    class="group relative h-28 w-28 shrink-0 overflow-hidden rounded-lg border border-border/40 bg-muted shadow-lg"
                >
                    <img
                        v-if="props.playedRequest?.artworkUrl"
                        :src="props.playedRequest.artworkUrl"
                        :alt="props.playedRequest.title"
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
                        {{ props.playedRequest?.title }}
                    </h3>
                    <p class="mt-1 truncate text-sm text-muted-foreground">
                        {{ props.playedRequest?.artist }}
                    </p>
                </div>
            </div>

            <DialogFooter class="flex sm:justify-center">
                <Button
                    class="w-full px-8 sm:w-auto"
                    @click="showPlayedModal = false"
                >
                    {{ $t('player.awesome') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
