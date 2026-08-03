<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2 } from '@lucide/vue';
import { computed, onMounted, onScopeDispose, ref, watch } from 'vue';
import {
    requestableSongs,
    submitRequest,
} from '@/actions/Modules/Radio/Http/Controllers/Front/SongRequestController';
import SongRequestLocationBanner from '@/components/song-request/SongRequestLocationBanner.vue';
import SongRequestSearch from '@/components/song-request/SongRequestSearch.vue';
import SongRequestTrackList from '@/components/song-request/SongRequestTrackList.vue';
import type { RequestableSong } from '@/components/song-request/SongRequestTrackList.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useRequestPlayedNotification } from '@/composables/useRequestPlayedNotification';
import { useXlocalPlayer } from '@/composables/useXlocalPlayer';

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
    const earthRadius = 6371000;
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
        // Show the prompt and let the user trigger the browser permission
        // dialog via the "Share location" button, rather than auto-firing it.
        locationState.value = 'prompt';
    } else {
        locationState.value = 'idle';
    }
}

const hasPending = computed(() => pendingRequest.value !== null);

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

let loadToken = 0;

async function load(): Promise<void> {
    const token = ++loadToken;
    isLoading.value = true;
    errorMessage.value = null;
    successMessage.value = null;

    searchHttp.q = q.value.trim();
    searchHttp.page = page.value;
    searchHttp.limit = limit.value;
    searchHttp.order_id = q.value.trim() ? '' : orderId.value || '';

    try {
        const response = (await searchHttp.submit(
            requestableSongs['/api/radio/stations/{id}/requestable-songs'](
                props.stationId,
            ),
        )) as any;

        // Ignore stale responses that resolved after a newer request started.
        if (token !== loadToken) {
            return;
        }

        if (response && response.success) {
            items.value = response.items ?? [];
            total.value = response.total ?? 0;
            orderId.value = response.order_id || null;
            hasLoaded.value = true;
        } else {
            errorMessage.value =
                response?.message ?? 'front.station.requests_load_failed';
        }
    } catch (err: any) {
        if (token !== loadToken) {
            return;
        }

        errorMessage.value =
            err?.message ?? 'front.station.requests_load_error';
    } finally {
        if (token === loadToken) {
            isLoading.value = false;
        }
    }
}

async function handleRequest(song: RequestableSong): Promise<void> {
    if (hasPending.value || isOutsideRadius.value) {
        return;
    }

    await requestNotificationPermission();
    isSubmitting.value = song.request_id;
    errorMessage.value = null;
    successMessage.value = null;

    try {
        submitHttp.request_id = song.request_id;
        submitHttp.latitude = userCoordinates.value?.latitude ?? null;
        submitHttp.longitude = userCoordinates.value?.longitude ?? null;
        const response = (await submitHttp.submit(
            submitRequest['/api/radio/stations/{id}/request'](props.stationId),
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
            errorMessage.value =
                response?.error ?? 'front.station.requests_error';
            scrollToPanel();
        }
    } catch (err: any) {
        if (err?.status === 429) {
            errorMessage.value = 'front.station.requests_cooldown';
        } else {
            errorMessage.value =
                err?.message ?? 'front.station.requests_submit_error';
        }

        scrollToPanel();
    } finally {
        isSubmitting.value = null;
    }
}

function handleRefresh(): void {
    orderId.value = null;
    load();
}

function onPageChange(newPage: number): void {
    page.value = newPage;
    load();
}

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

onMounted(() => {
    initLocation();
    load();
});

onScopeDispose(() => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
});
</script>

<template>
    <div ref="panelContainer" class="space-y-4">
        <!-- Location Geofencing Banner -->
        <SongRequestLocationBanner
            :location-state="locationState"
            :location-error="locationError"
            :user-distance="userDistance"
            :allowed-radius="allowedRadius"
            :is-outside-radius="isOutsideRadius"
            @share-location="handleShareLocation"
        />

        <!-- Success alert -->
        <Alert
            v-if="successMessage"
            class="border-emerald-500/30 bg-emerald-500/10 text-emerald-900 dark:text-emerald-200"
        >
            <CheckCircle2 class="size-4 text-emerald-500" />
            <AlertTitle>{{ $t('common.success') }}</AlertTitle>
            <AlertDescription>{{ $t(successMessage) }}</AlertDescription>
        </Alert>

        <!-- Error alert -->
        <Alert v-if="errorMessage" variant="destructive">
            <AlertCircle class="size-4" />
            <AlertTitle>{{ $t('common.error') }}</AlertTitle>
            <AlertDescription>{{ $t(errorMessage) }}</AlertDescription>
        </Alert>

        <!-- Search Bar -->
        <SongRequestSearch
            v-model:search-query="q"
            :loading="isLoading"
            @refresh="handleRefresh"
        />

        <!-- Track List -->
        <SongRequestTrackList
            :items="items"
            :is-loading="isLoading"
            :has-loaded="hasLoaded"
            :is-submitting="isSubmitting"
            :has-pending="hasPending"
            :is-outside-radius="isOutsideRadius"
            :page="page"
            :total-pages="totalPages"
            @request="handleRequest"
            @page-change="onPageChange"
        />
    </div>
</template>
