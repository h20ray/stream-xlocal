<script setup lang="ts">
import {
    AlertCircle,
    Headphones,
    Loader2,
    MessageSquare,
    Radio,
    VolumeX,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { usePlaybackErrorFallback } from '@/composables/player/usePlaybackErrorFallback';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';

const {
    isModalOpen,
    failedStation,
    fallbackReason,
    verifiedStation,
    candidatePool,
    isVerifying,
    countdown,
    registerAutoPlayHandler,
    playVerifiedNow,
    contactCS,
    dismiss,
} = usePlaybackErrorFallback();

const { play } = useXLocalPlayer();

const activeCandidate = computed(
    () => verifiedStation.value ?? candidatePool.value[0] ?? null,
);

onMounted(() => {
    registerAutoPlayHandler((station) => {
        play(station);
    });
});

onUnmounted(() => {
    registerAutoPlayHandler(null);
});

function handleSwitchStation(): void {
    playVerifiedNow((station) => {
        play(station);
    });
}
</script>

<template>
    <Dialog
        v-model:open="isModalOpen"
        :aria-label="
            fallbackReason === 'silence'
                ? $t('player.silence_modal_title')
                : $t('player.error_modal_title')
        "
    >
        <DialogContent
            class="z-50 max-w-md rounded-2xl border border-border/60 bg-background/95 p-6 shadow-2xl backdrop-blur-xl"
        >
            <DialogHeader class="flex flex-col items-center text-center">
                <!-- Icon Ring with Contextual Pulse -->
                <div
                    class="relative mb-4 flex size-16 items-center justify-center"
                >
                    <span
                        :class="[
                            'absolute inset-0 animate-ping rounded-full duration-1000',
                            fallbackReason === 'silence'
                                ? 'bg-amber-500/15'
                                : 'bg-destructive/15',
                        ]"
                    />
                    <div
                        :class="[
                            'relative z-10 flex size-16 items-center justify-center rounded-full border shadow-sm',
                            fallbackReason === 'silence'
                                ? 'border-amber-500/20 bg-amber-500/10 text-amber-500'
                                : 'border-destructive/20 bg-destructive/10 text-destructive',
                        ]"
                    >
                        <VolumeX
                            v-if="fallbackReason === 'silence'"
                            class="size-8"
                        />
                        <AlertCircle v-else class="size-8" />
                    </div>
                </div>

                <DialogTitle
                    class="text-lg font-bold tracking-tight text-foreground sm:text-xl"
                >
                    {{
                        fallbackReason === 'silence'
                            ? $t('player.silence_modal_title')
                            : $t('player.error_modal_title')
                    }}
                </DialogTitle>

                <DialogDescription
                    class="mt-2 text-xs leading-relaxed text-muted-foreground sm:text-sm"
                >
                    {{
                        fallbackReason === 'silence'
                            ? $t('player.silence_modal_desc')
                            : $t('player.error_modal_desc')
                    }}
                </DialogDescription>
            </DialogHeader>

            <!-- Failed Station Info Badge -->
            <div
                v-if="failedStation"
                class="mt-1 flex items-center justify-center gap-2 rounded-lg border border-border/40 bg-muted/40 px-3 py-2 text-xs text-muted-foreground"
            >
                <Radio class="size-3.5 shrink-0 text-muted-foreground/70" />
                <span class="truncate font-medium text-foreground">{{
                    failedStation.name
                }}</span>
            </div>

            <!-- Simple Candidate Preview -->
            <div
                v-if="activeCandidate"
                class="my-2 flex items-center gap-3 rounded-xl border border-border/50 bg-muted/30 p-2.5 transition-all"
            >
                <div
                    class="relative size-10 shrink-0 overflow-hidden rounded-lg border border-border/50 bg-background shadow-xs"
                >
                    <img
                        v-if="activeCandidate.logoUrl"
                        :src="activeCandidate.logoUrl"
                        :alt="activeCandidate.name"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="flex size-full items-center justify-center bg-muted text-muted-foreground"
                    >
                        <Headphones class="size-4" />
                    </div>
                </div>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-foreground">
                        {{ activeCandidate.name }}
                    </p>
                </div>

                <Loader2
                    v-if="isVerifying && !verifiedStation"
                    class="size-4 shrink-0 animate-spin text-muted-foreground"
                />
            </div>

            <!-- Footer Actions -->
            <DialogFooter class="mt-4 flex flex-col gap-2 sm:flex-col">
                <!-- Primary Action: Switch to Priority Station -->
                <Button
                    class="h-10 w-full font-semibold shadow-md"
                    :disabled="
                        !verifiedStation &&
                        candidatePool.length === 0 &&
                        isVerifying
                    "
                    @click="handleSwitchStation"
                >
                    <Loader2
                        v-if="isVerifying && !verifiedStation"
                        class="mr-2 size-4 animate-spin"
                    />
                    <span v-if="!isVerifying && candidatePool.length === 0">
                        {{ $t('player.fallback_unavailable') }}
                    </span>
                    <span v-else>
                        {{
                            $t('player.switch_to_other_content', {
                                seconds: countdown,
                            })
                        }}
                    </span>
                </Button>

                <!-- Secondary Action: Keep Waiting (for silence) or Contact Support (for error) -->
                <Button
                    v-if="fallbackReason === 'silence'"
                    variant="outline"
                    class="h-10 w-full border-border/70 font-medium"
                    @click="dismiss"
                >
                    <span>{{ $t('player.keep_waiting') }}</span>
                </Button>

                <Button
                    v-else
                    variant="outline"
                    class="h-10 w-full gap-2 border-border/70 font-medium"
                    @click="contactCS"
                >
                    <MessageSquare class="size-4 text-primary" />
                    <span>{{ $t('player.contact_cs') }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
