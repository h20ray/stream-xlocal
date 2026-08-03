<script setup lang="ts">
import { Mic2 } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface ArtistItem {
    artist: string;
    play_count: number;
}

const props = defineProps<{
    artists: ArtistItem[];
}>();
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base font-semibold">
                <Mic2 class="size-4 text-primary" />
                {{ $t('radio.analytics.top_artists_title') }}
            </CardTitle>
            <CardDescription>
                {{ $t('radio.analytics.top_artists_subtitle') }}
            </CardDescription>
        </CardHeader>
        <CardContent>
            <template v-if="props.artists.length > 0">
                <div class="space-y-3">
                    <div
                        v-for="(artistItem, index) in props.artists"
                        :key="`${artistItem.artist}-${index}`"
                        class="flex items-center justify-between rounded-lg border border-border/50 bg-background/50 p-2.5 transition-colors hover:bg-accent/30"
                    >
                        <div class="flex items-center gap-3 overflow-hidden">
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground"
                            >
                                {{ index + 1 }}
                            </span>
                            <p
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ artistItem.artist }}
                            </p>
                        </div>
                        <Badge
                            variant="outline"
                            class="ml-2 shrink-0 font-medium"
                        >
                            {{ artistItem.play_count }}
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
                        {{ $t('radio.analytics.no_artists_data') }}
                    </p>
                </div>
            </template>
        </CardContent>
    </Card>
</template>
