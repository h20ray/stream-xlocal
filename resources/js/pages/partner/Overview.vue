<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity,
    Check,
    Copy,
    ExternalLink,
    Link2,
    Radio,
    RefreshCw,
    Signal,
    SlidersHorizontal,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { getPublicStationUrl } from '@/lib/stationUrl';

interface StationProps {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    status: string;
    visibility: string;
    health_status: string;
    logo_url: string | null;
    stream_url: string;
    custom_slug: string | null;
    country?: string | null;
    is_premium?: boolean;
    route_alias?: string | null;
    metadata?: {
        title?: string | null;
        artist?: string | null;
        listeners?: number | null;
    } | null;
}

const props = defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();

const copied = ref(false);
const refreshing = ref(false);

const publicPath = computed(() => getPublicStationUrl(props.station));

const publicUrl = computed(() =>
    typeof window !== 'undefined'
        ? `${window.location.origin}${publicPath.value}`
        : publicPath.value,
);

async function copyLink(): Promise<void> {
    if (typeof navigator !== 'undefined' && navigator.clipboard) {
        await navigator.clipboard.writeText(publicUrl.value);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    }
}

function refreshMetadata(): void {
    refreshing.value = true;
    router.post(
        '/partner/refresh',
        { station_id: props.station.id },
        {
            preserveScroll: true,
            onFinish: () => {
                refreshing.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('partner.overview.title')" />

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight">
                {{ t('partner.overview.title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{
                    t('partner.overview.subtitle') ||
                    'View real-time station metrics and performance.'
                }}
            </p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Listeners -->
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('partner.overview.listeners') }}
                    </CardTitle>
                    <Users class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ station.metadata?.listeners ?? 0 }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{
                            t('partner.overview.listeners_desc') ||
                            'Current active streams'
                        }}
                    </p>
                </CardContent>
            </Card>

            <!-- Health Status -->
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('partner.overview.health') }}
                    </CardTitle>
                    <Signal
                        class="size-4"
                        :class="
                            station.health_status === 'healthy'
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-amber-600 dark:text-amber-400'
                        "
                    />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold capitalize">
                        {{ station.health_status }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{
                            t('partner.overview.health_desc') ||
                            'Live stream status'
                        }}
                    </p>
                </CardContent>
            </Card>

            <!-- Stream URL -->
            <Card class="sm:col-span-2">
                <CardHeader
                    class="flex flex-row items-center justify-between pb-2"
                >
                    <CardTitle
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('partner.overview.stream') }}
                    </CardTitle>
                    <Radio class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="truncate font-mono text-sm text-foreground">
                        {{ station.stream_url }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{
                            t('partner.overview.stream_desc') ||
                            'Broadcast source URL'
                        }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            <!-- Now Playing details -->
            <Card class="md:col-span-2">
                <CardHeader>
                    <CardTitle>{{
                        t('partner.overview.now_playing') ||
                        'Currently Broadcasting'
                    }}</CardTitle>
                    <CardDescription>
                        {{
                            t('partner.overview.now_playing_desc') ||
                            'Metadata received from active stream'
                        }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex items-center gap-4">
                    <div
                        class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-muted"
                    >
                        <Activity class="size-6 animate-pulse text-primary" />
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-lg font-semibold">
                            {{
                                station.metadata?.title ||
                                t('partner.overview.offline')
                            }}
                        </div>
                        <div class="truncate text-sm text-muted-foreground">
                            {{
                                station.metadata?.artist ||
                                t('partner.overview.no_metadata')
                            }}
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Status card -->
            <Card>
                <CardHeader>
                    <CardTitle>{{
                        t('partner.overview.station_info')
                    }}</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="flex justify-between border-b pb-2 text-sm">
                        <span class="text-muted-foreground">{{
                            t('partner.overview.status')
                        }}</span>
                        <span class="font-medium capitalize">{{
                            station.status
                        }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2 text-sm">
                        <span class="text-muted-foreground">{{
                            t('partner.overview.visibility')
                        }}</span>
                        <span class="font-medium capitalize">{{
                            station.visibility
                        }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-muted-foreground">{{
                            t('partner.overview.custom_url')
                        }}</span>
                        <span class="font-mono text-primary">{{
                            station.custom_slug || '-'
                        }}</span>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Short Link & Quick Actions -->
        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    <Link2 class="size-5 text-primary" />
                    {{ t('partner.overview.short_link') }}
                </CardTitle>
                <CardDescription>
                    {{ t('partner.overview.short_link_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div
                    class="flex min-w-0 flex-1 items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2"
                >
                    <span class="truncate font-mono text-sm text-foreground">
                        {{ publicUrl }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        @click="copyLink"
                    >
                        <Check v-if="copied" class="size-4 text-emerald-500" />
                        <Copy v-else class="size-4" />
                        {{
                            copied
                                ? t('partner.overview.copied')
                                : t('partner.overview.copy_link')
                        }}
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        as-child
                        class="gap-1.5"
                    >
                        <a
                            :href="publicPath"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <ExternalLink class="size-4" />
                            {{ t('partner.overview.open_public') }}
                        </a>
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        :disabled="refreshing"
                        @click="refreshMetadata"
                    >
                        <RefreshCw
                            class="size-4"
                            :class="{ 'animate-spin': refreshing }"
                        />
                        {{ t('partner.overview.refresh_metadata') }}
                    </Button>
                    <Button
                        variant="secondary"
                        size="sm"
                        as-child
                        class="gap-1.5"
                    >
                        <Link href="/partner/profile">
                            <SlidersHorizontal class="size-4" />
                            {{ t('partner.nav.profile') }}
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
