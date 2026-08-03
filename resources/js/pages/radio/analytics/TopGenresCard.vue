<script setup lang="ts">
import { Disc } from '@lucide/vue';
import { computed } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export interface GenreItem {
    genre: string;
    play_count: number;
}

const props = defineProps<{
    genres: GenreItem[];
}>();

const totalGenrePlays = computed(() => {
    return props.genres.reduce((acc, g) => acc + g.play_count, 0);
});

const genreColors = [
    'bg-primary',
    'bg-purple-500',
    'bg-indigo-500',
    'bg-emerald-500',
    'bg-amber-500',
    'bg-rose-500',
];
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base font-semibold">
                <Disc class="size-5 text-primary" />
                {{ $t('radio.analytics.top_genres_title') }}
            </CardTitle>
        </CardHeader>
        <CardContent>
            <div
                v-if="genres.length === 0"
                class="flex h-[200px] items-center justify-center rounded-lg border border-dashed border-border bg-muted/20"
            >
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.analytics.no_genres_data') }}
                </p>
            </div>
            <div v-else class="space-y-4">
                <div
                    v-for="(item, idx) in genres"
                    :key="item.genre"
                    class="space-y-1.5"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span
                            class="flex items-center gap-2 font-medium text-foreground"
                        >
                            <span
                                class="size-2 rounded-full"
                                :class="genreColors[idx % genreColors.length]"
                            />
                            {{ item.genre }}
                        </span>
                        <span class="text-muted-foreground">
                            {{ item.play_count }}
                            {{ $t('radio.analytics.plays') }} ({{
                                totalGenrePlays > 0
                                    ? Math.round(
                                          (item.play_count / totalGenrePlays) *
                                              100,
                                      )
                                    : 0
                            }}%)
                        </span>
                    </div>
                    <!-- Progress Bar -->
                    <div
                        class="h-2 w-full overflow-hidden rounded-full bg-muted/40"
                    >
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="genreColors[idx % genreColors.length]"
                            :style="{
                                width: `${totalGenrePlays > 0 ? Math.max((item.play_count / totalGenrePlays) * 100, 4) : 0}%`,
                            }"
                        />
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
