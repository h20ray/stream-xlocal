<script setup lang="ts">
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ExternalLink,
    Image as ImageIcon,
    Info,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, ref, onMounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import ImageCropper from '@/components/ImageCropper.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useDateFormatter } from '@/composables/useDateFormatter';
import { getPublicStationUrl } from '@/lib/stationUrl';
import {
    health as radioHealth,
    refresh as radioRefresh,
} from '@/routes/admin/radio';
import TabAdvanced from './edit/tabs/TabAdvanced.vue';
import TabAutomation from './edit/tabs/TabAutomation.vue';
import TabGeneral from './edit/tabs/TabGeneral.vue';
import TabLyrics from './edit/tabs/TabLyrics.vue';
import TabMetadata from './edit/tabs/TabMetadata.vue';
import TabMonitoring from './edit/tabs/TabMonitoring.vue';
import TabPremium from './edit/tabs/TabPremium.vue';
import TabSeo from './edit/tabs/TabSeo.vue';
import TabStreaming from './edit/tabs/TabStreaming.vue';

interface Category {
    id: number;
    name: string;
}

interface Collection {
    id: number;
    name: string;
    description?: string;
}

interface Station {
    data: {
        id: number;
        provider: string;
        name: string;
        slug: string;
        description?: string;
        website?: string;
        country?: string;
        city?: string;
        language?: string;
        genre?: string;
        status: string;
        visibility: string;
        stream_url: string;
        api_base_url?: string;
        station_identifier?: string;
        mount_name?: string;
        codec?: string;
        bitrate?: number;
        supports_metadata: boolean;
        supports_history: boolean;
        supports_listeners: boolean;
        supports_artwork: boolean;
        supports_requests: boolean;
        is_premium?: boolean;
        is_verified?: boolean;
        premium_starts_at?: string | null;
        premium_ends_at?: string | null;
        verified_starts_at?: string | null;
        verified_ends_at?: string | null;
        social_links?: Record<string, string> | null;
        custom_slug?: string | null;
        route_alias?: string | null;
        logo_url?: string;
        banner_url?: string;
        cover_url?: string;
        category_id?: number;
        tags: string[];
        collection_ids?: number[];
        metadata?: {
            title?: string;
            artist?: string;
        };
        settings_json?: Record<string, any>;
        last_health_check?: string;
        last_metadata_sync?: string;
        health_status?: string;
    };
}

const props = defineProps<{
    station: Station;
    categories: { data: Category[] };
    genres: string[];
    collections: { data: Collection[] };
}>();

const { t } = useI18n();
const isMounted = ref(false);

onMounted(() => {
    isMounted.value = true;
});

const page = usePage();
const siteSettings = computed(
    () => (page.props as any).siteSettings || {},
);

const tabs = [
    { id: 'general', name: t('radio.stations.tab_general') },
    { id: 'streaming', name: t('radio.stations.tab_streaming') },
    { id: 'metadata', name: t('radio.stations.tab_metadata') },
    { id: 'lyrics', name: t('radio.stations.tab_lyrics') },
    { id: 'seo', name: t('radio.stations.tab_seo') },
    { id: 'automation', name: t('radio.stations.automation_settings') },
    { id: 'monitoring', name: t('radio.stations.monitoring_panel') },
    { id: 'advanced', name: t('radio.stations.tab_advanced') },
    { id: 'premium', name: t('radio.stations.tab_premium') },
];

const activeTab = ref('general');

function selectTab(id: string, event?: Event) {
    activeTab.value = id;

    if (event?.currentTarget) {
        (event.currentTarget as HTMLElement).scrollIntoView({
            behavior: 'smooth',
            block: 'nearest',
            inline: 'center',
        });
    }
}

const rawTagsString = ref(props.station.data.tags.join(', '));

function formatIsoToLocalDate(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }

    try {
        const d = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');

        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    } catch {
        return '';
    }
}

interface EditFormState {
    _method: string;
    provider: string;
    name: string;
    slug: string;
    description: string;
    website: string;
    country: string;
    city: string;
    language: string;
    genre: string;
    tags: string[];
    category_id: string;
    custom_slug: string;
    collections: number[];
    status: string;
    visibility: string;
    stream_url: string;
    api_base_url: string;
    station_identifier: string;
    mount_name: string;
    codec: string;
    bitrate: number;
    supports_metadata: boolean;
    supports_history: boolean;
    supports_listeners: boolean;
    supports_artwork: boolean;
    supports_requests: boolean;
    is_premium: boolean;
    is_verified: boolean;
    premium_starts_at: string;
    premium_ends_at: string;
    verified_starts_at: string;
    verified_ends_at: string;
    social_links: Record<string, string>;
    seo_title: string;
    seo_description: string;
    logo: File | null;
    banner: File | null;
    cover: File | null;
    pwa_icon: File | null;
    settings_json: Record<string, any>;
}

const formattedProvider = computed(() => {
    const raw = props.station.data.provider;

    if (!raw) {
return '';
}

    const map: Record<string, string> = {
        azuracast: 'AzuraCast',
        icecast: 'Icecast',
        shoutcast: 'Shoutcast',
        revma: 'Revma',
        manual: 'Manual',
    };

    return map[raw.toLowerCase()] || raw.charAt(0).toUpperCase() + raw.slice(1);
});

// Form
const form = useForm<EditFormState>({
    _method: 'PUT',
    provider: props.station.data.provider,
    name: props.station.data.name,
    slug: props.station.data.slug,
    description: props.station.data.description || '',
    website: props.station.data.website || '',
    country: props.station.data.country || '',
    city: props.station.data.city || '',
    language: props.station.data.language || '',
    genre: props.station.data.genre || '',
    tags: props.station.data.tags,
    category_id: props.station.data.category_id
        ? String(props.station.data.category_id)
        : '',
    custom_slug:
        props.station.data.route_alias || props.station.data.custom_slug || '',
    collections: props.station.data.collection_ids || [],
    status: props.station.data.status,
    visibility: props.station.data.visibility,

    stream_url: props.station.data.stream_url,
    api_base_url: props.station.data.api_base_url || '',
    station_identifier: props.station.data.station_identifier || '',
    mount_name: props.station.data.mount_name || '',
    codec: props.station.data.codec || '',
    bitrate: props.station.data.bitrate || 128,

    supports_metadata: props.station.data.supports_metadata ?? true,
    supports_history: props.station.data.supports_history ?? true,
    supports_listeners: props.station.data.supports_listeners ?? true,
    supports_artwork: props.station.data.supports_artwork ?? true,
    supports_requests: props.station.data.supports_requests ?? false,
    is_premium: props.station.data.is_premium ?? false,
    is_verified: props.station.data.is_verified ?? false,
    premium_starts_at: formatIsoToLocalDate(props.station.data.premium_starts_at),
    premium_ends_at: formatIsoToLocalDate(props.station.data.premium_ends_at),
    verified_starts_at: formatIsoToLocalDate(props.station.data.verified_starts_at),
    verified_ends_at: formatIsoToLocalDate(props.station.data.verified_ends_at),
    social_links: props.station.data.social_links || {},

    seo_title: (props.station.data as any).seo_title || '',
    seo_description: (props.station.data as any).seo_description || '',

    logo: null as File | null,
    banner: null as File | null,
    cover: null as File | null,
    pwa_icon: null as File | null,

    settings_json: {
        artwork_source:
            props.station.data.settings_json?.artwork_source || 'auto',
        default_artwork_url:
            props.station.data.settings_json?.default_artwork_url || '',
        lyrics_enabled:
            props.station.data.settings_json?.lyrics_enabled ?? false,
        lyrics_provider:
            props.station.data.settings_json?.lyrics_provider || 'auto',
        lyrics_api_key:
            props.station.data.settings_json?.lyrics_api_key || '',
        lyrics_sync_offset:
            props.station.data.settings_json?.lyrics_sync_offset || 0,
        health_check_enabled:
            props.station.data.settings_json?.health_check_enabled ?? true,
        health_check_interval:
            props.station.data.settings_json?.health_check_interval || 15,
        metadata_sync_enabled:
            props.station.data.settings_json?.metadata_sync_enabled ?? true,
        metadata_sync_interval:
            props.station.data.settings_json?.metadata_sync_interval || 5,
        metadata_method:
            props.station.data.settings_json?.metadata_method || 'auto',
        request_location_restriction_enabled:
            props.station.data.settings_json?.request_location_restriction_enabled ?? false,
        stream_proxy_enabled:
            props.station.data.settings_json?.stream_proxy_enabled ?? true,
        latitude: props.station.data.settings_json?.latitude ?? null,
        longitude: props.station.data.settings_json?.longitude ?? null,
        radius_meters: props.station.data.settings_json?.radius_meters ?? 10000,
        pwa_name: props.station.data.settings_json?.pwa_name || '',
        pwa_short_name: props.station.data.settings_json?.pwa_short_name || '',
        pwa_description: props.station.data.settings_json?.pwa_description || '',
        pwa_icon_url: props.station.data.settings_json?.pwa_icon_url || '',
        pwa_theme_color: props.station.data.settings_json?.pwa_theme_color || '#4f46e5',
        pwa_background_color: props.station.data.settings_json?.pwa_background_color || '#0f172a',
    },
});

const logoPreview = ref<string | null>(props.station.data.logo_url || null);
const bannerPreview = ref<string | null>(props.station.data.banner_url || null);
const coverPreview = ref<string | null>(props.station.data.cover_url || null);
const pwaIconPreview = ref<string | null>(props.station.data.settings_json?.pwa_icon || null);

// Cropper modal state
const cropperOpen = ref(false);
const cropperImageSrc = ref<string>('');
const cropperTargetField = ref<'logo' | 'banner' | 'cover' | 'pwa_icon'>('logo');
const cropperAspectRatio = computed(() => {
    if (cropperTargetField.value === 'banner' || cropperTargetField.value === 'cover') {
        return 16 / 9;
    }

    return 1 / 1;
});

const cropperOutputWidth = computed(() => {
    if (cropperTargetField.value === 'banner' || cropperTargetField.value === 'cover') {
        return 2660; // Spotify Studio high-res banner standard width
    }

    return 1200; // Spotify Studio high-res square standard
});

const cropperOutputHeight = computed(() => {
    if (cropperTargetField.value === 'banner' || cropperTargetField.value === 'cover') {
        return 1496; // 16:9 high-res height for 2660 width
    }

    return 1200;
});
const cropperTitle = computed(() => {
    switch (cropperTargetField.value) {
        case 'logo':
            return t('radio.stations.crop_logo');
        case 'banner':
            return t('radio.stations.crop_banner');
        case 'cover':
            return t('radio.stations.crop_cover');
        case 'pwa_icon':
            return t('radio.stations.crop_pwa_icon');
    }

    return '';
});

function handleFileSelect(
    event: Event,
    field: string,
) {
    const targetField = field as 'logo' | 'banner' | 'cover' | 'pwa_icon';
    const input = event.target as HTMLInputElement;

    if (!input.files || !input.files[0]) {
        return;
    }

    const file = input.files[0];
    const reader = new FileReader();
    reader.onload = (e) => {
        if (e.target?.result) {
            cropperImageSrc.value = e.target.result as string;
            cropperTargetField.value = targetField;
            cropperOpen.value = true;
        }
    };
    reader.readAsDataURL(file);
    input.value = '';
}

function handleCroppedImage(data: { file: File; dataUrl: string }) {
    if (cropperTargetField.value === 'logo') {
        form.logo = data.file;
        logoPreview.value = data.dataUrl;
    } else if (cropperTargetField.value === 'banner') {
        form.banner = data.file;
        bannerPreview.value = data.dataUrl;
    } else if (cropperTargetField.value === 'cover') {
        form.cover = data.file;
        coverPreview.value = data.dataUrl;
    } else if (cropperTargetField.value === 'pwa_icon') {
        form.pwa_icon = data.file;
        pwaIconPreview.value = data.dataUrl;
    }
}

function removeImage(field: string) {
    if (field === 'logo') {
        form.logo = null;
        logoPreview.value = null;
    } else if (field === 'banner') {
        form.banner = null;
        bannerPreview.value = null;
    } else if (field === 'cover') {
        form.cover = null;
        coverPreview.value = null;
    } else if (field === 'pwa_icon') {
        form.pwa_icon = null;
        pwaIconPreview.value = null;
    }
}

// Auto Discover Stream
const isDiscoveringStream = ref(false);
async function autoDiscoverStreamDetails() {
    if (!form.stream_url || form.stream_url.length < 10) {
        return;
    }

    isDiscoveringStream.value = true;

    try {
        const res = await fetch(
            `/admin/radio/discover?url=${encodeURIComponent(form.stream_url)}`,
        );

        if (res.ok) {
            const data = await res.json();

            if (data.codec && !form.codec) {
                form.codec = data.codec;
            }

            if (data.bitrate && (!form.bitrate || form.bitrate === 128)) {
                form.bitrate = data.bitrate;
            }
        }
    } catch {
        // silent fallback
    } finally {
        isDiscoveringStream.value = false;
    }
}

// Probing & Syncing
const isProbing = ref(false);
const isSyncing = ref(false);

function triggerHealthProbe() {
    isProbing.value = true;
    router.post(
        radioHealth({ id: props.station.data.id }).url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                fetchLogs();
            },
            onFinish: () => {
                isProbing.value = false;
            },
        },
    );
}

function triggerMetadataSync() {
    isSyncing.value = true;
    router.post(
        radioRefresh({ id: props.station.data.id }).url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                fetchLogs();
            },
            onFinish: () => {
                isSyncing.value = false;
            },
        },
    );
}

// Monitoring Logs
const logs = ref<any[]>([]);
const isLoadingLogs = ref(false);

async function fetchLogs() {
    isLoadingLogs.value = true;

    try {
        const res = await fetch(
            `/admin/radio/stations/${props.station.data.id}/health-logs`,
        );

        if (res.ok) {
            logs.value = await res.json();
        }
    } catch {
        // fail silently
    } finally {
        isLoadingLogs.value = false;
    }
}

watch(
    activeTab,
    (newTab) => {
        if (newTab === 'monitoring') {
            fetchLogs();
        }
    },
    { immediate: true },
);

const { formatDateTime: formatFormattedDateTime } = useDateFormatter();

function formatDateTime(isoStr: string | null | undefined): string {
    if (!isoStr) {
        return t('radio.stations.never');
    }

    return formatFormattedDateTime(isoStr) || String(isoStr);
}

// Requestable Songs
const songsSearch = ref('');
const allSongs = ref<any[]>([]);
const filteredSongs = ref<any[]>([]);
const isLoadingSongs = ref(false);
const requestingSongId = ref<string | null>(null);
const currentPage = ref(1);
const perPage = 10;
const requestError = ref<string | null>(null);
const requestSuccess = ref<string | null>(null);

const totalPages = computed(() =>
    Math.ceil(filteredSongs.value.length / perPage),
);
const paginatedSongs = computed(() => {
    const start = (currentPage.value - 1) * perPage;

    return filteredSongs.value.slice(start, start + perPage);
});

async function loadRequestableSongs() {
    requestError.value = null;
    requestSuccess.value = null;
    isLoadingSongs.value = true;

    try {
        const res = await fetch(
            `/admin/radio/stations/${props.station.data.id}/requests`,
        );

        if (res.ok) {
            allSongs.value = await res.json();
            filterSongs();
        } else {
            requestError.value = t('radio.stations.requests.load_failed');
        }
    } catch {
        requestError.value = t('radio.stations.requests.load_failed');
    } finally {
        isLoadingSongs.value = false;
    }
}

function filterSongs() {
    currentPage.value = 1;

    if (!songsSearch.value.trim()) {
        filteredSongs.value = [...allSongs.value];

        return;
    }

    const q = songsSearch.value.toLowerCase();
    filteredSongs.value = allSongs.value.filter(
        (s) =>
            s.title?.toLowerCase().includes(q) ||
            s.artist?.toLowerCase().includes(q),
    );
}

async function submitSongRequest(requestId: string) {
    requestingSongId.value = requestId;
    requestError.value = null;
    requestSuccess.value = null;

    try {
        const res = await fetch(
            `/admin/radio/stations/${props.station.data.id}/requests`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN':
                        (
                            document.querySelector(
                                'meta[name="csrf-token"]',
                            ) as HTMLMetaElement
                        )?.content || '',
                },
                body: JSON.stringify({ request_id: requestId }),
            },
        );
        const data = await res.json();

        if (res.ok && data.success) {
            requestSuccess.value = t('radio.stations.requests.submit_success');
        } else {
            requestError.value =
                data.error || t('radio.stations.requests.submit_failed');
        }
    } catch {
        requestError.value = t('radio.stations.requests.submit_failed');
    } finally {
        requestingSongId.value = null;
    }
}

function submit() {
    const rawArray = rawTagsString.value
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
    form.tags = rawArray;

    form.post(
        `/admin/radio/stations/${props.station.data.id}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(t('radio.stations.update_success'));
            },
            onError: () => {
                toast.error(t('radio.stations.update_error'));
            },
        },
    );
}
</script>

<template>
    <Head :title="`Edit ${station.data.name}`" />

    <div class="space-y-6 p-6">
        <!-- Top Action Bar -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <Link
                    href="/admin/radio/stations"
                    class="flex size-9 items-center justify-center rounded-lg border border-border bg-card transition-colors hover:bg-accent"
                >
                    <ArrowLeft class="size-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight">
                            Edit Station: {{ station.data.name }}
                        </h1>
                        <Badge
                            v-if="station.data.provider"
                            variant="secondary"
                            class="font-medium"
                        >
                            {{ formattedProvider }}
                        </Badge>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Manage configuration, stream metadata, lyrics, and
                        settings.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a
                    :href="getPublicStationUrl(station.data)"
                    target="_blank"
                    class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ExternalLink class="size-4" />
                    <span>{{ $t('radio.stations.view_radio') }}</span>
                </a>
                <Button :disabled="form.processing" @click="submit">
                    {{ $t('radio.stations.save_changes') }}
                </Button>
            </div>
        </div>

        <!-- Sticky Horizontal Tab Bar -->
        <div class="sticky top-0 z-10 bg-background/95 pb-2 backdrop-blur">
            <div class="no-scrollbar flex overflow-x-auto border-b border-border">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    class="shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors"
                    :class="[
                        activeTab === tab.id
                            ? 'border-primary text-primary font-semibold'
                            : 'border-transparent text-muted-foreground hover:text-foreground',
                    ]"
                    @click="selectTab(tab.id, $event)"
                >
                    {{ tab.name }}
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left Column: Tab Panels -->
            <div class="space-y-6 lg:col-span-2">
                <TabGeneral
                    v-show="activeTab === 'general'"
                    :form="form"
                    :categories="categories"
                    :genres="genres"
                    :raw-tags-string="rawTagsString"
                    @update:raw-tags-string="rawTagsString = $event"
                />

                <TabStreaming
                    v-show="activeTab === 'streaming'"
                    :form="form"
                    :is-discovering-stream="isDiscoveringStream"
                    @auto-discover="autoDiscoverStreamDetails"
                />

                <TabMetadata
                    v-show="activeTab === 'metadata'"
                    :form="form"
                    :station="station"
                    :cover-preview="coverPreview"
                    :songs-search="songsSearch"
                    :request-error="requestError"
                    :request-success="requestSuccess"
                    :is-loading-songs="isLoadingSongs"
                    :filtered-songs="filteredSongs"
                    :paginated-songs="paginatedSongs"
                    :requesting-song-id="requestingSongId"
                    :current-page="currentPage"
                    :total-pages="totalPages"
                    :per-page="perPage"
                    @file-select="handleFileSelect"
                    @remove-image="removeImage"
                    @update:songs-search="songsSearch = $event"
                    @filter-songs="filterSongs"
                    @load-requestable-songs="loadRequestableSongs"
                    @submit-song-request="submitSongRequest"
                    @update:current-page="currentPage = $event"
                />

                <TabLyrics
                    v-show="activeTab === 'lyrics'"
                    :form="form"
                    :site-settings="siteSettings"
                />

                <TabSeo v-show="activeTab === 'seo'" :form="form" />

                <TabAutomation
                    v-show="activeTab === 'automation'"
                    :form="form"
                />

                <TabMonitoring
                    v-show="activeTab === 'monitoring'"
                    :station="station"
                    :is-probing="isProbing"
                    :is-syncing="isSyncing"
                    :is-loading-logs="isLoadingLogs"
                    :logs="logs"
                    :is-mounted="isMounted"
                    :format-date-time="formatDateTime"
                    @trigger-health-probe="triggerHealthProbe"
                    @trigger-metadata-sync="triggerMetadataSync"
                />

                <TabAdvanced
                    v-show="activeTab === 'advanced'"
                    :form="form"
                    :collections="collections"
                />

                <TabPremium
                    v-show="activeTab === 'premium'"
                    :form="form"
                    :pwa-icon-preview="pwaIconPreview"
                    @file-select="handleFileSelect"
                    @remove-image="removeImage"
                />
            </div>

            <!-- Right Column -->
            <div class="space-y-6">
                <!-- Branding Card -->
                <Card class="border-border bg-card">
                    <CardHeader class="border-b border-border">
                        <CardTitle>{{
                            $t('radio.stations.branding_media')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <!-- Logo Upload -->
                        <div class="space-y-2">
                            <div class="flex items-center gap-1.5">
                                <Label>{{ $t('radio.stations.logo') }}</Label>
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <Info
                                            class="size-3.5 cursor-help text-muted-foreground"
                                        />
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        {{ $t('radio.stations.logo_hint') }}
                                    </TooltipContent>
                                </Tooltip>
                            </div>
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-border bg-muted shadow-inner"
                                >
                                    <img
                                        v-if="logoPreview"
                                        :src="logoPreview"
                                        class="size-full object-cover"
                                        alt="Logo preview"
                                    />
                                    <ImageIcon
                                        v-else
                                        class="size-6 text-muted-foreground"
                                    />
                                </div>
                                <div class="flex-1 space-y-1.5">
                                    <div class="flex gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="relative cursor-pointer overflow-hidden"
                                        >
                                            <Upload class="mr-1 size-3" />
                                            <span>{{
                                                $t('radio.stations.upload_logo')
                                            }}</span>
                                            <input
                                                type="file"
                                                accept="image/*"
                                                class="absolute inset-0 cursor-pointer opacity-0"
                                                @change="
                                                    handleFileSelect(
                                                        $event,
                                                        'logo',
                                                    )
                                                "
                                            />
                                        </Button>
                                        <Button
                                            v-if="logoPreview"
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            class="text-red-500 hover:text-red-600"
                                            @click="removeImage('logo')"
                                        >
                                            <Trash2 class="size-3" />
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Banner Upload -->
                        <div class="space-y-2">
                            <div class="flex items-center gap-1.5">
                                <Label>{{ $t('radio.stations.banner') }}</Label>
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <Info
                                            class="size-3.5 cursor-help text-muted-foreground"
                                        />
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        {{ $t('radio.stations.banner_hint') }}
                                    </TooltipContent>
                                </Tooltip>
                            </div>
                            <div class="space-y-3">
                                <div
                                    class="flex aspect-video w-full items-center justify-center overflow-hidden rounded-lg border border-border bg-muted shadow-inner"
                                >
                                    <img
                                        v-if="bannerPreview"
                                        :src="bannerPreview"
                                        class="size-full object-cover"
                                        alt="Banner preview"
                                    />
                                    <ImageIcon
                                        v-else
                                        class="size-8 text-muted-foreground"
                                    />
                                </div>
                                <div class="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="relative cursor-pointer overflow-hidden"
                                    >
                                        <Upload class="mr-1 size-3" />
                                        <span>{{
                                            $t('radio.stations.upload_banner')
                                        }}</span>
                                        <input
                                            type="file"
                                            accept="image/*"
                                            class="absolute inset-0 cursor-pointer opacity-0"
                                            @change="
                                                handleFileSelect(
                                                    $event,
                                                    'banner',
                                                )
                                            "
                                        />
                                    </Button>
                                    <Button
                                        v-if="bannerPreview"
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        class="text-red-500 hover:text-red-600"
                                        @click="removeImage('banner')"
                                    >
                                        <Trash2 class="size-3" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Status & Visibility -->
                <Card class="border-border bg-card">
                    <CardHeader class="border-b border-border">
                        <CardTitle>{{
                            $t('radio.stations.status_visibility')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="status">{{
                                $t('radio.stations.status')
                            }}</Label>
                            <Select v-model="form.status">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="published">{{
                                        $t('radio.stations.status_published')
                                    }}</SelectItem>
                                    <SelectItem value="draft">{{
                                        $t('radio.stations.status_draft')
                                    }}</SelectItem>
                                    <SelectItem value="inactive">{{
                                        $t('radio.stations.status_inactive')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-2">
                            <Label for="visibility">{{
                                $t('radio.stations.visibility')
                            }}</Label>
                            <Select v-model="form.visibility">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="public">{{
                                        $t('radio.stations.visibility_public')
                                    }}</SelectItem>
                                    <SelectItem value="unlisted">{{
                                        $t('radio.stations.visibility_unlisted')
                                    }}</SelectItem>
                                    <SelectItem value="private">{{
                                        $t('radio.stations.visibility_private')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <ImageCropper
            v-model:open="cropperOpen"
            :src="cropperImageSrc"
            :aspect-ratio="cropperAspectRatio"
            :output-width="cropperOutputWidth"
            :output-height="cropperOutputHeight"
            mime-type="image/webp"
            :quality="0.92"
            :title="cropperTitle"
            @crop="handleCroppedImage"
        />
    </div>
</template>
