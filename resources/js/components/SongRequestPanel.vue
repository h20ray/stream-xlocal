<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    Music,
    RefreshCw,
    Search,
    Send,
    X,
} from '@lucide/vue';
import { computed, onMounted, onScopeDispose, ref, watch } from 'vue';
import {
    requestableSongs,
    submitRequest,
} from '@/actions/Modules/Radio/Http/Controllers/Front/SongRequestController';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import {
    useRequestPlayedNotification,
    matchTrack,
} from '@/composables/useRequestPlayedNotification';
import { useXlocalPlayer } from '@/composables/useXlocalPlayer';

interface RequestableSong {
    request_id: string;
    title: string;
    artist: string;
    album: string;
    art: string | null;
}

const props = defineProps<{
    stationId: number;
    stationName: string;
    stationSlug: string;
    stationLogoUrl?: string | null;
    apiBaseUrl?: string | null;
    stationIdentifier?: string | null;
}>();

const { pendingRequest, registerRequest, requestNotificationPermission } =
    useRequestPlayedNotification();

const { state: playerState } = useXlocalPlayer();

// Geofencing / Location validation state
const locationState = ref<'idle' | 'prompt' | 'loading' | 'ready' | 'failed'>(
    'idle',
);
const locationError = ref<string | null>(null);
const userCoordinates = ref<{ latitude: number; longitude: number } | null>(
    null,
);
const userDistance = ref<number | null>(null);

const locationRestricted = computed(
    () => !!playerState.station?.requestLocationRestrictionEnabled,
);
const stationLat = computed(() =>
    playerState.station?.latitude !== undefined &&
    playerState.station?.latitude !== null
        ? Number(playerState.station.latitude)
        : null,
);
const stationLng = computed(() =>
    playerState.station?.longitude !== undefined &&
    playerState.station?.longitude !== null
        ? Number(playerState.station.longitude)
        : null,
);
const allowedRadius = computed(() =>
    playerState.station?.radiusMeters !== undefined &&
    playerState.station?.radiusMeters !== null
        ? Number(playerState.station.radiusMeters)
        : null,
);

const isOutsideRadius = computed(() => {
    if (!locationRestricted.value) {
        return false;
    }

    if (locationState.value !== 'ready') {
        return true;
    }

    if (userDistance.value === null || allowedRadius.value === null) {
        return true;
    }

    return userDistance.value > allowedRadius.value;
});

const GEOLOCATION_OPTIONS = { enableHighAccuracy: true, timeout: 10000 };

function calculateDistance(
    lat1: number,
    lng1: number,
    lat2: number,
    lng2: number,
): number {
    const earthRadius = 6371000; // in meters
    const lat1Rad = (lat1 * Math.PI) / 180;
    const lat2Rad = (lat2 * Math.PI) / 180;
    const deltaLat = ((lat2 - lat1) * Math.PI) / 180;
    const deltaLng = ((lng2 - lng1) * Math.PI) / 180;

    const a =
        Math.sin(deltaLat / 2) * Math.sin(deltaLat / 2) +
        Math.cos(lat1Rad) *
            Math.cos(lat2Rad) *
            Math.sin(deltaLng / 2) *
            Math.sin(deltaLng / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

    return earthRadius * c;
}

function handleShareLocation(): void {
    if (!navigator.geolocation) {
        locationState.value = 'failed';
        locationError.value = 'front.station.location_unsupported';

        return;
    }

    locationState.value = 'loading';
    locationError.value = null;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            const userLat = position.coords.latitude;
            const userLng = position.coords.longitude;
            userCoordinates.value = { latitude: userLat, longitude: userLng };

            if (stationLat.value !== null && stationLng.value !== null) {
                const dist = calculateDistance(
                    userLat,
                    userLng,
                    stationLat.value,
                    stationLng.value,
                );
                userDistance.value = Math.round(dist);

                if (
                    allowedRadius.value !== null &&
                    dist > allowedRadius.value
                ) {
                    locationState.value = 'failed';
                    locationError.value = 'front.station.outside_radius';
                } else {
                    locationState.value = 'ready';
                }
            } else {
                locationState.value = 'ready';
            }
        },
        (error) => {
            locationState.value = 'failed';

            if (error.code === 1) {
                locationError.value = 'front.station.location_denied';
            } else if (error.code === 3) {
                locationError.value = 'front.station.location_timeout';
            } else {
                locationError.value = 'front.station.location_unavailable';
            }
        },
        GEOLOCATION_OPTIONS,
    );
}

function initLocation(): void {
    userCoordinates.value = null;
    userDistance.value = null;
    locationError.value = null;

    if (locationRestricted.value) {
        locationState.value = 'prompt';
        handleShareLocation();
    } else {
        locationState.value = 'idle';
    }
}

// Local active metadata and queue for estimates
const currentTrackPlayedAt = ref<number | null>(null);
const currentTrackDuration = ref<number | null>(null);
const currentTrackTitle = ref<string | null>(null);
const currentTrackArtist = ref<string | null>(null);

const queueItems = ref<any[]>([]);
const currentTime = ref(Math.floor(Date.now() / 1000));

const hasPending = computed(() => pendingRequest.value !== null);
const pendingIsForThisStation = computed(
    () =>
        pendingRequest.value !== null &&
        String(pendingRequest.value.stationId) === String(props.stationId),
);

const q = ref('');
const page = ref(1);
const limit = ref(10);
const orderId = ref<string | null>(null);

const isLoading = ref(false);
const isSubmitting = ref<string | null>(null);
const errorMessage = ref<string | null>(null);
const successMessage = ref<string | null>(null);

const items = ref<RequestableSong[]>([]);
const total = ref(0);
const hasMore = ref(false);
const hasLoaded = ref(false);

const panelContainer = ref<HTMLElement | null>(null);

function scrollToPanel(): void {
    setTimeout(() => {
        if (panelContainer.value) {
            panelContainer.value.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    }, 50);
}

const searchHttp = useHttp({
    q: '',
    page: 1,
    limit: 10,
    order_id: '',
});

const submitHttp = useHttp({
    request_id: '',
    latitude: null as number | null,
    longitude: null as number | null,
});

const totalPages = computed(() => Math.ceil(total.value / limit.value));

async function load(): Promise<void> {
    isLoading.value = true;
    errorMessage.value = null;
    successMessage.value = null;

    searchHttp.q = q.value.trim();
    searchHttp.page = page.value;
    searchHttp.limit = limit.value;
    searchHttp.order_id = q.value.trim() ? '' : orderId.value || '';

    try {
        const response = (await searchHttp.submit(
            requestableSongs(props.stationId),
        )) as any;

        if (response && response.success) {
            items.value = response.items ?? [];
            total.value = response.total ?? 0;
            hasMore.value = !!response.has_more;
            orderId.value = response.order_id || null;
            hasLoaded.value = true;
        } else {
            errorMessage.value =
                response?.message ?? 'Failed to load requestable tracks.';
        }
    } catch (err: any) {
        errorMessage.value =
            err?.message ?? 'An error occurred while loading tracks.';
    } finally {
        isLoading.value = false;
    }
}

async function handleRequest(song: RequestableSong): Promise<void> {
    if (hasPending.value || isOutsideRadius.value) {
        return;
    }

    // Ask for permission when requesting if not already granted
    await requestNotificationPermission();

    isSubmitting.value = song.request_id;
    errorMessage.value = null;
    successMessage.value = null;

    try {
        submitHttp.request_id = song.request_id;
        submitHttp.latitude = userCoordinates.value?.latitude ?? null;
        submitHttp.longitude = userCoordinates.value?.longitude ?? null;
        const response = (await submitHttp.submit(
            submitRequest(props.stationId),
        )) as any;

        if (response && response.success) {
            successMessage.value = 'front.station.requests_success';
            registerRequest(
                props.stationId,
                props.stationName,
                song.title,
                song.artist,
                song.art,
                props.stationSlug,
                props.stationLogoUrl,
            );
            scrollToPanel();
        } else {
            errorMessage.value = response?.error ?? 'Failed to submit request.';
            scrollToPanel();
        }
    } catch (err: any) {
        if (err?.status === 429) {
            errorMessage.value = 'front.station.requests_cooldown';
        } else {
            errorMessage.value =
                err?.message ?? 'An error occurred while submitting request.';
        }

        scrollToPanel();
    } finally {
        isSubmitting.value = null;
    }
}

function handleSearchEnter(): void {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    page.value = 1;
    load();
}

function handleClearSearch(): void {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    q.value = '';
    orderId.value = null;
    page.value = 1;
    load();
}

function handleRefresh(): void {
    orderId.value = null;
    load();
}

function onPageChange(newPage: number): void {
    page.value = newPage;
    load();
}

async function fetchCurrentTrackMetadata() {
    try {
        const res = await fetch(`/radio/${props.stationId}/metadata`);

        if (res.ok) {
            const data = await res.json();
            currentTrackPlayedAt.value = data.played_at ?? null;
            currentTrackDuration.value = data.duration ?? null;
            currentTrackTitle.value = data.song ?? null;
            currentTrackArtist.value = data.artist ?? null;
            queueItems.value = data.queue ?? [];
        }
    } catch {
        // fail-silent
    }
}

async function refreshEstimate() {
    if (!pendingRequest.value) {
        return;
    }

    await fetchCurrentTrackMetadata();
}

const estimateMessage = computed(() => {
    if (!pendingRequest.value) {
        return null;
    }

    const pending = pendingRequest.value;

    if (
        currentTrackTitle.value &&
        currentTrackArtist.value &&
        matchTrack(pending, currentTrackTitle.value, currentTrackArtist.value)
    ) {
        return 'Playing now!';
    }

    const queueIndex = queueItems.value.findIndex(
        (item) =>
            item.song && matchTrack(pending, item.song.title, item.song.artist),
    );

    if (queueIndex !== -1) {
        let currentRemaining = 0;

        if (currentTrackPlayedAt.value && currentTrackDuration.value) {
            currentRemaining = Math.max(
                0,
                currentTrackPlayedAt.value +
                    currentTrackDuration.value -
                    currentTime.value,
            );
        }

        const aheadTracks = queueItems.value.slice(0, queueIndex);
        const aheadDuration = aheadTracks.reduce(
            (sum, item) => sum + (item.duration ?? 0),
            0,
        );
        const totalWaitSeconds = currentRemaining + aheadDuration;

        if (totalWaitSeconds <= 0) {
            return 'Playing next (starting momentarily)...';
        }

        const minutes = Math.ceil(totalWaitSeconds / 60);

        if (queueIndex === 0) {
            return `Playing next (estimated in ~${minutes} min)`;
        } else {
            return `Queued at position #${queueIndex + 1} (estimated in ~${minutes} min)`;
        }
    }

    return 'Scheduled to play soon...';
});

let timeTimer: number | null = null;
let pollTimer: number | null = null;

onMounted(() => {
    initLocation();
    load();

    timeTimer = window.setInterval(() => {
        currentTime.value = Math.floor(Date.now() / 1000);
    }, 1000);
});

onScopeDispose(() => {
    if (timeTimer) {
        clearInterval(timeTimer);
    }

    if (pollTimer) {
        clearInterval(pollTimer);
    }

    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
});

watch(
    () => [pendingRequest.value, props.stationId] as const,
    ([newReq, stationId]) => {
        if (newReq && String(newReq.stationId) === String(stationId)) {
            refreshEstimate();

            if (!pollTimer) {
                pollTimer = window.setInterval(refreshEstimate, 15000);
            }
        } else {
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }

            queueItems.value = [];
        }
    },
    { immediate: true },
);

watch(
    () => playerState.metadata.title,
    () => {
        if (pendingRequest.value) {
            refreshEstimate();
        }
    },
);

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

watch(q, () => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        page.value = 1;
        load();
    }, 300);
});

watch(
    () => props.stationId,
    () => {
        q.value = '';
        page.value = 1;
        orderId.value = null;
        items.value = [];
        total.value = 0;
        hasLoaded.value = false;
        initLocation();
        load();
    },
);
</script>

<template>
    <div ref="panelContainer" class="space-y-4">
        <!-- Error Alerts -->
        <Alert v-if="errorMessage" variant="destructive" class="mb-2">
            <AlertCircle class="h-4 w-4" />
            <AlertTitle>{{ $t('front.station.requests_error') }}</AlertTitle>
            <AlertDescription>{{ $t(errorMessage) }}</AlertDescription>
        </Alert>

        <!-- Success Alert -->
        <Alert
            v-if="successMessage"
            class="mb-2 border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
        >
            <CheckCircle2 class="h-4 w-4 text-green-500" />
            <AlertTitle>{{ $t('front.station.requests_success') }}</AlertTitle>
            <AlertDescription>{{ $t(successMessage) }}</AlertDescription>
        </Alert>

        <!-- Location Geofence Alerts -->
        <div v-if="locationRestricted" class="mb-4">
            <!-- Prompt State -->
            <Alert
                v-if="locationState === 'prompt'"
                class="border-blue-500/20 bg-blue-500/10 text-blue-600 dark:text-blue-400"
            >
                <AlertCircle class="h-4 w-4 text-blue-500" />
                <AlertTitle>{{
                    $t('front.station.location_required_title')
                }}</AlertTitle>
                <AlertDescription class="space-y-2 text-xs">
                    <p>{{ $t('front.station.location_required_desc') }}</p>
                    <Button
                        size="sm"
                        class="mt-2 text-xs"
                        @click="handleShareLocation"
                    >
                        {{ $t('front.station.share_location') }}
                    </Button>
                </AlertDescription>
            </Alert>

            <!-- Loading State -->
            <Alert
                v-else-if="locationState === 'loading'"
                class="border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-400"
            >
                <RefreshCw class="h-4 w-4 animate-spin text-amber-500" />
                <AlertTitle>{{
                    $t('front.station.location_loading_title')
                }}</AlertTitle>
                <AlertDescription class="text-xs">
                    {{ $t('front.station.location_loading_desc') }}
                </AlertDescription>
            </Alert>

            <!-- Ready State (Optional verification / distance display) -->
            <Alert
                v-else-if="locationState === 'ready'"
                class="border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
            >
                <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                <AlertTitle>{{
                    $t('front.station.location_verified_title')
                }}</AlertTitle>
                <AlertDescription class="text-xs">
                    {{ $t('front.station.location_verified_desc') }}
                </AlertDescription>
            </Alert>

            <!-- Failed / Outside Radius State -->
            <Alert
                v-else-if="locationState === 'failed'"
                class="border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-400"
            >
                <AlertCircle class="h-4 w-4 text-amber-500" />
                <AlertTitle>{{
                    $t('front.station.location_restriction_title')
                }}</AlertTitle>
                <AlertDescription class="space-y-2 text-xs">
                    <p>
                        {{
                            $t(locationError || 'front.station.outside_radius')
                        }}
                    </p>
                    <Button
                        size="sm"
                        variant="outline"
                        class="mt-2 border-amber-500/20 text-xs text-amber-600 hover:bg-amber-500/10 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-300"
                        @click="handleShareLocation"
                    >
                        {{ $t('front.station.try_again') }}
                    </Button>
                </AlertDescription>
            </Alert>
        </div>

        <!-- Pending Request Banner -->
        <Alert
            v-if="pendingRequest && pendingIsForThisStation"
            class="mb-2 border-blue-500/20 bg-blue-500/10 text-blue-600 dark:text-blue-400"
        >
            <Music class="h-4 w-4 text-blue-500" />
            <AlertTitle>{{ $t('front.station.now_playing') }}</AlertTitle>
            <AlertDescription class="text-xs">
                <div class="mb-1 text-xs font-semibold opacity-90">
                    {{ $t('front.station.requested_track', { artist: pendingRequest.artist, title: pendingRequest.title }) }}
                </div>
                {{ $t('front.station.requests_limit') }}
                <div
                    v-if="estimateMessage"
                    class="mt-2 flex items-center gap-1.5 border-t border-blue-500/20 pt-1.5 text-xs font-medium opacity-95"
                >
                    <span
                        class="inline-block h-1.5 w-1.5 animate-pulse rounded-full bg-blue-500"
                        aria-hidden="true"
                    ></span>
                    {{ $t('front.station.request_status') }}
                    <span class="font-bold">{{ estimateMessage }}</span>
                </div>
            </AlertDescription>
        </Alert>
        <Alert
            v-else-if="pendingRequest"
            class="mb-2 border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-400"
        >
            <AlertCircle class="h-4 w-4 text-amber-500" />
            <AlertTitle>{{ $t('front.station.pending_request_title') }}</AlertTitle>
            <AlertDescription class="text-xs">
                {{ $t('front.station.pending_request_on') }}
                <span
                    class="mx-1 inline-flex items-center rounded-full bg-amber-500/15 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-500/30 dark:bg-amber-500/20 dark:text-amber-300 dark:ring-amber-500/40"
                    :aria-label="$t('front.station.pending_request_station_aria', { station: pendingRequest.stationName })"
                >{{ pendingRequest.stationName }}</span>.
                {{ $t('front.station.pending_request_desc') }}
            </AlertDescription>
        </Alert>

        <!-- Search Toolbar -->
        <div
            class="sticky top-0 z-10 flex items-center gap-2 border-b bg-background/95 py-2.5 backdrop-blur-md"
        >
            <div class="relative flex-1">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="q"
                    :placeholder="
                        $t('front.station.requests_search_placeholder')
                    "
                    class="h-9 pr-9 pl-9 text-sm"
                    @keyup.enter="handleSearchEnter"
                />
                <Button
                    v-if="q"
                    variant="ghost"
                    size="icon"
                    class="absolute top-1/2 right-1 h-7 w-7 -translate-y-1/2 rounded-md text-muted-foreground hover:text-foreground"
                    @click="handleClearSearch"
                >
                    <X class="h-3.5 w-3.5" />
                </Button>
            </div>
            <Button
                variant="outline"
                size="icon"
                class="h-9 w-9 shrink-0"
                :disabled="isLoading"
                @click="handleRefresh"
            >
                <RefreshCw
                    class="h-4 w-4"
                    :class="{ 'animate-spin': isLoading }"
                />
            </Button>
        </div>

        <!-- Track List -->
        <div
            v-if="isLoading && items.length === 0"
            class="flex flex-col items-center justify-center py-12 text-muted-foreground"
        >
            <Spinner class="h-6 w-6 text-primary" />
            <p class="mt-2 text-xs">{{ $t('front.station.requests_loading') }}</p>
        </div>

        <div
            v-else-if="hasLoaded && items.length === 0"
            class="py-12 text-center text-xs text-muted-foreground"
        >
            {{ $t('front.station.requests_no_results') }}
        </div>

        <div
            v-else
            class="overflow-hidden rounded-lg border bg-card text-card-foreground shadow-xs"
        >
            <div class="divide-y divide-border">
                <div
                    v-for="item in items"
                    :key="item.request_id"
                    class="flex items-center justify-between gap-4 p-3 transition-colors hover:bg-muted/40"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <!-- Album Art -->
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border/40 bg-muted"
                        >
                            <img
                                v-if="item.art"
                                :src="item.art"
                                :alt="item.title"
                                class="size-full object-cover"
                            />
                            <Music
                                v-else
                                class="h-5 w-5 text-muted-foreground/30"
                            />
                        </div>

                        <!-- Track Meta -->
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-sm leading-none font-medium text-foreground"
                            >
                                {{ item.title }}
                            </p>
                            <p
                                class="mt-1.5 truncate text-xs text-muted-foreground"
                            >
                                {{ item.artist }}
                            </p>
                        </div>
                    </div>

                    <!-- Request Action Button -->
                    <Button
                        size="sm"
                        variant="outline"
                        class="h-8 shrink-0 gap-1.5"
                        :loading="isSubmitting === item.request_id"
                        :disabled="
                            hasPending ||
                            isSubmitting !== null ||
                            isOutsideRadius
                        "
                        @click="handleRequest(item)"
                    >
                        <Send class="h-3.5 w-3.5" />
                        <span>{{ $t('front.station.request_button') }}</span>
                    </Button>
                </div>
            </div>
        </div>

        <!-- Pagination Controls -->
        <div
            v-if="totalPages > 1"
            class="flex items-center justify-between border-t pt-4"
        >
            <p class="text-xs text-muted-foreground">
                {{ $t('front.station.requests_total', { count: total }) }}
            </p>
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="page === 1 || isLoading"
                    @click="onPageChange(page - 1)"
                >
                    {{ $t('front.station.previous') }}
                </Button>
                <span class="px-2 text-xs text-muted-foreground">
                    {{ $t('front.station.page_x_of_y', { page, totalPages }) }}
                </span>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="page === totalPages || isLoading || !hasMore"
                    @click="onPageChange(page + 1)"
                >
                    {{ $t('front.station.next') }}
                </Button>
            </div>
        </div>
    </div>
</template>
