<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BadgeCheck, Headphones, Heart, Pause, Play } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { usePlayerStore } from '@/composables/usePlayerStore';

interface SocialLink { platform: string; url: string; }
interface GalleryImage { id: number; url: string; alt: string; }
interface RelatedStation { id: number; name: string; slug: string; country: string | null; country_code: string | null; genre: string | null; logo_url: string | null; stream_url: string; cover_url: string | null; listeners: number; }

interface StationProfile {
    id: number; name: string; slug: string; country: string | null; country_code: string | null;
    genre: string | null; description: string | null; stream_url: string;
    logo_url: string | null; cover_url: string | null; banner_url: string | null;
    listeners: number; is_verified: boolean; broadcast_year: number | null;
    social_links: SocialLink[]; primary_color: string | null; secondary_color: string | null;
    api_base_url: string | null; station_identifier: string | null;
    metadata: { title: string; artist: string } | null;
}

const props = defineProps<{ station: StationProfile; gallery: GalleryImage[]; related: RelatedStation[]; isFollowing: boolean }>();

const { play, pause, isStationPlaying } = usePlayerStore();
const isFollowed = ref(props.isFollowing);
const isCurrentPlaying = computed(() => isStationPlaying(props.station.id));
const primary = computed(() => props.station.primary_color ?? 'var(--primary)');
const secondary = computed(() => props.station.secondary_color ?? 'var(--secondary)');

function togglePlay(): void {
    if (isCurrentPlaying.value) {
        pause();
    } else {
        play({
            id: props.station.id, name: props.station.name, slug: props.station.slug,
            country: props.station.country, streamUrl: props.station.stream_url,
            logoUrl: props.station.logo_url, coverUrl: props.station.cover_url,
            primaryColor: props.station.primary_color ?? null, secondaryColor: props.station.secondary_color ?? null,
            apiBaseUrl: props.station.api_base_url ?? null, stationIdentifier: props.station.station_identifier ?? null,
        });
    }
}

function toggleFollow(): void {
    router.post(`/radio/${props.station.id}/follow`, {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isFollowed.value = !isFollowed.value;
        },
    });
}
</script>

<template>
    <Head :title="station.name" />

    <!-- Hero -->
        <section class="relative overflow-hidden">
            <div class="absolute inset-0">
                <img v-if="station.banner_url || station.cover_url" :src="station.banner_url ?? station.cover_url ?? ''" :alt="station.name" class="size-full object-cover" />
                <div v-else class="size-full bg-gradient-to-br from-muted to-muted/50" />
                <div class="absolute inset-0 bg-gradient-to-t from-background via-background/80 to-transparent" />
            </div>
            <div class="relative mx-auto max-w-5xl px-4 pt-16 pb-10 sm:px-6 sm:pt-24 sm:pb-16">
                <div class="flex flex-col items-start gap-6 sm:flex-row sm:items-end">
                    <div class="size-32 shrink-0 overflow-hidden rounded-2xl border-2 border-border/20 bg-card/20 shadow-2xl backdrop-blur-sm sm:size-48">
                        <img v-if="station.logo_url" :src="station.logo_url" :alt="station.name" class="size-full object-cover" />
                        <div v-else class="flex size-full items-center justify-center">
                            <Headphones class="size-16 text-muted-foreground/30" />
                        </div>
                    </div>
                    <div class="flex-1">
                        <div v-if="station.is_verified" class="flex items-center gap-2">
                            <BadgeCheck class="size-5 text-blue-400" />
                            <span class="text-xs font-medium text-blue-400">{{ $t('front.station.verified') }}</span>
                        </div>
                        <h1 class="mt-1 text-3xl font-bold sm:text-5xl">{{ station.name }}</h1>
                        <p v-if="station.genre" class="mt-2 text-sm text-muted-foreground">{{ station.genre }}<span v-if="station.country" class="ml-2">· {{ station.country }}</span></p>
                        <div v-if="station.listeners > 0" class="mt-2 flex items-center gap-1 text-sm text-muted-foreground">
                            <Headphones class="size-4" /> {{ $t('front.station.listeners', { count: station.listeners }) }}
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex items-center gap-3">
                    <Button size="lg" class="gap-2 border-0" :style="{ background: `linear-gradient(135deg, ${primary}, ${secondary})`, boxShadow: `0 4px 20px ${primary}40` }" @click="togglePlay">
                        <Pause v-if="isCurrentPlaying" class="size-5" fill="currentColor" /><Play v-else class="size-5 translate-x-px" fill="currentColor" />
                        {{ isCurrentPlaying ? $t('player.pause') : $t('player.play') }}
                    </Button>
                    <Button :variant="isFollowed ? 'default' : 'outline'" size="lg" class="gap-2" @click="toggleFollow">
                        <Heart class="size-4" :class="{ 'fill-current': isFollowed }" />
                        {{ isFollowed ? $t('front.station.following') : $t('front.station.follow') }}
                    </Button>
                </div>
            </div>
        </section>

        <!-- Content -->
        <div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6">
            <div class="grid gap-10 lg:grid-cols-3">
                <div class="space-y-10 lg:col-span-2">
                    <section v-if="station.description">
                        <h2 class="mb-4 text-lg font-semibold">{{ $t('front.station.about') }}</h2>
                        <Card class="p-6">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-muted-foreground">{{ station.description }}</p>
                        </Card>
                    </section>
                    <section v-if="gallery.length">
                        <h2 class="mb-4 text-lg font-semibold">{{ $t('front.station.gallery') }}</h2>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <div v-for="img in gallery" :key="img.id" class="overflow-hidden rounded-xl">
                                <img :src="img.url" :alt="img.alt" class="aspect-square w-full object-cover transition-transform hover:scale-105" />
                            </div>
                        </div>
                    </section>
                </div>
                <div class="space-y-8">
                    <section v-if="related.length">
                        <h2 class="mb-3 text-sm font-semibold text-muted-foreground uppercase tracking-wider">{{ $t('front.station.related') }}</h2>
                        <div class="space-y-2">
                            <Link
                                v-for="rel in related"
                                :key="rel.id"
                                :href="`/radio/${(rel.country_code ?? rel.country ?? 'intl').toLowerCase()}/${rel.slug}`"
                                class="flex flex-row items-center gap-3 rounded-xl border bg-card p-3 transition-colors hover:bg-muted/50"
                            >
                                <div class="size-10 shrink-0 overflow-hidden rounded-lg bg-muted">
                                    <img v-if="rel.logo_url" :src="rel.logo_url" :alt="rel.name" class="size-full object-cover" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ rel.name }}</p>
                                    <p class="truncate text-xs text-muted-foreground">{{ rel.genre }}</p>
                                </div>
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </div>
</template>
