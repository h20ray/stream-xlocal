<script setup lang="ts">
import { Music, Radio } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface SongItem {
    title: string;
    artist: string;
    genre?: string | null;
    artwork_url?: string | null;
    play_count: number;
}

const props = defineProps<{
    songs: SongItem[];
}>();
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base font-semibold">
                <Music class="size-4 text-primary" />
                {{ $t('radio.analytics.top_songs_title') }}
            </CardTitle>
            <CardDescription>
                {{ $t('radio.analytics.top_songs_subtitle') }}
            </CardDescription>
        </CardHeader>
        <CardContent>
            <template v-if="props.songs.length > 0">
                <div class="space-y-3">
                    <div
                        v-for="(song, index) in props.songs"
                        :key="`${song.title}-${song.artist}-${index}`"
                        class="flex items-center justify-between rounded-lg border border-border/50 bg-background/50 p-2.5 transition-colors hover:bg-accent/30"
                    >
                        <div class="flex items-center gap-3 overflow-hidden">
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground"
                            >
                                {{ index + 1 }}
                            </span>
                            <div
                                class="relative size-9 shrink-0 overflow-hidden rounded-md bg-muted"
                            >
                                <img
                                    v-if="song.artwork_url"
                                    :src="song.artwork_url"
                                    :alt="song.title"
                                    class="size-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex size-full items-center justify-center text-muted-foreground"
                                >
                                    <Radio class="size-4" />
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <p
                                        class="truncate text-sm font-medium text-foreground"
                                    >
                                        {{ song.title }}
                                    </p>
                                    <span
                                        v-if="song.genre"
                                        class="inline-flex shrink-0 items-center rounded-full bg-primary/10 px-1.5 py-0.5 text-[10px] font-medium text-primary"
                                    >
                                        {{ song.genre }}
                                    </span>
                                </div>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ song.artist }}
                                </p>
                            </div>
                        </div>
                        <Badge
                            variant="secondary"
                            class="ml-2 shrink-0 font-medium"
                        >
                            {{ song.play_count }}
                            {{ $t('radio.analytics.plays') }}
                        </Badge>
                    </div>
                </div>
            </template>
            <template v-else>
                <div
                    class="flex h-40 flex-col items-center justify-center rounded-md border border-dashed border-border bg-muted/20"
                >
                    <p class="text-sm font-medium text-muted-foreground">
                        {{ $t('radio.analytics.no_songs_data') }}
                    </p>
                </div>
            </template>
        </CardContent>
    </Card>
</template>
