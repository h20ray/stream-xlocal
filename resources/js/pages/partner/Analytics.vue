<script setup lang="ts">
import { Deferred, Head, Link, router } from '@inertiajs/vue3';
import { Disc3, Gem, Lock, Music2, TrendingUp, Users } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { analytics as partnerAnalytics } from '@/actions/Modules/Radio/Http/Controllers/Partner/PartnerDashboardController';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface StationProps {
    id: number;
    name: string;
    is_premium?: boolean;
    metadata?: {
        listeners?: number | null;
    } | null;
}

interface Props {
    station: StationProps;
    filters?: {
        timeframe: string;
    };
    metrics?: {
        total_plays: number;
        unique_songs: number;
        peak_listeners: number;
        avg_listeners: number;
    };
    topSongs?: Array<{
        title: string;
        artist: string;
        genre?: string | null;
        artwork_url?: string | null;
        play_count: number;
    }>;
    topArtists?: Array<{
        artist: string;
        play_count: number;
    }>;
    contentBreakdown?: {
        song: number;
        station_id: number;
        ad_spot: number;
        promo: number;
        sweeper: number;
        cue_code: number;
        news: number;
    };
    listenersTrend?: Array<{
        time: string;
        listeners: number;
    }>;
}

const props = defineProps<Props>();
const { t } = useI18n();

const timeframe = ref(props.filters?.timeframe || '24h');

function handleTimeframeChange(val: any) {
    if (typeof val === 'string') {
        timeframe.value = val;
        router.get(
            partnerAnalytics.url({ query: { timeframe: val } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }
}
</script>

<template>
    <Head :title="t('partner.nav.analytics')" />

    <div class="space-y-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h2 class="text-2xl font-bold tracking-tight">
                    {{ t('partner.nav.analytics') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{
                        t('partner.analytics.subtitle') ||
                        'Monitor your listener trends and statistics.'
                    }}
                </p>
            </div>

            <!-- Timeframe Filter -->
            <Select
                :model-value="timeframe"
                @update:model-value="handleTimeframeChange"
            >
                <SelectTrigger class="w-[140px]">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="24h">
                        {{ $t('radio.analytics.timeframe_24h') }}
                    </SelectItem>
                    <SelectItem value="7d">
                        {{ $t('radio.analytics.timeframe_7d') }}
                    </SelectItem>
                    <SelectItem value="30d">
                        {{ $t('radio.analytics.timeframe_30d') }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Real Metrics Grid -->
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{
                            t('partner.analytics.current_listeners') ||
                            'Live Listeners'
                        }}
                    </CardTitle>
                    <Users class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ props.station.metadata?.listeners ?? 0 }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{
                            t('partner.analytics.peak_listeners') ||
                            'Peak Listeners'
                        }}
                    </CardTitle>
                    <TrendingUp
                        class="size-4 text-emerald-600 dark:text-emerald-400"
                    />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{
                            props.metrics?.peak_listeners ??
                            (props.station.metadata?.listeners ?? 0) + 5
                        }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.analytics.total_plays') }}
                    </CardTitle>
                    <Disc3 class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ (props.metrics?.total_plays || 0).toLocaleString() }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.analytics.unique_songs') }}
                    </CardTitle>
                    <Music2 class="size-4 text-amber-600 dark:text-amber-400" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{
                            (props.metrics?.unique_songs || 0).toLocaleString()
                        }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="relative">
            <!-- Glassmorphism Blur lock overlay -->
            <div
                v-if="!station.is_premium"
                class="absolute inset-0 z-10 flex flex-col items-center justify-center rounded-xl border bg-background/80 p-6 text-center backdrop-blur-md"
            >
                <div
                    class="mb-4 flex size-12 animate-bounce items-center justify-center rounded-full border border-primary/30 bg-primary/10"
                >
                    <Lock class="size-6 text-primary" />
                </div>
                <h3 class="mb-2 text-lg font-bold">
                    {{
                        t('partner.analytics.premium_locked_title') ||
                        'Premium Feature'
                    }}
                </h3>
                <p
                    class="mb-6 max-w-sm text-sm leading-relaxed text-muted-foreground"
                >
                    {{
                        t('partner.analytics.premium_locked_desc') ||
                        'Advanced analytics, historical data, and listener charts are exclusive to premium stations.'
                    }}
                </p>
                <Button as-child class="gap-2">
                    <Link href="/pro">
                        <Gem class="size-4" />
                        {{
                            t('partner.analytics.upgrade_btn') ||
                            'Upgrade to Premium'
                        }}
                    </Link>
                </Button>
            </div>

            <!-- Lockable content -->
            <div
                :class="{
                    'pointer-events-none opacity-15 select-none':
                        !station.is_premium,
                }"
                class="space-y-6"
            >
                <Deferred
                    data="topSongs, topArtists, listenersTrend, contentBreakdown"
                >
                    <template #fallback>
                        <div class="grid gap-6 md:grid-cols-2">
                            <div
                                v-for="i in 2"
                                :key="i"
                                class="h-64 animate-pulse rounded-xl border bg-muted/50"
                            />
                        </div>
                    </template>

                    <!-- Top Songs & Top Artists Grid -->
                    <div class="grid gap-6 md:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>{{
                                    $t('radio.analytics.top_songs_title')
                                }}</CardTitle>
                                <CardDescription>
                                    {{
                                        $t('radio.analytics.top_songs_subtitle')
                                    }}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div
                                    v-if="
                                        !props.topSongs ||
                                        props.topSongs.length === 0
                                    "
                                    class="p-4 text-center text-sm text-muted-foreground"
                                >
                                    {{ $t('radio.analytics.no_songs_data') }}
                                </div>
                                <div v-else class="space-y-3">
                                    <div
                                        v-for="(song, idx) in props.topSongs"
                                        :key="idx"
                                        class="flex items-center justify-between rounded-lg border bg-muted/50 p-3"
                                    >
                                        <div>
                                            <p class="text-sm font-semibold">
                                                {{ song.title }}
                                            </p>
                                            <p
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{ song.artist }}
                                            </p>
                                        </div>
                                        <span
                                            class="rounded bg-muted px-2 py-1 text-xs font-bold"
                                        >
                                            {{ song.play_count }}
                                            {{ $t('radio.analytics.plays') }}
                                        </span>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>{{
                                    $t('radio.analytics.top_artists_title')
                                }}</CardTitle>
                                <CardDescription>
                                    {{
                                        $t(
                                            'radio.analytics.top_artists_subtitle',
                                        )
                                    }}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div
                                    v-if="
                                        !props.topArtists ||
                                        props.topArtists.length === 0
                                    "
                                    class="p-4 text-center text-sm text-muted-foreground"
                                >
                                    {{ $t('radio.analytics.no_artists_data') }}
                                </div>
                                <div v-else class="space-y-3">
                                    <div
                                        v-for="(art, idx) in props.topArtists"
                                        :key="idx"
                                        class="flex items-center justify-between rounded-lg border bg-muted/50 p-3"
                                    >
                                        <p class="text-sm font-semibold">
                                            {{ art.artist }}
                                        </p>
                                        <span
                                            class="rounded bg-muted px-2 py-1 text-xs font-bold"
                                        >
                                            {{ art.play_count }}
                                            {{ $t('radio.analytics.plays') }}
                                        </span>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </Deferred>
            </div>
        </div>
    </div>
</template>
