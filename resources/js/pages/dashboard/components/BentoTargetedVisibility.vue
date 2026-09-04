<script setup lang="ts">
import { Disc, Flame, Headphones, Mic, Music, Radio } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

const props = defineProps<{
    genres: Array<{
        id: number;
        name: string;
        slug: string;
        count: number;
    }>;
}>();

const { t } = useI18n();

const genreIcons = [Music, Mic, Flame, Disc, Radio];

const visibleGenres = computed(() => {
    return props.genres.slice(0, 4).map((g, idx) => ({
        ...g,
        icon: genreIcons[idx % genreIcons.length],
    }));
});
</script>

<template>
    <Card class="flex flex-col justify-between border-border bg-card shadow-sm">
        <CardContent
            class="relative flex h-64 items-center justify-center overflow-hidden p-6"
        >
            <!-- Concentric Radar / Sonar Rings -->
            <svg
                viewBox="0 0 200 200"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                class="pointer-events-none size-48 text-border select-none"
            >
                <circle
                    cx="100"
                    cy="100"
                    r="92"
                    stroke="currentColor"
                    stroke-opacity="0.3"
                    stroke-width="1.5"
                />
                <circle
                    cx="100"
                    cy="100"
                    r="70"
                    stroke="currentColor"
                    stroke-opacity="0.5"
                    stroke-width="1.5"
                />
                <circle
                    cx="100"
                    cy="100"
                    r="46"
                    stroke="currentColor"
                    stroke-opacity="0.8"
                    stroke-width="1.5"
                />
            </svg>

            <!-- Center Pulsing Broadcast Avatar -->
            <div
                class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2"
            >
                <Avatar
                    class="size-14 rounded-full border-2 border-primary/20 bg-background shadow-md"
                >
                    <AvatarFallback class="bg-primary/10 text-primary">
                        <Headphones class="size-6" />
                    </AvatarFallback>
                </Avatar>
            </div>

            <!-- Orbiting Category Badges -->
            <template v-if="visibleGenres[0]">
                <div
                    class="absolute top-6 left-6 -rotate-6 transition-transform duration-300 hover:scale-105"
                >
                    <Badge
                        variant="outline"
                        class="gap-1.5 border-border bg-background px-2.5 py-1 text-xs font-medium text-foreground shadow-xs"
                    >
                        <component
                            :is="visibleGenres[0].icon"
                            class="size-3.5 text-primary"
                        />
                        <span class="max-w-28 truncate">{{
                            visibleGenres[0].name
                        }}</span>
                    </Badge>
                </div>
            </template>

            <template v-if="visibleGenres[1]">
                <div
                    class="absolute top-6 right-6 rotate-6 transition-transform duration-300 hover:scale-105"
                >
                    <Badge
                        variant="outline"
                        class="gap-1.5 border-border bg-background px-2.5 py-1 text-xs font-medium text-foreground shadow-xs"
                    >
                        <component
                            :is="visibleGenres[1].icon"
                            class="size-3.5 text-primary"
                        />
                        <span class="max-w-28 truncate">{{
                            visibleGenres[1].name
                        }}</span>
                    </Badge>
                </div>
            </template>

            <template v-if="visibleGenres[2]">
                <div
                    class="absolute bottom-6 left-8 rotate-6 transition-transform duration-300 hover:scale-105"
                >
                    <Badge
                        variant="outline"
                        class="gap-1.5 border-border bg-background px-2.5 py-1 text-xs font-medium text-foreground shadow-xs"
                    >
                        <component
                            :is="visibleGenres[2].icon"
                            class="size-3.5 text-primary"
                        />
                        <span class="max-w-28 truncate">{{
                            visibleGenres[2].name
                        }}</span>
                    </Badge>
                </div>
            </template>

            <template v-if="visibleGenres[3]">
                <div
                    class="absolute right-8 bottom-6 -rotate-6 transition-transform duration-300 hover:scale-105"
                >
                    <Badge
                        variant="outline"
                        class="gap-1.5 border-border bg-background px-2.5 py-1 text-xs font-medium text-foreground shadow-xs"
                    >
                        <component
                            :is="visibleGenres[3].icon"
                            class="size-3.5 text-primary"
                        />
                        <span class="max-w-28 truncate">{{
                            visibleGenres[3].name
                        }}</span>
                    </Badge>
                </div>
            </template>
        </CardContent>

        <CardContent
            class="flex flex-col gap-1.5 border-t border-border/60 p-6 pt-4"
        >
            <h3 class="text-lg font-semibold tracking-tight text-foreground">
                {{ t('dashboard.targeted_visibility_title') }}
            </h3>
            <p class="text-sm text-muted-foreground">
                {{ t('dashboard.targeted_visibility_desc') }}
            </p>
        </CardContent>
    </Card>
</template>
