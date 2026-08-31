<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Heart } from '@lucide/vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { getPublicStationUrl } from '@/lib/stationUrl';
import type { StationCard } from './types';

defineProps<{
    stations: StationCard[];
}>();
</script>

<template>
    <Card class="border-border bg-card shadow-xs">
        <CardHeader>
            <div class="flex items-center gap-2">
                <Heart class="size-5 text-rose-500" />
                <CardTitle>{{ $t('profile.favorites.title') }}</CardTitle>
            </div>
            <CardDescription>{{
                $t('profile.favorites.desc')
            }}</CardDescription>
        </CardHeader>
        <CardContent>
            <div v-if="stations.length" class="grid gap-3 sm:grid-cols-2">
                <Link
                    v-for="station in stations"
                    :key="station.id"
                    :href="getPublicStationUrl(station)"
                    class="group flex items-center gap-3 rounded-xl border border-border/70 p-3 transition-all duration-300 hover:border-primary/40 hover:bg-accent/40"
                >
                    <div
                        class="size-11 shrink-0 overflow-hidden rounded-lg bg-secondary"
                    >
                        <img
                            v-if="station.logo_url"
                            :src="station.logo_url"
                            :alt="station.name"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center overflow-hidden"
                        >
                            <StationPlaceholderIcon />
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p
                            class="truncate text-sm font-semibold text-foreground"
                        >
                            {{ station.name }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                [station.genre, station.country]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
                </Link>
            </div>
            <div
                v-else
                class="flex flex-col items-center gap-2 py-10 text-center"
            >
                <Heart class="size-8 text-muted-foreground/50" />
                <p class="text-sm text-muted-foreground">
                    {{ $t('profile.favorites.empty') }}
                </p>
            </div>
        </CardContent>
    </Card>
</template>
