<script setup lang="ts">
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ExternalLink,
    Image as ImageIcon,
    Info,
    Music,
    RefreshCw,
    Search,
    ShieldAlert,
    Trash2,
    Loader2,
    Upload,
} from '@lucide/vue';
import { computed, ref, onMounted, onBeforeUnmount, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import ImageCropper from '@/components/ImageCropper.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    CardDescription,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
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
import { i18n } from '@/lib/i18n';
import {
    health as radioHealth,
    refresh as radioRefresh,
} from '@/routes/admin/radio';
import {
    healthLogs as radioHealthLogs,
    index as radioStationsIndex,
    requests as radioRequests,
    submitRequest as radioSubmitRequest,
    update as radioStationsUpdate,
} from '@/routes/admin/radio/stations';
import SocialLinksEditor from './components/SocialLinksEditor.vue';

interface Category {
    id: number;
    name: string;
}

interface Collection {
    id: number;
    name: string;
    slug: string;
    description: string | null;
}

interface Station {
    id: number;
    name: string;
    slug: string;
    provider: string;
    description: string | null;
    website: string | null;
    country: string | null;
    city: string | null;
    language: string | null;
    genre: string | null;
    tags: string[];
    category_id: number | null;
    collection_ids: number[];
    social_links?: any;
    status: 'draft' | 'published';
    visibility: 'public' | 'private';
    logo_url: string | null;
    banner_url: string | null;
    cover_url: string | null;

    stream_url: string;
    api_base_url: string | null;
    station_identifier: string | null;
    mount_name: string | null;
    codec: string | null;
    bitrate: number | null;

    supports_metadata: boolean;
    supports_history: boolean;
    supports_listeners: boolean;
    supports_artwork: boolean;
    supports_requests: boolean;

    health_status: 'healthy' | 'warning' | 'offline';
    last_health_check: string | null;
    last_metadata_sync: string | null;

    seo_title: string | null;
    seo_description: string | null;
    settings_json?: Record<string, any>;

    is_premium?: boolean;
    premium_starts_at?: string | null;
    premium_ends_at?: string | null;
    is_verified?: boolean;
    verified_starts_at?: string | null;
    verified_ends_at?: string | null;
    route_alias?: string | null;
    custom_slug?: string | null;

    metadata: {
        title: string;
        artist: string;
        listeners: number;
        artwork_url: string | null;
        history: Record<string, any>[];
        updated_at: string | null;
    };
}

const props = defineProps<{
    station: { data: Station };
    categories: { data: Category[] };
    genres?: string[];
    collections?: { data: Collection[] };
}>();

const page = usePage();
const { t } = useI18n();

const isMounted = ref(false);
onMounted(() => {
    isMounted.value = true;
});

const siteSettings = computed(
    () =>
        (page.props.siteSettings as {
            timezone?: string;
            date_format?: string;
            time_format?: string;
            lyrics_plugin_enabled?: boolean;
        }) ?? {},
);
const dateFormat = computed(() => siteSettings.value.date_format || 'j F Y');
const timeFormat = computed(() => siteSettings.value.time_format || 'H:i');
const timezone = computed(() => siteSettings.value.timezone || 'Asia/Jakarta');

const dateLocale = computed(() => {
    const loc = i18n.global.locale.value;

    if (loc === 'id') {
        return 'id-ID';
    }

    return 'en-US';
});

function formatDate(iso: string): string {
    try {
        const date = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');
        const monthLong = date.toLocaleString(dateLocale.value, {
            month: 'long',
            timeZone: timezone.value,
        });
        const monthShort = date.toLocaleString(dateLocale.value, {
            month: 'short',
            timeZone: timezone.value,
        });

        return dateFormat.value
            .replace('F', monthLong)
            .replace('M', monthShort)
            .replace('j', String(date.getDate()))
            .replace('d', pad(date.getDate()))
            .replace('m', pad(date.getMonth() + 1))
            .replace('Y', String(date.getFullYear()));
    } catch {
        return iso;
    }
}

function formatTime(iso: string): string {
    try {
        const date = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');
        const h24 = date.getHours();
        const h12 = h24 % 12 || 12;

        return timeFormat.value
            .replace('H', pad(h24))
            .replace('i', pad(date.getMinutes()))
            .replace('s', pad(date.getSeconds()))
            .replace('g', String(h12))
            .replace('h', pad(h12))
            .replace('A', h24 >= 12 ? 'PM' : 'AM')
            .replace('a', h24 >= 12 ? 'pm' : 'am');
    } catch {
        return iso;
    }
}

function formatDateTime(iso: string): string {
    return `${formatTime(iso)}  ·  ${formatDate(iso)}`;
}

const stationsIndexUrl = radioStationsIndex.url();

const stationPublicUrl = computed(() => {
    const s = props.station.data;

    if (s.route_alias) {
        return '/' + s.route_alias;
    }

    const country = (s.country || 'intl').toLowerCase();

    return '/radio/' + country + '/' + s.slug;
});

const tabs = [
    { id: 'general', name: t('radio.stations.tab_general') },
    { id: 'streaming', name: t('radio.stations.tab_streaming') },
    { id: 'metadata', name: t('radio.stations.tab_metadata') },
    { id: 'premium', name: t('radio.stations.tab_premium') },
    { id: 'artwork', name: t('radio.stations.artwork') },
    { id: 'lyrics', name: t('radio.stations.tab_lyrics') },
    { id: 'seo', name: t('radio.stations.tab_seo') },
    { id: 'automation', name: t('radio.stations.automation_settings') },
    { id: 'monitoring', name: t('radio.stations.monitoring_panel') },
    { id: 'advanced', name: t('radio.stations.tab_advanced') },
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

// Form
const form = useForm({
    _method: 'PUT', // Spoofing for file uploads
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
    codec: props.station.data.codec || 'mp3',
    bitrate: props.station.data.bitrate || 128,

    logo: null as File | null,
    pwa_icon: null as File | null,
    banner: null as File | null,
    cover: null as File | null,
    remove_logo: false,
    remove_banner: false,
    remove_cover: false,
    remove_pwa_icon: false,

    supports_metadata: props.station.data.supports_metadata,
    supports_history: props.station.data.supports_history,
    supports_listeners: props.station.data.supports_listeners,
    supports_artwork: props.station.data.supports_artwork,
    supports_requests: props.station.data.supports_requests,

    is_premium:
        props.station.data.is_premium || !!props.station.data.premium_starts_at,
    premium_starts_at: formatIsoToLocalDate(
        props.station.data.premium_starts_at,
    ),
    premium_ends_at: formatIsoToLocalDate(props.station.data.premium_ends_at),
    is_verified:
        props.station.data.is_verified ||
        !!props.station.data.verified_starts_at,
    verified_starts_at: formatIsoToLocalDate(
        props.station.data.verified_starts_at,
    ),
    verified_ends_at: formatIsoToLocalDate(props.station.data.verified_ends_at),
    social_links: Array.isArray(props.station.data.social_links)
        ? props.station.data.social_links
        : typeof props.station.data.social_links === 'object' &&
            props.station.data.social_links !== null
          ? Object.values(props.station.data.social_links)
          : [],

    seo_title: props.station.data.seo_title || '',
    seo_description: props.station.data.seo_description || '',

    settings_json: {
        artwork_source:
            props.station.data.settings_json?.artwork_source || 'auto',
        default_artwork_url:
            props.station.data.settings_json?.default_artwork_url || '',
        lyrics_enabled:
            props.station.data.settings_json?.lyrics_enabled ?? false,
        lyrics_provider:
            props.station.data.settings_json?.lyrics_provider || 'auto',
        lyrics_api_key: props.station.data.settings_json?.lyrics_api_key || '',
        lyrics_sync_offset:
            props.station.data.settings_json?.lyrics_sync_offset ?? 2.0,
        health_check_enabled:
            props.station.data.settings_json?.health_check_enabled ?? true,
        health_check_interval:
            props.station.data.settings_json?.health_check_interval ?? 5,
        metadata_sync_enabled:
            props.station.data.settings_json?.metadata_sync_enabled ?? true,
        metadata_sync_interval:
            props.station.data.settings_json?.metadata_sync_interval ?? 15,
        request_location_restriction_enabled:
            props.station.data.settings_json
                ?.request_location_restriction_enabled ?? false,
        latitude: props.station.data.settings_json?.latitude ?? null,
        longitude: props.station.data.settings_json?.longitude ?? null,
        radius_meters: props.station.data.settings_json?.radius_meters ?? null,
        pwa_name: props.station.data.settings_json?.pwa_name || '',
        pwa_short_name: props.station.data.settings_json?.pwa_short_name || '',
        pwa_description:
            props.station.data.settings_json?.pwa_description || '',
        pwa_icon_url: props.station.data.settings_json?.pwa_icon_url || '',
        pwa_theme_color:
            props.station.data.settings_json?.pwa_theme_color || '#4f46e5',
        pwa_background_color:
            props.station.data.settings_json?.pwa_background_color || '#0f172a',
        ...(props.station.data.settings_json ?? {}),
    },
});

// Stream auto-discovery on blur
const isDiscoveringStream = ref(false);
let streamDiscoveryPollInterval: ReturnType<typeof setInterval> | null = null;

onBeforeUnmount(() => {
    if (streamDiscoveryPollInterval) {
        clearInterval(streamDiscoveryPollInterval);
        streamDiscoveryPollInterval = null;
    }
});

async function autoDiscoverStreamDetails() {
    if (!form.stream_url || form.provider === 'manual') {
        return;
    }

    isDiscoveringStream.value = true;

    try {
        const response = await fetch('/admin/radio/discover', {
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
            body: JSON.stringify({
                url: form.stream_url,
                provider: form.provider,
            }),
        });

        if (!response.ok) {
            isDiscoveringStream.value = false;

            return;
        }

        const data = await response.json();

        if (data.token) {
            pollStreamDiscoveryStatus(data.token);
        } else {
            isDiscoveringStream.value = false;
        }
    } catch {
        isDiscoveringStream.value = false;
    }
}

function pollStreamDiscoveryStatus(token: string) {
    if (streamDiscoveryPollInterval) {
        clearInterval(streamDiscoveryPollInterval);
    }

    streamDiscoveryPollInterval = setInterval(async () => {
        try {
            const res = await fetch(`/admin/radio/discover/${token}`);
            const data = await res.json();

            if (data.status === 'success') {
                clearInterval(streamDiscoveryPollInterval!);
                streamDiscoveryPollInterval = null;
                isDiscoveringStream.value = false;

                const result = data.result;

                if (result) {
                    if (result.api_base_url) {
                        form.api_base_url = result.api_base_url;
                    }

                    if (result.station_identifier) {
                        form.station_identifier = result.station_identifier;
                    }

                    if (result.mount_name) {
                        form.mount_name = result.mount_name;
                    }

                    if (result.codec) {
                        form.codec = result.codec;
                    }

                    if (result.bitrate) {
                        form.bitrate = result.bitrate;
                    }
                }
            } else if (data.status === 'failed') {
                clearInterval(streamDiscoveryPollInterval!);
                streamDiscoveryPollInterval = null;
                isDiscoveringStream.value = false;
            }
        } catch {
            clearInterval(streamDiscoveryPollInterval!);
            streamDiscoveryPollInterval = null;
            isDiscoveringStream.value = false;
        }
    }, 1500);
}

// Image Cropper State
const showCropper = ref(false);
const cropSrc = ref<string | null>(null);
const cropAspect = ref(1);
const activeCropField = ref<'logo' | 'banner' | 'cover' | 'pwa_icon'>('logo');

const logoPreview = ref<string | null>(props.station.data.logo_url);
const bannerPreview = ref<string | null>(props.station.data.banner_url);
const coverPreview = ref<string | null>(
    props.station.data.cover_url ||
        props.station.data.settings_json?.default_artwork_url ||
        null,
);
const pwaIconPreview = ref<string | null>(
    props.station.data.settings_json?.pwa_icon_url || null,
);

function handleFileSelect(
    event: Event,
    field: 'logo' | 'banner' | 'cover' | 'pwa_icon',
) {
    const input = event.target as HTMLInputElement;

    if (!input.files || input.files.length === 0) {
        return;
    }

    const file = input.files[0];
    activeCropField.value = field;
    cropAspect.value = field === 'banner' ? 16 / 9 : 1;

    // Revoke any previously created object URL to avoid memory leaks
    if (cropSrc.value) {
        URL.revokeObjectURL(cropSrc.value);
    }

    cropSrc.value = URL.createObjectURL(file);
    showCropper.value = true;

    input.value = '';
}

function handleCropComplete(data: { file: File; dataUrl: string }) {
    if (activeCropField.value === 'logo') {
        form.logo = data.file;
        logoPreview.value = data.dataUrl;
        form.remove_logo = false;
    } else if (activeCropField.value === 'banner') {
        form.banner = data.file;
        bannerPreview.value = data.dataUrl;
        form.remove_banner = false;
    } else if (activeCropField.value === 'cover') {
        form.cover = data.file;
        coverPreview.value = data.dataUrl;
        form.remove_cover = false;
    } else if (activeCropField.value === 'pwa_icon') {
        form.pwa_icon = data.file;
        pwaIconPreview.value = data.dataUrl;
        form.remove_pwa_icon = false;
    }
}

function removeImage(field: 'logo' | 'banner' | 'cover' | 'pwa_icon') {
    if (field === 'logo') {
        form.logo = null;
        logoPreview.value = null;
        form.remove_logo = true;
    } else if (field === 'banner') {
        form.banner = null;
        bannerPreview.value = null;
        form.remove_banner = true;
    } else if (field === 'cover') {
        form.cover = null;
        coverPreview.value = null;
        form.settings_json.default_artwork_url = '';
        form.remove_cover = true;
    } else if (field === 'pwa_icon') {
        form.pwa_icon = null;
        pwaIconPreview.value = null;
        form.settings_json.pwa_icon_url = '';
        form.remove_pwa_icon = true;
    }
}

// Song Requests
const songs = ref<any[]>([]);
const songsSearch = ref('');
const isLoadingSongs = ref(false);
const filteredSongs = ref<any[]>([]);
const currentPage = ref(1);
const perPage = ref(10);

const totalPages = computed(
    () => Math.ceil(filteredSongs.value.length / perPage.value) || 1,
);

const paginatedSongs = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;

    return filteredSongs.value.slice(start, start + perPage.value);
});

async function loadRequestableSongs() {
    isLoadingSongs.value = true;

    try {
        const res = await fetch(
            radioRequests.url({ id: props.station.data.id }),
        );
        const data = await res.json();
        songs.value = data;
        currentPage.value = 1;
        filterSongs();
    } catch (e) {
        console.error(e);
    } finally {
        isLoadingSongs.value = false;
    }
}

function filterSongs() {
    currentPage.value = 1;

    if (!songsSearch.value) {
        filteredSongs.value = songs.value;

        return;
    }

    const search = songsSearch.value.toLowerCase();
    filteredSongs.value = songs.value.filter(
        (s) =>
            s.title?.toLowerCase().includes(search) ||
            s.artist?.toLowerCase().includes(search),
    );
}

const requestingSongId = ref<string | null>(null);
const requestError = ref<string | null>(null);
const requestSuccess = ref<string | null>(null);

async function submitSongRequest(songId: string) {
    requestingSongId.value = songId;
    requestError.value = null;
    requestSuccess.value = null;

    try {
        const res = await fetch(
            radioSubmitRequest.url({
                id: props.station.data.id,
            }),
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
                body: JSON.stringify({ request_id: songId }),
            },
        );

        if (!res.ok) {
            const data = await res.json();

            throw new Error(
                data.message || t('radio.stations.requests.failed_request'),
            );
        }

        requestSuccess.value = t('radio.stations.requests.request_success');
    } catch (e: any) {
        requestError.value = e.message;
    } finally {
        requestingSongId.value = null;
    }
}

// Monitoring & Logs
const logs = ref<any[]>([]);
const isLoadingLogs = ref(false);

async function loadHealthLogs() {
    isLoadingLogs.value = true;

    try {
        const res = await fetch(
            radioHealthLogs.url({ id: props.station.data.id }),
        );
        logs.value = await res.json();
    } catch (e) {
        console.error(e);
    } finally {
        isLoadingLogs.value = false;
    }
}

watch(activeTab, (tab) => {
    if (tab === 'monitoring') {
        loadHealthLogs();
    }

    if (tab === 'advanced' && form.supports_requests) {
        loadRequestableSongs();
    }
});

// Force actions
const isProbing = ref(false);
const isSyncing = ref(false);

async function triggerHealthProbe() {
    isProbing.value = true;

    try {
        await router.post(radioHealth.url({ id: props.station.data.id }));

        if (activeTab.value === 'monitoring') {
            loadHealthLogs();
        }
    } catch (e) {
        console.error(e);
    } finally {
        isProbing.value = false;
    }
}

async function triggerMetadataSync() {
    isSyncing.value = true;

    try {
        await router.post(radioRefresh.url({ id: props.station.data.id }));
    } catch (e) {
        console.error(e);
    } finally {
        isSyncing.value = false;
    }
}

function submit() {
    if (rawTagsString.value) {
        form.tags = rawTagsString.value
            .split(',')
            .map((t) => t.trim())
            .filter(Boolean);
    } else {
        form.tags = [];
    }

    form.post(radioStationsUpdate.url({ id: props.station.data.id }), {
        onError: (errors) => {
            const firstKey = Object.keys(errors)[0];
            const msg = firstKey
                ? errors[firstKey]
                : t('radio.stations.save_failed');
            toast.error(msg);
        },
    });
}
</script>

<template>
    <Head :title="$t('radio.stations.edit')" />

    <div class="mx-auto max-w-7xl space-y-8 p-6">
        <!-- Header -->
        <div class="flex items-center gap-4">
            <Link :href="stationsIndexUrl">
                <Button variant="ghost" size="icon">
                    <ArrowLeft class="size-4" />
                </Button>
            </Link>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-3xl font-bold tracking-tight text-foreground">
                        {{ station.data.name }}
                    </h1>
                    <a
                        :href="stationPublicUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button variant="ghost" size="icon" type="button" class="size-8 text-muted-foreground hover:text-foreground">
                                    <ExternalLink class="size-4" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                {{ $t('radio.stations.view_radio') }}
                            </TooltipContent>
                        </Tooltip>
                    </a>
                </div>
                <p class="text-muted-foreground">
                    {{ $t('radio.stations.edit') }}
                </p>
            </div>
        </div>

        <!-- Tabs Bar (shadcn/ui style with horizontal scroll) -->
        <div class="relative w-full border-b border-border">
            <div
                class="flex [touch-action:pan-x] [scrollbar-width:none] items-center gap-1 overflow-x-auto scroll-smooth [-ms-overflow-style:none] [::-webkit-scrollbar]:hidden"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    class="-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap capitalize transition-colors duration-150 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="
                        activeTab === tab.id
                            ? 'border-primary font-semibold text-primary'
                            : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground'
                    "
                    @click="selectTab(tab.id, $event)"
                >
                    {{ tab.name }}
                </button>
            </div>
        </div>

        <form
            @submit.prevent="submit"
            class="grid grid-cols-1 gap-6 lg:grid-cols-3"
        >
            <!-- Left content -->
            <div class="space-y-6 lg:col-span-2">
                <!-- General Tab -->
                <div v-show="activeTab === 'general'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.general_info')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.general_info_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label for="name">{{
                                    $t('radio.stations.name')
                                }}</Label>
                                <Input id="name" v-model="form.name" required />
                                <InputError :message="form.errors.name" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="genre">{{
                                        $t('radio.stations.genre')
                                    }}</Label>
                                    <Select v-model="form.genre">
                                        <SelectTrigger class="w-full">
                                            <SelectValue
                                                :placeholder="
                                                    $t(
                                                        'radio.stations.select_genre',
                                                    )
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="g in genres ?? []"
                                                :key="g"
                                                :value="g"
                                            >
                                                {{ g }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError :message="form.errors.genre" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="category">{{
                                        $t('radio.stations.category')
                                    }}</Label>
                                    <Select v-model="form.category_id">
                                        <SelectTrigger class="w-full">
                                            <SelectValue
                                                :placeholder="
                                                    $t(
                                                        'radio.stations.select_category',
                                                    )
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="cat in categories.data"
                                                :key="cat.id"
                                                :value="cat.id.toString()"
                                            >
                                                {{ cat.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        :message="form.errors.category_id"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div class="space-y-2">
                                    <Label for="country">{{
                                        $t('radio.stations.country')
                                    }}</Label>
                                    <Input
                                        id="country"
                                        v-model="form.country"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="city">{{
                                        $t('radio.stations.city')
                                    }}</Label>
                                    <Input id="city" v-model="form.city" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="language">{{
                                        $t('radio.stations.language')
                                    }}</Label>
                                    <Input
                                        id="language"
                                        v-model="form.language"
                                    />
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label for="website">{{
                                    $t('radio.stations.website')
                                }}</Label>
                                <Input id="website" v-model="form.website" />
                            </div>

                            <div class="space-y-2">
                                <Label for="tags">{{
                                    $t('radio.stations.tags')
                                }}</Label>
                                <Input id="tags" v-model="rawTagsString" />
                            </div>

                            <div class="space-y-2">
                                <Label for="desc">{{
                                    $t('radio.stations.description')
                                }}</Label>
                                <textarea
                                    id="desc"
                                    v-model="form.description"
                                    rows="4"
                                    class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                ></textarea>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Streaming Tab -->
                <div v-show="activeTab === 'streaming'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.streaming_params')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.streaming_params_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label for="stream-url">{{
                                    $t('radio.stations.stream_url')
                                }}</Label>
                                <Input
                                    id="stream-url"
                                    v-model="form.stream_url"
                                    required
                                    @blur="autoDiscoverStreamDetails"
                                />
                                <p
                                    v-if="isDiscoveringStream"
                                    class="flex items-center gap-1.5 pt-1 text-xs text-muted-foreground"
                                >
                                    <Loader2
                                        class="size-3 animate-spin text-primary"
                                    />
                                    <span>{{
                                        $t('radio.stations.auto_detecting')
                                    }}</span>
                                </p>
                                <InputError :message="form.errors.stream_url" />
                            </div>

                            <div class="space-y-2">
                                <Label for="api-base-url">{{
                                    $t('radio.stations.api_base_url')
                                }}</Label>
                                <Input
                                    id="api-base-url"
                                    v-model="form.api_base_url"
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="station-id">{{
                                        $t(
                                            'radio.stations.identifier_shortcode',
                                        )
                                    }}</Label>
                                    <Input
                                        id="station-id"
                                        v-model="form.station_identifier"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="mount-name">{{
                                        $t('radio.stations.mount_point')
                                    }}</Label>
                                    <Input
                                        id="mount-name"
                                        v-model="form.mount_name"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="codec">{{
                                        $t('radio.stations.codec')
                                    }}</Label>
                                    <Input id="codec" v-model="form.codec" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="bitrate">{{
                                        $t('radio.stations.bitrate')
                                    }}</Label>
                                    <Input
                                        id="bitrate"
                                        type="number"
                                        v-model.number="form.bitrate"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Metadata Tab -->
                <div v-show="activeTab === 'metadata'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.metadata_sync')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.metadata_sync_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="divide-y divide-border">
                            <div class="flex items-center justify-between py-4">
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t(
                                                'radio.stations.realtime_metadata',
                                            )
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.realtime_metadata_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox v-model="form.supports_metadata" />
                            </div>

                            <div class="flex items-center justify-between py-4">
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t(
                                                'radio.stations.history_tracking',
                                            )
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.history_tracking_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox v-model="form.supports_history" />
                            </div>

                            <div class="flex items-center justify-between py-4">
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t(
                                                'radio.stations.listeners_count_sync',
                                            )
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.listeners_count_sync_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox v-model="form.supports_listeners" />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Live Metadata View -->
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.live_now_playing')
                            }}</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="rounded-lg border bg-muted/10 p-4">
                                    <span
                                        class="block text-xs font-semibold text-muted-foreground uppercase"
                                        >{{
                                            $t('radio.stations.title_field')
                                        }}</span
                                    >
                                    <span
                                        class="mt-1 block text-lg font-bold"
                                        >{{
                                            station.data.metadata?.title ||
                                            $t('radio.stations.offline')
                                        }}</span
                                    >
                                </div>
                                <div class="rounded-lg border bg-muted/10 p-4">
                                    <span
                                        class="block text-xs font-semibold text-muted-foreground uppercase"
                                        >{{
                                            $t('radio.stations.artist_field')
                                        }}</span
                                    >
                                    <span
                                        class="mt-1 block text-lg font-bold"
                                        >{{
                                            station.data.metadata?.artist ||
                                            $t('radio.stations.offline')
                                        }}</span
                                    >
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Premium Tab -->
                <div v-show="activeTab === 'premium'" class="space-y-4">
                    <!-- Premium Station -->
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.premium_station')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.premium_station_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                class="flex items-center justify-between border-b pb-4"
                            >
                                <div>
                                    <Label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t('radio.stations.premium_station')
                                        }}</Label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.premium_station_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox
                                    v-model="form.is_premium"
                                    :key="
                                        form.is_premium ? 'enabled' : 'disabled'
                                    "
                                />
                            </div>

                            <div
                                v-if="form.is_premium"
                                class="grid grid-cols-1 gap-4 pt-2 sm:grid-cols-2"
                            >
                                <div class="space-y-2">
                                    <Label for="premium-starts-at">{{
                                        $t('radio.stations.premium_starts_at')
                                    }}</Label>
                                    <DatePicker
                                        id="premium-starts-at"
                                        v-model="form.premium_starts_at"
                                    />
                                    <InputError
                                        :message="form.errors.premium_starts_at"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="premium-ends-at">{{
                                        $t('radio.stations.premium_ends_at')
                                    }}</Label>
                                    <DatePicker
                                        id="premium-ends-at"
                                        v-model="form.premium_ends_at"
                                    />
                                    <InputError
                                        :message="form.errors.premium_ends_at"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Premium PWA Manifest Settings -->
                    <Card v-if="form.is_premium" class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.premium_pwa_title')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.premium_pwa_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <!-- PWA Name -->
                            <div class="grid gap-2">
                                <Label
                                    for="pwa_name"
                                    class="text-sm font-medium text-foreground/90"
                                    >{{
                                        $t('radio.stations.premium_pwa_name')
                                    }}</Label
                                >
                                <Input
                                    id="pwa_name"
                                    v-model="form.settings_json.pwa_name"
                                    placeholder="e.g. Premium Station FM"
                                />
                                <p class="text-xs text-muted-foreground/80">
                                    {{
                                        $t(
                                            'radio.stations.premium_pwa_name_desc',
                                        )
                                    }}
                                </p>
                            </div>

                            <!-- PWA Short Name -->
                            <div class="grid gap-2">
                                <Label
                                    for="pwa_short_name"
                                    class="text-sm font-medium text-foreground/90"
                                    >{{
                                        $t(
                                            'radio.stations.premium_pwa_short_name',
                                        )
                                    }}</Label
                                >
                                <Input
                                    id="pwa_short_name"
                                    v-model="form.settings_json.pwa_short_name"
                                    placeholder="e.g. Premium FM"
                                />
                                <p class="text-xs text-muted-foreground/80">
                                    {{
                                        $t(
                                            'radio.stations.premium_pwa_short_name_desc',
                                        )
                                    }}
                                </p>
                            </div>

                            <!-- PWA Description -->
                            <div class="grid gap-2">
                                <Label
                                    for="pwa_description"
                                    class="text-sm font-medium text-foreground/90"
                                    >{{
                                        $t(
                                            'radio.stations.premium_pwa_description',
                                        )
                                    }}</Label
                                >
                                <textarea
                                    id="pwa_description"
                                    v-model="form.settings_json.pwa_description"
                                    rows="3"
                                    class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                    placeholder="Description of the premium PWA station"
                                ></textarea>
                                <p class="text-xs text-muted-foreground/80">
                                    {{
                                        $t(
                                            'radio.stations.premium_pwa_description_desc',
                                        )
                                    }}
                                </p>
                            </div>

                            <!-- PWA Custom Logo Icon -->
                            <div class="space-y-3 border-t border-border pt-4">
                                <div class="flex items-center gap-1.5">
                                    <Label
                                        for="pwa_icon"
                                        class="text-sm font-medium text-foreground/90"
                                        >{{ $t('radio.stations.premium_pwa_icon') }}</Label
                                    >
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Info
                                                class="size-3.5 cursor-help text-muted-foreground"
                                            />
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            {{ $t('radio.stations.pwa_icon_transparent_tip') }}
                                        </TooltipContent>
                                    </Tooltip>
                                </div>

                                <div class="flex items-center gap-4">
                                    <div
                                        class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted shadow-inner"
                                    >
                                        <img
                                            v-if="
                                                pwaIconPreview ||
                                                form.settings_json.pwa_icon_url
                                            "
                                            :src="
                                                pwaIconPreview ||
                                                form.settings_json.pwa_icon_url
                                            "
                                            class="size-full object-cover"
                                            alt="PWA Icon Preview"
                                        />
                                        <ImageIcon
                                            v-else
                                            class="size-6 text-muted-foreground"
                                        />
                                    </div>
                                    <div class="flex-1 space-y-2">
                                        <div class="flex gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                class="relative cursor-pointer overflow-hidden"
                                            >
                                                <Upload class="mr-1 size-3" />
                                                <span>{{
                                                    $t(
                                                        'radio.stations.upload_pwa_icon',
                                                    )
                                                }}</span>
                                                <input
                                                    type="file"
                                                    accept="image/*"
                                                    class="absolute inset-0 cursor-pointer opacity-0"
                                                    @change="
                                                        handleFileSelect(
                                                            $event,
                                                            'pwa_icon',
                                                        )
                                                    "
                                                />
                                            </Button>
                                            <Button
                                                v-if="
                                                    pwaIconPreview ||
                                                    form.settings_json
                                                        .pwa_icon_url
                                                "
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                class="text-red-500 hover:text-red-600"
                                                @click="removeImage('pwa_icon')"
                                            >
                                                <Trash2 class="size-3" />
                                            </Button>
                                        </div>
                                        <Input
                                            id="pwa_icon_url"
                                            v-model="
                                                form.settings_json.pwa_icon_url
                                            "
                                            :placeholder="
                                                $t(
                                                    'radio.stations.pwa_icon_placeholder',
                                                )
                                            "
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- PWA Theme & Background Colors -->
                            <div class="grid grid-cols-2 gap-4 border-t border-border pt-4">
                                <!-- Theme Color -->
                                <div class="grid gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <Label
                                            for="pwa_theme_color"
                                            class="text-sm font-medium text-foreground/90"
                                            >{{ $t('radio.stations.pwa_theme_color') }}</Label
                                        >
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Info
                                                    class="size-3.5 cursor-help text-muted-foreground"
                                                />
                                            </TooltipTrigger>
                                            <TooltipContent>
                                                {{ $t('radio.stations.pwa_theme_color_tip') }}
                                            </TooltipContent>
                                        </Tooltip>
                                    </div>
                                    <div class="flex gap-2">
                                        <div
                                            class="relative size-9 shrink-0 overflow-hidden rounded-md border border-input shadow-sm"
                                        >
                                            <input
                                                type="color"
                                                v-model="form.settings_json.pwa_theme_color"
                                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                            />
                                            <div
                                                class="size-full"
                                                :style="{ backgroundColor: form.settings_json.pwa_theme_color }"
                                            />
                                        </div>
                                        <Input
                                            id="pwa_theme_color"
                                            v-model="form.settings_json.pwa_theme_color"
                                            class="flex-1 font-mono"
                                            placeholder="#4f46e5"
                                            maxlength="7"
                                        />
                                    </div>
                                </div>

                                <!-- Background Color -->
                                <div class="grid gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <Label
                                            for="pwa_background_color"
                                            class="text-sm font-medium text-foreground/90"
                                            >{{ $t('radio.stations.pwa_background_color') }}</Label
                                        >
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Info
                                                    class="size-3.5 cursor-help text-muted-foreground"
                                                />
                                            </TooltipTrigger>
                                            <TooltipContent>
                                                {{ $t('radio.stations.pwa_background_color_tip') }}
                                            </TooltipContent>
                                        </Tooltip>
                                    </div>
                                    <div class="flex gap-2">
                                        <div
                                            class="relative size-9 shrink-0 overflow-hidden rounded-md border border-input shadow-sm"
                                        >
                                            <input
                                                type="color"
                                                v-model="form.settings_json.pwa_background_color"
                                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                            />
                                            <div
                                                class="size-full"
                                                :style="{ backgroundColor: form.settings_json.pwa_background_color }"
                                            />
                                        </div>
                                        <Input
                                            id="pwa_background_color"
                                            v-model="form.settings_json.pwa_background_color"
                                            class="flex-1 font-mono"
                                            placeholder="#0f172a"
                                            maxlength="7"
                                        />
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Verified Station -->
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.verified_station')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.verified_station_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                class="flex items-center justify-between border-b pb-4"
                            >
                                <div>
                                    <Label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t(
                                                'radio.stations.verified_station',
                                            )
                                        }}</Label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.verified_station_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox
                                    v-model="form.is_verified"
                                    :key="
                                        form.is_verified
                                            ? 'enabled'
                                            : 'disabled'
                                    "
                                />
                            </div>

                            <div
                                v-if="form.is_verified"
                                class="grid grid-cols-1 gap-4 pt-2 sm:grid-cols-2"
                            >
                                <div class="space-y-2">
                                    <Label for="verified-starts-at">{{
                                        $t('radio.stations.verified_starts_at')
                                    }}</Label>
                                    <DatePicker
                                        id="verified-starts-at"
                                        v-model="form.verified_starts_at"
                                    />
                                    <InputError
                                        :message="
                                            form.errors.verified_starts_at
                                        "
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="verified-ends-at">{{
                                        $t('radio.stations.verified_ends_at')
                                    }}</Label>
                                    <DatePicker
                                        id="verified-ends-at"
                                        v-model="form.verified_ends_at"
                                    />
                                    <InputError
                                        :message="form.errors.verified_ends_at"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Social Media Links -->
                    <Card v-if="form.is_verified" class="border-border bg-card">
                        <CardContent class="pt-6">
                            <SocialLinksEditor v-model="form.social_links" />
                        </CardContent>
                    </Card>

                    <!-- Custom Slug / Route Alias -->
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.custom_slug')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.custom_slug_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label for="custom-slug">{{
                                    $t('radio.stations.custom_slug')
                                }}</Label>
                                <Input
                                    id="custom-slug"
                                    v-model="form.custom_slug"
                                    placeholder="e.g. my-radio"
                                />
                                <InputError
                                    :message="form.errors.custom_slug"
                                />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Artwork Tab -->
                <div v-show="activeTab === 'artwork'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.artwork_settings')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.artwork_settings_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                class="flex items-center justify-between border-b pb-4"
                            >
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t('radio.stations.artwork_enabled')
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.supports_artwork_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox v-model="form.supports_artwork" />
                            </div>

                            <div class="space-y-2">
                                <Label for="artwork-source">{{
                                    $t('radio.stations.artwork_source')
                                }}</Label>
                                <Select
                                    v-model="form.settings_json.artwork_source"
                                >
                                    <SelectTrigger>
                                        <SelectValue
                                            :placeholder="
                                                $t(
                                                    'radio.stations.select_source',
                                                )
                                            "
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="auto">{{
                                            $t('radio.stations.artwork_auto')
                                        }}</SelectItem>
                                        <SelectItem value="itunes">{{
                                            $t('radio.stations.artwork_itunes')
                                        }}</SelectItem>
                                        <SelectItem value="spotify">{{
                                            $t('radio.stations.artwork_spotify')
                                        }}</SelectItem>
                                        <SelectItem value="lastfm">{{
                                            $t('radio.stations.artwork_lastfm')
                                        }}</SelectItem>
                                        <SelectItem value="custom">{{
                                            $t('radio.stations.artwork_custom')
                                        }}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <!-- Fallback Artwork Media Upload & URL -->
                            <div class="space-y-3 border-t border-border pt-2">
                                <Label for="default-artwork">{{
                                    $t('radio.stations.fallback_artwork_url')
                                }}</Label>

                                <div class="flex items-center gap-4">
                                    <div
                                        class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted shadow-inner"
                                    >
                                        <img
                                            v-if="
                                                coverPreview ||
                                                form.settings_json
                                                    .default_artwork_url
                                            "
                                            :src="
                                                coverPreview ||
                                                form.settings_json
                                                    .default_artwork_url
                                            "
                                            class="size-full object-cover"
                                            alt="Fallback artwork preview"
                                        />
                                        <ImageIcon
                                            v-else
                                            class="size-6 text-muted-foreground"
                                        />
                                    </div>
                                    <div class="flex-1 space-y-2">
                                        <div class="flex gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                class="relative cursor-pointer overflow-hidden"
                                            >
                                                <Upload class="mr-1 size-3" />
                                                <span>{{
                                                    $t(
                                                        'radio.stations.upload_cover',
                                                    )
                                                }}</span>
                                                <input
                                                    type="file"
                                                    accept="image/*"
                                                    class="absolute inset-0 cursor-pointer opacity-0"
                                                    @change="
                                                        handleFileSelect(
                                                            $event,
                                                            'cover',
                                                        )
                                                    "
                                                />
                                            </Button>
                                            <Button
                                                v-if="
                                                    coverPreview ||
                                                    form.settings_json
                                                        .default_artwork_url
                                                "
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                class="text-red-500 hover:text-red-600"
                                                @click="removeImage('cover')"
                                            >
                                                <Trash2 class="size-3" />
                                            </Button>
                                        </div>
                                        <Input
                                            id="default-artwork"
                                            v-model="
                                                form.settings_json
                                                    .default_artwork_url
                                            "
                                            :placeholder="
                                                $t(
                                                    'radio.stations.default_artwork_placeholder',
                                                )
                                            "
                                        />
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Lyrics Tab -->
                <div v-show="activeTab === 'lyrics'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.lyrics_settings')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.lyrics_settings_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                class="flex items-center justify-between border-b pb-4"
                            >
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t('radio.stations.lyrics_enabled')
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.enable_lyrics_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox
                                    v-model="form.settings_json.lyrics_enabled"
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="lyrics-provider">{{
                                    $t('radio.stations.lyrics_provider')
                                }}</Label>
                                <Select
                                    v-model="form.settings_json.lyrics_provider"
                                >
                                    <SelectTrigger>
                                        <SelectValue
                                            :placeholder="
                                                $t(
                                                    'radio.stations.select_provider',
                                                )
                                            "
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="auto">{{
                                            $t('radio.stations.lyrics_auto')
                                        }}</SelectItem>
                                        <SelectItem
                                            v-if="
                                                (siteSettings as any)
                                                    .lyrics_plugin_enabled
                                            "
                                            value="xlocal"
                                            >{{
                                                $t(
                                                    'radio.stations.lyrics_xlocal',
                                                )
                                            }}</SelectItem
                                        >
                                        <SelectItem value="musixmatch">{{
                                            $t(
                                                'radio.stations.lyrics_musixmatch',
                                            )
                                        }}</SelectItem>
                                        <SelectItem value="chartlyrics">{{
                                            $t(
                                                'radio.stations.lyrics_chartlyrics',
                                            )
                                        }}</SelectItem>
                                        <SelectItem value="genius">{{
                                            $t('radio.stations.lyrics_genius')
                                        }}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div
                                v-if="
                                    form.settings_json.lyrics_provider ===
                                    'genius'
                                "
                                class="space-y-2"
                            >
                                <Label for="lyrics-api-key">{{
                                    $t('radio.stations.lyrics_api_key')
                                }}</Label>
                                <Input
                                    id="lyrics-api-key"
                                    type="password"
                                    v-model="form.settings_json.lyrics_api_key"
                                    :placeholder="
                                        $t(
                                            'radio.stations.api_credentials_placeholder',
                                        )
                                    "
                                />
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t('radio.stations.lyrics_api_key_desc')
                                    }}
                                </p>
                            </div>

                            <div
                                v-if="
                                    form.settings_json.lyrics_provider ===
                                        'auto' ||
                                    form.settings_json.lyrics_provider ===
                                        'xlocal'
                                "
                                class="space-y-2"
                            >
                                <Label for="lyrics-sync-offset">{{
                                    $t('radio.stations.lyrics_sync_offset')
                                }}</Label>
                                <Input
                                    id="lyrics-sync-offset"
                                    type="number"
                                    step="0.1"
                                    v-model.number="
                                        form.settings_json.lyrics_sync_offset
                                    "
                                />
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.stations.lyrics_sync_offset_desc',
                                        )
                                    }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- SEO Tab -->
                <div v-show="activeTab === 'seo'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.seo_settings')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.seo_settings_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label for="custom-slug">{{
                                    $t('partner.seo.custom_slug')
                                }}</Label>
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-sm text-muted-foreground select-none"
                                        >https://radio.xlocal.id/</span
                                    >
                                    <Input
                                        id="custom-slug"
                                        v-model="form.custom_slug"
                                        placeholder="e.g. redsoul"
                                    />
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ $t('partner.seo.custom_slug_hint') }}
                                </p>
                                <InputError
                                    :message="form.errors.custom_slug"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="seo-title">{{
                                    $t('radio.stations.seo.title')
                                }}</Label>
                                <Input
                                    id="seo-title"
                                    v-model="form.seo_title"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="seo-desc">{{
                                    $t('radio.stations.seo.description')
                                }}</Label>
                                <textarea
                                    id="seo-desc"
                                    v-model="form.seo_description"
                                    rows="4"
                                    class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                ></textarea>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Automation Tab -->
                <div v-show="activeTab === 'automation'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.automation_settings')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.automation_settings_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                class="flex items-center justify-between border-b pb-4"
                            >
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t(
                                                'radio.stations.health_monitoring_schedule',
                                            )
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.health_monitoring_schedule_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox
                                    v-model="
                                        form.settings_json.health_check_enabled
                                    "
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="health-interval">{{
                                    $t('radio.stations.health_probe_interval')
                                }}</Label>
                                <Input
                                    id="health-interval"
                                    type="number"
                                    v-model.number="
                                        form.settings_json.health_check_interval
                                    "
                                />
                            </div>

                            <div
                                class="flex items-center justify-between border-t border-b py-4"
                            >
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t(
                                                'radio.stations.automatic_metadata_pull',
                                            )
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.automatic_metadata_pull_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox
                                    v-model="
                                        form.settings_json.metadata_sync_enabled
                                    "
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="metadata-interval">{{
                                    $t(
                                        'radio.stations.metadata_polling_interval',
                                    )
                                }}</Label>
                                <Input
                                    id="metadata-interval"
                                    type="number"
                                    v-model.number="
                                        form.settings_json
                                            .metadata_sync_interval
                                    "
                                />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Monitoring Tab -->
                <div v-show="activeTab === 'monitoring'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle>{{
                                    $t('radio.stations.logs_live_probe_state')
                                }}</CardTitle>
                                <CardDescription>{{
                                    $t(
                                        'radio.stations.logs_live_probe_state_desc',
                                    )
                                }}</CardDescription>
                            </div>
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="flex items-center gap-2"
                                    :disabled="isProbing"
                                    @click="triggerHealthProbe"
                                >
                                    <Loader2
                                        v-if="isProbing"
                                        class="size-4 animate-spin"
                                    />
                                    <ShieldAlert v-else class="size-4" />
                                    <span>{{
                                        $t('radio.stations.run_probe')
                                    }}</span>
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="flex items-center gap-2"
                                    :disabled="isSyncing"
                                    @click="triggerMetadataSync"
                                >
                                    <Loader2
                                        v-if="isSyncing"
                                        class="size-4 animate-spin"
                                    />
                                    <RefreshCw v-else class="size-4" />
                                    <span>{{
                                        $t('radio.stations.force_sync')
                                    }}</span>
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <div class="grid grid-cols-3 gap-4">
                                <div
                                    class="rounded-lg border bg-muted/20 p-3 text-center"
                                >
                                    <span
                                        class="block text-xs font-semibold text-muted-foreground uppercase"
                                        >{{
                                            $t('radio.monitoring.status')
                                        }}</span
                                    >
                                    <span
                                        class="mt-1 inline-block text-base font-bold capitalize"
                                        :class="{
                                            'text-green-500':
                                                station.data.health_status ===
                                                'healthy',
                                            'text-yellow-500':
                                                station.data.health_status ===
                                                'warning',
                                            'text-red-500':
                                                station.data.health_status ===
                                                'offline',
                                        }"
                                    >
                                        {{ station.data.health_status }}
                                    </span>
                                </div>
                                <div
                                    class="rounded-lg border bg-muted/20 p-3 text-center"
                                >
                                    <span
                                        class="block text-xs font-semibold text-muted-foreground uppercase"
                                        >{{
                                            $t('radio.stations.last_probe')
                                        }}</span
                                    >
                                    <span
                                        class="mt-2 inline-block font-mono text-xs font-medium"
                                    >
                                        <span
                                            v-if="
                                                isMounted &&
                                                station.data.last_health_check
                                            "
                                        >
                                            {{
                                                formatDateTime(
                                                    station.data
                                                        .last_health_check,
                                                )
                                            }}
                                        </span>
                                        <span v-else>{{
                                            station.data.last_health_check
                                                ? '...'
                                                : $t('radio.stations.never')
                                        }}</span>
                                    </span>
                                </div>
                                <div
                                    class="rounded-lg border bg-muted/20 p-3 text-center"
                                >
                                    <span
                                        class="block text-xs font-semibold text-muted-foreground uppercase"
                                        >{{
                                            $t('radio.stations.last_sync')
                                        }}</span
                                    >
                                    <span
                                        class="mt-2 inline-block font-mono text-xs font-medium"
                                    >
                                        <span
                                            v-if="
                                                isMounted &&
                                                station.data.last_metadata_sync
                                            "
                                        >
                                            {{
                                                formatDateTime(
                                                    station.data
                                                        .last_metadata_sync,
                                                )
                                            }}
                                        </span>
                                        <span v-else>{{
                                            station.data.last_metadata_sync
                                                ? '...'
                                                : $t('radio.stations.never')
                                        }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <h4
                                    class="text-sm font-semibold text-foreground"
                                >
                                    {{ $t('radio.monitoring.history') }}
                                </h4>
                                <div
                                    v-if="isLoadingLogs"
                                    class="flex justify-center py-6"
                                >
                                    <Loader2
                                        class="size-6 animate-spin text-primary"
                                    />
                                </div>
                                <div
                                    v-else-if="logs.length === 0"
                                    class="py-6 text-center text-sm text-muted-foreground"
                                >
                                    {{ $t('radio.monitoring.no_logs') }}
                                </div>
                                <div
                                    v-else
                                    class="overflow-x-auto rounded-lg border"
                                >
                                    <table
                                        class="w-full border-collapse text-left text-xs"
                                    >
                                        <thead
                                            class="border-b bg-muted font-semibold text-muted-foreground uppercase"
                                        >
                                            <tr>
                                                <th class="px-4 py-2">
                                                    {{
                                                        $t(
                                                            'radio.monitoring.time',
                                                        )
                                                    }}
                                                </th>
                                                <th class="px-4 py-2">
                                                    {{
                                                        $t(
                                                            'radio.monitoring.health_score',
                                                        )
                                                    }}
                                                </th>
                                                <th class="px-4 py-2">
                                                    {{
                                                        $t(
                                                            'radio.monitoring.stream_status',
                                                        )
                                                    }}
                                                </th>
                                                <th class="px-4 py-2">
                                                    {{
                                                        $t(
                                                            'radio.monitoring.api_status',
                                                        )
                                                    }}
                                                </th>
                                                <th class="px-4 py-2">
                                                    {{
                                                        $t(
                                                            'radio.monitoring.message',
                                                        )
                                                    }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y text-foreground">
                                            <tr
                                                v-for="log in logs"
                                                :key="log.id"
                                            >
                                                <td
                                                    class="px-4 py-2 font-mono whitespace-nowrap"
                                                >
                                                    <span v-if="isMounted">{{
                                                        formatDateTime(
                                                            log.checked_at,
                                                        )
                                                    }}</span>
                                                    <span v-else>...</span>
                                                </td>
                                                <td
                                                    class="px-4 py-2 font-semibold"
                                                >
                                                    <span
                                                        class="rounded px-1.5 py-0.5"
                                                        :class="{
                                                            'bg-green-500/10 text-green-500':
                                                                log.health_score >=
                                                                80,
                                                            'bg-yellow-500/10 text-yellow-500':
                                                                log.health_score <
                                                                    80 &&
                                                                log.health_score >=
                                                                    40,
                                                            'bg-red-500/10 text-red-500':
                                                                log.health_score <
                                                                40,
                                                        }"
                                                    >
                                                        {{
                                                            log.health_score
                                                        }}/100
                                                    </span>
                                                </td>
                                                <td
                                                    class="px-4 py-2 font-medium"
                                                >
                                                    <span
                                                        :class="
                                                            log.is_stream_up
                                                                ? 'text-green-500'
                                                                : 'text-red-500'
                                                        "
                                                    >
                                                        {{
                                                            log.is_stream_up
                                                                ? $t(
                                                                      'radio.stations.up',
                                                                  )
                                                                : $t(
                                                                      'radio.stations.down',
                                                                  )
                                                        }}
                                                    </span>
                                                </td>
                                                <td
                                                    class="px-4 py-2 font-medium"
                                                >
                                                    <span
                                                        :class="
                                                            log.is_api_up
                                                                ? 'text-green-500'
                                                                : 'text-red-500'
                                                        "
                                                    >
                                                        {{
                                                            log.is_api_up
                                                                ? $t(
                                                                      'radio.stations.up',
                                                                  )
                                                                : $t(
                                                                      'radio.stations.down',
                                                                  )
                                                        }}
                                                    </span>
                                                </td>
                                                <td
                                                    class="max-w-xs truncate px-4 py-2 text-muted-foreground"
                                                    :title="log.message"
                                                >
                                                    {{ log.message || '-' }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Advanced Tab -->
                <div v-show="activeTab === 'advanced'" class="space-y-4">
                    <!-- Collections Management -->
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.collections_mapping')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.collections_mapping_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="grid grid-cols-2 gap-4">
                            <div
                                v-for="col in collections?.data ?? []"
                                :key="col.id"
                                class="flex items-center gap-3 rounded-lg border p-3 hover:bg-muted/10"
                            >
                                <Checkbox
                                    :id="'col-' + col.id"
                                    :checked="form.collections.includes(col.id)"
                                    @update:checked="
                                        (
                                            checked: boolean | 'indeterminate',
                                        ) => {
                                            if (checked === true) {
                                                form.collections.push(col.id);
                                            } else {
                                                form.collections =
                                                    form.collections.filter(
                                                        (id) => id !== col.id,
                                                    );
                                            }
                                        }
                                    "
                                />
                                <div>
                                    <Label
                                        :for="'col-' + col.id"
                                        class="cursor-pointer text-sm font-semibold"
                                        >{{ col.name }}</Label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            col.description ||
                                            $t('radio.stations.no_description')
                                        }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Song Requests Card -->
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>{{
                                $t('radio.stations.song_requests')
                            }}</CardTitle>
                            <CardDescription>{{
                                $t('radio.stations.song_requests_desc')
                            }}</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                class="flex items-center justify-between border-b pb-4"
                            >
                                <div>
                                    <label
                                        class="text-sm font-semibold text-foreground"
                                        >{{
                                            $t(
                                                'radio.stations.enable_song_requests',
                                            )
                                        }}</label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.enable_song_requests_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox
                                    v-model="form.supports_requests"
                                    :key="
                                        form.supports_requests
                                            ? 'enabled'
                                            : 'disabled'
                                    "
                                />
                            </div>

                            <div
                                v-if="form.supports_requests"
                                class="space-y-4 pt-4"
                            >
                                <!-- Location Restriction Settings -->
                                <div
                                    class="flex items-center justify-between border-b pb-4"
                                >
                                    <div>
                                        <Label
                                            class="text-sm font-semibold text-foreground"
                                            >{{
                                                $t(
                                                    'radio.stations.enable_location_restriction',
                                                )
                                            }}</Label
                                        >
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{
                                                $t(
                                                    'radio.stations.enable_location_restriction_desc',
                                                )
                                            }}
                                        </p>
                                    </div>
                                    <Checkbox
                                        v-model="
                                            form.settings_json
                                                .request_location_restriction_enabled
                                        "
                                        :key="
                                            form.settings_json
                                                .request_location_restriction_enabled
                                                ? 'enabled'
                                                : 'disabled'
                                        "
                                    />
                                </div>

                                <div
                                    v-if="
                                        form.settings_json
                                            .request_location_restriction_enabled
                                    "
                                    class="grid grid-cols-1 gap-4 border-b pb-4 md:grid-cols-3"
                                >
                                    <div class="space-y-2">
                                        <Label for="latitude">{{
                                            $t('radio.stations.latitude')
                                        }}</Label>
                                        <Input
                                            id="latitude"
                                            type="number"
                                            step="any"
                                            v-model="
                                                form.settings_json.latitude
                                            "
                                            :placeholder="
                                                $t(
                                                    'radio.stations.latitude_placeholder',
                                                )
                                            "
                                        />
                                    </div>
                                    <div class="space-y-2">
                                        <Label for="longitude">{{
                                            $t('radio.stations.longitude')
                                        }}</Label>
                                        <Input
                                            id="longitude"
                                            type="number"
                                            step="any"
                                            v-model="
                                                form.settings_json.longitude
                                            "
                                            :placeholder="
                                                $t(
                                                    'radio.stations.longitude_placeholder',
                                                )
                                            "
                                        />
                                    </div>
                                    <div class="space-y-2">
                                        <Label for="radius_meters">{{
                                            $t('radio.stations.radius_meters')
                                        }}</Label>
                                        <Input
                                            id="radius_meters"
                                            type="number"
                                            v-model="
                                                form.settings_json.radius_meters
                                            "
                                            :placeholder="
                                                $t(
                                                    'radio.stations.radius_meters_placeholder',
                                                )
                                            "
                                        />
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <Search
                                            class="absolute top-2.5 left-3 size-4 text-muted-foreground"
                                        />
                                        <Input
                                            v-model="songsSearch"
                                            :placeholder="
                                                $t(
                                                    'radio.stations.search_requestable_placeholder',
                                                )
                                            "
                                            class="pl-9"
                                            @input="filterSongs"
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        @click="loadRequestableSongs"
                                    >
                                        <RefreshCw class="size-4" />
                                    </Button>
                                </div>

                                <div
                                    v-if="requestError"
                                    class="rounded-lg bg-red-500/10 p-3 text-sm text-red-500"
                                >
                                    {{ requestError }}
                                </div>
                                <div
                                    v-if="requestSuccess"
                                    class="rounded-lg bg-green-500/10 p-3 text-sm text-green-500"
                                >
                                    {{ requestSuccess }}
                                </div>

                                <div
                                    v-if="isLoadingSongs"
                                    class="flex justify-center py-8"
                                >
                                    <Loader2
                                        class="size-6 animate-spin text-primary"
                                    />
                                </div>
                                <div
                                    v-else-if="filteredSongs.length === 0"
                                    class="py-8 text-center text-sm text-muted-foreground"
                                >
                                    {{
                                        $t(
                                            'radio.stations.requests.no_requests',
                                        )
                                    }}
                                </div>
                                <div v-else class="space-y-4">
                                    <div
                                        class="divide-y divide-border overflow-hidden rounded-lg border bg-card"
                                    >
                                        <div
                                            v-for="song in paginatedSongs"
                                            :key="song.request_id"
                                            class="flex items-center justify-between gap-4 p-3 transition-colors hover:bg-muted/40"
                                        >
                                            <div
                                                class="flex min-w-0 flex-1 items-center gap-3"
                                            >
                                                <div
                                                    class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border/40 bg-muted"
                                                >
                                                    <img
                                                        v-if="song.art"
                                                        :src="song.art"
                                                        :alt="song.title"
                                                        class="size-full object-cover"
                                                    />
                                                    <Music
                                                        v-else
                                                        class="size-5 text-muted-foreground/30"
                                                    />
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <h4
                                                        class="truncate text-sm font-semibold text-foreground"
                                                    >
                                                        {{ song.title }}
                                                    </h4>
                                                    <p
                                                        class="truncate text-xs text-muted-foreground"
                                                    >
                                                        {{ song.artist }}
                                                    </p>
                                                </div>
                                            </div>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                :disabled="
                                                    requestingSongId ===
                                                    song.request_id
                                                "
                                                @click="
                                                    submitSongRequest(
                                                        song.request_id,
                                                    )
                                                "
                                            >
                                                <Loader2
                                                    v-if="
                                                        requestingSongId ===
                                                        song.request_id
                                                    "
                                                    class="size-3.5 animate-spin"
                                                />
                                                <Music
                                                    v-else
                                                    class="mr-1.5 size-3.5"
                                                />
                                                <span>{{
                                                    $t(
                                                        'radio.stations.requests.submit',
                                                    )
                                                }}</span>
                                            </Button>
                                        </div>
                                    </div>

                                    <!-- Pagination Controls -->
                                    <div
                                        v-if="totalPages > 1"
                                        class="flex flex-col items-center justify-between gap-3 pt-2 sm:flex-row"
                                    >
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{
                                                $t(
                                                    'radio.stations.requests.pagination_showing',
                                                    {
                                                        from:
                                                            (currentPage - 1) *
                                                                perPage +
                                                            1,
                                                        to: Math.min(
                                                            currentPage *
                                                                perPage,
                                                            filteredSongs.length,
                                                        ),
                                                        total: filteredSongs.length,
                                                    },
                                                )
                                            }}
                                        </p>
                                        <div class="flex items-center gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                :disabled="currentPage === 1"
                                                @click="currentPage--"
                                            >
                                                {{
                                                    $t(
                                                        'common.pagination.previous',
                                                    )
                                                }}
                                            </Button>
                                            <span
                                                class="px-2 text-xs font-medium"
                                                >{{
                                                    $t(
                                                        'common.pagination.page_of',
                                                        {
                                                            page: currentPage,
                                                            total: totalPages,
                                                        },
                                                    )
                                                }}</span
                                            >
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                :disabled="
                                                    currentPage === totalPages
                                                "
                                                @click="currentPage++"
                                            >
                                                {{
                                                    $t('common.pagination.next')
                                                }}
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-6">
                <!-- Branding Card -->
                <Card class="border-border bg-card">
                    <CardHeader>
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
                                        class="h-full w-full object-cover"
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
                                            $t('radio.stations.upload_cover')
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

                <!-- Status & Save Card -->
                <Card class="border-border bg-card">
                    <CardHeader>
                        <CardTitle>{{
                            $t('radio.stations.publish_settings')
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
                                    <SelectItem value="draft">{{
                                        $t('radio.stations.draft')
                                    }}</SelectItem>
                                    <SelectItem value="published">{{
                                        $t('radio.stations.published')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="mb-4 space-y-2">
                            <Label for="visibility">{{
                                $t('radio.stations.visibility')
                            }}</Label>
                            <Select v-model="form.visibility">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="public">{{
                                        $t('radio.stations.public')
                                    }}</SelectItem>
                                    <SelectItem value="private">{{
                                        $t('radio.stations.private')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <Button
                            type="submit"
                            class="w-full"
                            :disabled="form.processing"
                        >
                            <Loader2
                                v-if="form.processing"
                                class="mr-2 size-4 animate-spin"
                            />
                            <span>{{ $t('radio.stations.save') }}</span>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </form>
    </div>

    <!-- Image Cropper Dialog -->
    <ImageCropper
        v-model:open="showCropper"
        :src="cropSrc!"
        :aspect-ratio="cropAspect"
        :title="$t('radio.stations.logo_crop_title')"
        :description="$t('radio.stations.logo_crop_description')"
        @crop="handleCropComplete"
    />
</template>
