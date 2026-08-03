<script setup lang="ts">
import { Music, Send } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

export interface RequestableSong {
    request_id: string;
    title: string;
    artist: string;
    album: string;
    art: string | null;
}

interface Props {
    items: RequestableSong[];
    isLoading: boolean;
    hasLoaded: boolean;
    isSubmitting: string | null;
    hasPending: boolean;
    isOutsideRadius: boolean;
    page: number;
    totalPages: number;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'request', song: RequestableSong): void;
    (e: 'pageChange', newPage: number): void;
}>();
</script>

<template>
    <div class="space-y-3">
        <!-- Skeleton loading state -->
        <div v-if="props.isLoading && !props.hasLoaded" class="space-y-2">
            <div
                v-for="i in 5"
                :key="i"
                class="flex animate-pulse items-center justify-between rounded-lg border p-3"
            >
                <div class="flex items-center gap-3">
                    <div class="size-10 rounded bg-muted"></div>
                    <div class="space-y-1">
                        <div class="h-4 w-32 rounded bg-muted"></div>
                        <div class="h-3 w-24 rounded bg-muted"></div>
                    </div>
                </div>
                <div class="h-8 w-20 rounded bg-muted"></div>
            </div>
        </div>

        <!-- Track items list -->
        <div
            v-else-if="props.items.length > 0"
            class="divide-y divide-border/50 rounded-lg border bg-card"
        >
            <div
                v-for="song in props.items"
                :key="song.request_id"
                class="flex items-center justify-between p-3 transition-colors hover:bg-muted/50"
            >
                <div class="flex min-w-0 flex-1 items-center gap-3 pr-3">
                    <div
                        class="relative size-10 shrink-0 overflow-hidden rounded bg-muted"
                    >
                        <img
                            v-if="song.art"
                            :src="song.art"
                            :alt="song.title"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center text-muted-foreground"
                        >
                            <Music class="size-5" />
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ song.title }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ song.artist }}
                        </p>
                    </div>
                </div>

                <Button
                    size="sm"
                    variant="secondary"
                    :disabled="
                        props.isSubmitting === song.request_id ||
                        props.hasPending ||
                        props.isOutsideRadius
                    "
                    @click="emit('request', song)"
                >
                    <Spinner
                        v-if="props.isSubmitting === song.request_id"
                        class="mr-1.5 size-3.5"
                    />
                    <Send v-else class="mr-1.5 size-3.5" />
                    {{ $t('radio.stations.request_song') }}
                </Button>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else-if="props.hasLoaded"
            class="rounded-lg border border-dashed p-8 text-center text-muted-foreground"
        >
            <Music class="mx-auto size-8 opacity-50" />
            <p class="mt-2 text-sm">
                {{ $t('radio.stations.no_songs_found') }}
            </p>
        </div>

        <!-- Pagination -->
        <div
            v-if="props.totalPages > 1"
            class="flex items-center justify-between pt-2"
        >
            <Button
                variant="outline"
                size="sm"
                :disabled="props.page <= 1 || props.isLoading"
                @click="emit('pageChange', props.page - 1)"
            >
                {{ $t('common.previous') }}
            </Button>
            <span class="text-xs text-muted-foreground">
                {{ props.page }} / {{ props.totalPages }}
            </span>
            <Button
                variant="outline"
                size="sm"
                :disabled="props.page >= props.totalPages || props.isLoading"
                @click="emit('pageChange', props.page + 1)"
            >
                {{ $t('common.next') }}
            </Button>
        </div>
    </div>
</template>
