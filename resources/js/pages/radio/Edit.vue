<script setup lang="ts">
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    Image as ImageIcon,
    Info,
    Music,
    RefreshCw,
    Search,
    ShieldAlert,
    Trash2,
    Loader2,
    Upload
} from '@lucide/vue';
import { computed, ref, onMounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import ImageCropper from '@/components/ImageCropper.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { health as radioHealth, refresh as radioRefresh } from '@/routes/admin/radio';
import { healthLogs as radioHealthLogs, index as radioStationsIndex, requests as radioRequests, submitRequest as radioSubmitRequest, update as radioStationsUpdate } from '@/routes/admin/radio/stations';

interface Category {
    id: number;
    name: string;
}

interface Station {
    id: number;
    name: string;
    slug: string;
    provider: string;
    description: string | null;
    website: string | null;
    country: string | null;
    language: string | null;
    genre: string | null;
    tags: string[];
    category_id: number | null;
    status: 'draft' | 'published';
    visibility: 'public' | 'private';
    logo_url: string | null;
    banner_url: string | null;
    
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
}

const props = defineProps<{
    station: { data: Station };
    categories: { data: Category[] };
    genres?: string[];
}>();

const page = usePage();
const { t } = useI18n();

const isMounted = ref(false);
onMounted(() => {
 isMounted.value = true; 
});

const siteSettings = computed(() => (page.props.siteSettings as { timezone?: string; date_format?: string; time_format?: string }) ?? {});
const dateFormat = computed(() => siteSettings.value.date_format || 'j F Y');
const timeFormat = computed(() => siteSettings.value.time_format || 'H:i');
const timezone = computed(() => siteSettings.value.timezone || 'Asia/Jakarta');

function formatDate(iso: string): string {
    try {
        const date = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');
        const monthLong = date.toLocaleString('en-US', { month: 'long', timeZone: timezone.value });
        const monthShort = date.toLocaleString('en-US', { month: 'short', timeZone: timezone.value });

        return dateFormat.value
            .replace('F', monthLong).replace('M', monthShort)
            .replace('j', String(date.getDate()))
            .replace('d', pad(date.getDate())).replace('m', pad(date.getMonth() + 1))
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
            .replace('H', pad(h24)).replace('i', pad(date.getMinutes())).replace('s', pad(date.getSeconds()))
            .replace('g', String(h12)).replace('h', pad(h12))
            .replace('A', h24 >= 12 ? 'PM' : 'AM').replace('a', h24 >= 12 ? 'pm' : 'am');
    } catch {
 return iso; 
}
}

function formatDateTime(iso: string): string {
    return `${formatTime(iso)}  ·  ${formatDate(iso)}`;
}

const stationsIndexUrl = radioStationsIndex.url();

const activeTab = ref('basic');
const rawTagsString = ref(props.station.data.tags.join(', '));

// Form
const form = useForm({
    _method: 'PUT', // Spoofing for file uploads
    provider: props.station.data.provider,
    name: props.station.data.name,
    slug: props.station.data.slug,
    description: props.station.data.description || '',
    website: props.station.data.website || '',
    country: props.station.data.country || '',
    language: props.station.data.language || '',
    genre: props.station.data.genre || '',
    tags: props.station.data.tags,
    category_id: props.station.data.category_id ?? null,
    status: props.station.data.status,
    visibility: props.station.data.visibility,
    
    stream_url: props.station.data.stream_url,
    api_base_url: props.station.data.api_base_url || '',
    station_identifier: props.station.data.station_identifier || '',
    mount_name: props.station.data.mount_name || '',
    codec: props.station.data.codec || 'mp3',
    bitrate: props.station.data.bitrate || 128,

    logo: null as File | null,
    banner: null as File | null,
    remove_logo: false,
    remove_banner: false,

    supports_metadata: props.station.data.supports_metadata,
    supports_history: props.station.data.supports_history,
    supports_listeners: props.station.data.supports_listeners,
    supports_artwork: props.station.data.supports_artwork,
    supports_requests: props.station.data.supports_requests,

    seo_title: props.station.data.seo_title || '',
    seo_description: props.station.data.seo_description || '',
});

// Image Cropper State
const showCropper = ref(false);
const cropSrc = ref<string | null>(null);
const cropAspect = ref(1);
const activeCropField = ref<'logo' | 'banner'>('logo');

const logoPreview = ref<string | null>(props.station.data.logo_url);
const bannerPreview = ref<string | null>(props.station.data.banner_url);

function handleFileSelect(event: Event, field: 'logo' | 'banner') {
    const input = event.target as HTMLInputElement;

    if (!input.files || input.files.length === 0) {
return;
}

    const file = input.files[0];
    activeCropField.value = field;
    cropAspect.value = field === 'logo' ? 1 : 16 / 9;
    cropSrc.value = URL.createObjectURL(file);
    showCropper.value = true;

    input.value = '';
}

function handleCropComplete(data: { file: File; dataUrl: string }) {
    if (activeCropField.value === 'logo') {
        form.logo = data.file;
        logoPreview.value = data.dataUrl;
        form.remove_logo = false;
    } else {
        form.banner = data.file;
        bannerPreview.value = data.dataUrl;
        form.remove_banner = false;
    }
}

function removeImage(field: 'logo' | 'banner') {
    if (field === 'logo') {
        form.logo = null;
        logoPreview.value = null;
        form.remove_logo = true;
    } else {
        form.banner = null;
        bannerPreview.value = null;
        form.remove_banner = true;
    }
}

// Song Requests
const songs = ref<any[]>([]);
const songsSearch = ref('');
const isLoadingSongs = ref(false);
const filteredSongs = ref<any[]>([]);

async function loadRequestableSongs() {
    isLoadingSongs.value = true;

    try {
        const res = await fetch(radioRequests.url({ id: props.station.data.id }));
        const data = await res.json();
        songs.value = data;
        filterSongs();
    } catch (e) {
        console.error(e);
    } finally {
        isLoadingSongs.value = false;
    }
}

function filterSongs() {
    if (!songsSearch.value) {
        filteredSongs.value = songs.value;

        return;
    }

    const search = songsSearch.value.toLowerCase();
    filteredSongs.value = songs.value.filter(s => 
        (s.title?.toLowerCase().includes(search)) || 
        (s.artist?.toLowerCase().includes(search))
    );
}

watch(songsSearch, () => {
    filterSongs();
});

async function submitRequest(requestId: string) {
    try {
        const res = await fetch(radioSubmitRequest.url({ id: props.station.data.id }), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify({ request_id: requestId }),
        });
        const data = await res.json();

        if (data.success) {
            alert(t('radio.stations.requests.request_success'));
        } else {
            alert(data.error || 'Failed to submit request.');
        }
    } catch {
        alert('Request failed.');
    }
}

// Health logs
const logs = ref<any[]>([]);
const isLoadingLogs = ref(false);

async function loadHealthLogs() {
    isLoadingLogs.value = true;

    try {
        const res = await fetch(radioHealthLogs.url({ id: props.station.data.id }));
        const data = await res.json();
        logs.value = data;
    } catch (e) {
        console.error(e);
    } finally {
        isLoadingLogs.value = false;
    }
}

watch(activeTab, (tab) => {
    if (tab === 'requests') {
        loadRequestableSongs();
    } else if (tab === 'health') {
        loadHealthLogs();
    }
});

function submit() {
    if (rawTagsString.value) {
        form.tags = rawTagsString.value.split(',').map(t => t.trim()).filter(Boolean);
    } else {
        form.tags = [];
    }

    form.post(radioStationsUpdate.url({ id: props.station.data.id }));
}

function triggerHealthCheck() {
    router.post(radioHealth.url({ id: props.station.data.id }), {}, {
        preserveScroll: true,
        onSuccess: () => {
            loadHealthLogs();
        }
    });
}

function triggerMetadataSync() {
    router.post(radioRefresh.url({ id: props.station.data.id }), {}, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="station.data.name + ' - ' + $t('radio.stations.edit')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center gap-4">
            <Link :href="stationsIndexUrl">
                <Button variant="ghost" size="icon">
                    <ArrowLeft class="size-4" />
                </Button>
            </Link>
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ station.data.name }}</h1>
                <p class="text-muted-foreground">{{ $t('radio.stations.edit') }}</p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex border-b border-border overflow-x-auto gap-2">
            <button 
                v-for="tab in ['basic', 'tech', 'features', 'requests', 'seo', 'health']" 
                :key="tab"
                class="px-4 py-2 border-b-2 font-medium text-sm transition-all focus:outline-none whitespace-nowrap capitalize"
                :class="activeTab === tab 
                    ? 'border-primary text-primary font-bold' 
                    : 'border-transparent text-muted-foreground hover:text-foreground'"
                @click="activeTab = tab"
            >
                {{ tab === 'tech' ? 'Technical' : tab === 'seo' ? 'SEO' : tab }}
            </button>
        </div>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Basic Tab -->
                <div v-show="activeTab === 'basic'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>Basic Information</CardTitle>
                            <CardDescription>General identity of the station.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label for="name">{{ $t('radio.stations.name') }}</Label>
                                <Input id="name" v-model="form.name" required />
                                <InputError :message="form.errors.name" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="genre">{{ $t('radio.stations.genre') }}</Label>
                                    <Select v-model="form.genre">
                                        <SelectTrigger class="w-full">
                                            <SelectValue placeholder="Select Genre" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="g in (genres ?? [])"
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
                                    <Label for="category">{{ $t('radio.stations.category') }}</Label>
                                    <Select v-model="form.category_id">
                                        <SelectTrigger class="w-full">
                                            <SelectValue placeholder="Select Category" />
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
                                    <InputError :message="form.errors.category_id" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="country">{{ $t('radio.stations.country') }}</Label>
                                    <Input id="country" v-model="form.country" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="language">{{ $t('radio.stations.language') }}</Label>
                                    <Input id="language" v-model="form.language" />
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label for="website">Website URL</Label>
                                <Input id="website" v-model="form.website" />
                            </div>

                            <div class="space-y-2">
                                <Label for="tags">{{ $t('radio.stations.tags') }}</Label>
                                <Input id="tags" v-model="rawTagsString" />
                            </div>

                            <div class="space-y-2">
                                <Label for="desc">{{ $t('radio.stations.description') }}</Label>
                                <textarea id="desc" v-model="form.description" rows="4" class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Technical Tab -->
                <div v-show="activeTab === 'tech'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>Technical Parameters</CardTitle>
                            <CardDescription>Server coordinates and mount points.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label for="stream-url">{{ $t('radio.stations.stream_url') }}</Label>
                                <Input id="stream-url" v-model="form.stream_url" required />
                                <InputError :message="form.errors.stream_url" />
                            </div>

                            <div class="space-y-2">
                                <Label for="api-base-url">{{ $t('radio.stations.api_base_url') }}</Label>
                                <Input id="api-base-url" v-model="form.api_base_url" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="station-id">Identifier (Shortcode)</Label>
                                    <Input id="station-id" v-model="form.station_identifier" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="mount-name">{{ $t('radio.stations.mount_point') }}</Label>
                                    <Input id="mount-name" v-model="form.mount_name" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="codec">{{ $t('radio.stations.codec') }}</Label>
                                    <Input id="codec" v-model="form.codec" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="bitrate">{{ $t('radio.stations.bitrate') }}</Label>
                                    <Input id="bitrate" type="number" v-model.number="form.bitrate" />
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Features Tab -->
                <div v-show="activeTab === 'features'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>Integrations & Features</CardTitle>
                            <CardDescription>Configure automation switches.</CardDescription>
                        </CardHeader>
                        <CardContent class="divide-y divide-border">
                            <div class="flex items-center justify-between py-4">
                                <div>
                                    <label class="font-semibold text-foreground text-sm">Real-time Metadata Sync</label>
                                    <p class="text-xs text-muted-foreground">Periodically sync nowplaying track details.</p>
                                </div>
                                <Checkbox v-model="form.supports_metadata" />
                            </div>

                            <div class="flex items-center justify-between py-4">
                                <div>
                                    <label class="font-semibold text-foreground text-sm">Artwork Display</label>
                                    <p class="text-xs text-muted-foreground">Fetch and display current track album cover.</p>
                                </div>
                                <Checkbox v-model="form.supports_artwork" />
                            </div>

                            <div class="flex items-center justify-between py-4">
                                <div>
                                    <label class="font-semibold text-foreground text-sm">Listeners Count Graph</label>
                                    <p class="text-xs text-muted-foreground">Gather and store stats about active listeners.</p>
                                </div>
                                <Checkbox v-model="form.supports_listeners" />
                            </div>

                            <div class="flex items-center justify-between py-4">
                                <div>
                                    <label class="font-semibold text-foreground text-sm">Song Requests</label>
                                    <p class="text-xs text-muted-foreground">Enable request features directly from website.</p>
                                </div>
                                <Checkbox v-model="form.supports_requests" />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Song Requests Tab -->
                <div v-show="activeTab === 'requests'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <CardTitle>{{ $t('radio.stations.requests.request_title') }}</CardTitle>
                                <CardDescription>Search and submit song requests for the station.</CardDescription>
                            </div>
                            <Button 
                                type="button" 
                                variant="outline" 
                                size="sm" 
                                class="flex items-center gap-2"
                                @click="loadRequestableSongs"
                            >
                                <RefreshCw class="size-4" :class="{ 'animate-spin': isLoadingSongs }" />
                                <span>Reload</span>
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="relative">
                                <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input 
                                    v-model="songsSearch" 
                                    placeholder="Search song or artist..." 
                                    class="pl-9"
                                />
                            </div>

                            <div v-if="isLoadingSongs" class="flex justify-center py-8">
                                <Loader2 class="size-6 text-primary animate-spin" />
                            </div>

                            <div v-else-if="filteredSongs.length === 0" class="text-center py-8 text-muted-foreground text-sm">
                                {{ $t('radio.stations.requests.no_requests') }}
                            </div>

                            <div v-else class="divide-y divide-border border rounded-lg max-h-96 overflow-y-auto">
                                <div 
                                    v-for="song in filteredSongs" 
                                    :key="song.request_id"
                                    class="flex items-center justify-between p-3 hover:bg-muted/30"
                                >
                                    <div class="flex items-center gap-3">
                                        <div class="size-10 rounded bg-muted flex items-center justify-center border shrink-0">
                                            <Music class="size-4 text-muted-foreground" />
                                        </div>
                                        <div>
                                            <div class="font-semibold text-foreground text-sm">{{ song.title }}</div>
                                            <div class="text-xs text-muted-foreground">{{ song.artist }}</div>
                                        </div>
                                    </div>
                                    <Button 
                                        type="button" 
                                        size="sm" 
                                        class="flex items-center gap-1.5"
                                        @click="submitRequest(song.request_id)"
                                    >
                                        {{ $t('radio.stations.requests.submit') }}
                                    </Button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- SEO Tab -->
                <div v-show="activeTab === 'seo'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader>
                            <CardTitle>SEO Parameters</CardTitle>
                            <CardDescription>Manage search metadata options.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label for="seo-title">{{ $t('radio.stations.seo.title') }}</Label>
                                <Input id="seo-title" v-model="form.seo_title" />
                                <InputError :message="form.errors.seo_title" />
                            </div>

                            <div class="space-y-2">
                                <Label for="seo-desc">{{ $t('radio.stations.seo.description') }}</Label>
                                <textarea id="seo-desc" v-model="form.seo_description" rows="5" class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                                <InputError :message="form.errors.seo_description" />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Health Monitor Tab -->
                <div v-show="activeTab === 'health'" class="space-y-4">
                    <Card class="border-border bg-card">
                        <CardHeader class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <CardTitle>{{ $t('radio.monitoring.title') }}</CardTitle>
                                <CardDescription>Connection stability probe reports.</CardDescription>
                            </div>
                            <div class="flex gap-2">
                                <Button 
                                    type="button" 
                                    variant="outline" 
                                    size="sm" 
                                    class="flex items-center gap-2"
                                    @click="triggerHealthCheck"
                                >
                                    <ShieldAlert class="size-4" />
                                    <span>Run Probe</span>
                                </Button>
                                <Button 
                                    type="button" 
                                    variant="outline" 
                                    size="sm" 
                                    class="flex items-center gap-2"
                                    @click="triggerMetadataSync"
                                >
                                    <RefreshCw class="size-4" />
                                    <span>Force Sync</span>
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <div class="grid grid-cols-3 gap-4">
                                <div class="border rounded-lg p-3 text-center bg-muted/20">
                                    <span class="text-xs text-muted-foreground block uppercase font-semibold">Status</span>
                                    <span class="text-base font-bold capitalize mt-1 inline-block"
                                        :class="{
                                            'text-green-500': station.data.health_status === 'healthy',
                                            'text-yellow-500': station.data.health_status === 'warning',
                                            'text-red-500': station.data.health_status === 'offline',
                                        }"
                                    >
                                        {{ station.data.health_status }}
                                    </span>
                                </div>
                                <div class="border rounded-lg p-3 text-center bg-muted/20">
                                    <span class="text-xs text-muted-foreground block uppercase font-semibold">Last probe</span>
                                    <span class="text-xs font-mono font-medium mt-2 inline-block">
                                        <span v-if="isMounted && station.data.last_health_check">{{ formatDateTime(station.data.last_health_check) }}</span>
                                        <span v-else>{{ station.data.last_health_check ? '...' : 'Never' }}</span>
                                    </span>
                                </div>
                                <div class="border rounded-lg p-3 text-center bg-muted/20">
                                    <span class="text-xs text-muted-foreground block uppercase font-semibold">Last sync</span>
                                    <span class="text-xs font-mono font-medium mt-2 inline-block">
                                        <span v-if="isMounted && station.data.last_metadata_sync">{{ formatDateTime(station.data.last_metadata_sync) }}</span>
                                        <span v-else>{{ station.data.last_metadata_sync ? '...' : 'Never' }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <h4 class="font-semibold text-foreground text-sm">{{ $t('radio.monitoring.history') }}</h4>
                                <div v-if="isLoadingLogs" class="flex justify-center py-6">
                                    <Loader2 class="size-6 text-primary animate-spin" />
                                </div>
                                <div v-else-if="logs.length === 0" class="text-center py-6 text-muted-foreground text-sm">
                                    {{ $t('radio.monitoring.no_logs') }}
                                </div>
                                <div v-else class="overflow-x-auto rounded-lg border">
                                    <table class="w-full text-left text-xs border-collapse">
                                        <thead class="bg-muted border-b text-muted-foreground uppercase font-semibold">
                                            <tr>
                                                <th class="px-4 py-2">{{ $t('radio.monitoring.time') }}</th>
                                                <th class="px-4 py-2">{{ $t('radio.monitoring.health_score') }}</th>
                                                <th class="px-4 py-2">{{ $t('radio.monitoring.stream_status') }}</th>
                                                <th class="px-4 py-2">{{ $t('radio.monitoring.api_status') }}</th>
                                                <th class="px-4 py-2">{{ $t('radio.monitoring.message') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y text-foreground">
                                            <tr v-for="log in logs" :key="log.id">
                                                <td class="px-4 py-2 font-mono whitespace-nowrap">
                                                    <span v-if="isMounted">{{ formatDateTime(log.checked_at) }}</span>
                                                    <span v-else>...</span>
                                                </td>
                                                <td class="px-4 py-2 font-semibold">
                                                    <span 
                                                        class="rounded px-1.5 py-0.5"
                                                        :class="{
                                                            'bg-green-500/10 text-green-500': log.health_score >= 80,
                                                            'bg-yellow-500/10 text-yellow-500': log.health_score < 80 && log.health_score >= 40,
                                                            'bg-red-500/10 text-red-500': log.health_score < 40,
                                                        }"
                                                    >
                                                        {{ log.health_score }}/100
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 font-medium">
                                                    <span :class="log.is_stream_up ? 'text-green-500' : 'text-red-500'">
                                                        {{ log.is_stream_up ? 'Up' : 'Down' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 font-medium">
                                                    <span :class="log.is_api_up ? 'text-green-500' : 'text-red-500'">
                                                        {{ log.is_api_up ? 'Up' : 'Down' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 text-muted-foreground truncate max-w-xs" :title="log.response_message">
                                                    {{ log.response_message || '-' }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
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
                        <CardTitle>Branding & Media</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <!-- Logo Upload -->
                        <div class="space-y-2">
                            <div class="flex items-center gap-1.5">
                                <Label>{{ $t('radio.stations.logo') }}</Label>
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <Info class="size-3.5 text-muted-foreground cursor-help" />
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        {{ $t('radio.stations.logo_hint') }}
                                    </TooltipContent>
                                </Tooltip>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="size-20 rounded-2xl bg-muted border border-border flex items-center justify-center overflow-hidden shrink-0 shadow-inner">
                                    <img v-if="logoPreview" :src="logoPreview" class="size-full object-cover" alt="Logo preview" />
                                    <ImageIcon v-else class="size-6 text-muted-foreground" />
                                </div>
                                <div class="flex-1 space-y-1.5">
                                    <div class="flex gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="relative overflow-hidden cursor-pointer"
                                        >
                                            <Upload class="size-3 mr-1" />
                                            <span>Upload</span>
                                            <input
                                                type="file"
                                                accept="image/*"
                                                class="absolute inset-0 opacity-0 cursor-pointer"
                                                @change="handleFileSelect($event, 'logo')"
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
                                        <Info class="size-3.5 text-muted-foreground cursor-help" />
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        {{ $t('radio.stations.banner_hint') }}
                                    </TooltipContent>
                                </Tooltip>
                            </div>
                            <div class="space-y-3">
                                <div class="w-full aspect-video rounded-lg bg-muted border border-border flex items-center justify-center overflow-hidden shadow-inner">
                                    <img v-if="bannerPreview" :src="bannerPreview" class="w-full h-full object-cover" alt="Banner preview" />
                                    <ImageIcon v-else class="size-8 text-muted-foreground" />
                                </div>
                                <div class="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="relative overflow-hidden cursor-pointer"
                                    >
                                        <Upload class="size-3 mr-1" />
                                        <span>Upload Cover</span>
                                        <input
                                            type="file"
                                            accept="image/*"
                                            class="absolute inset-0 opacity-0 cursor-pointer"
                                            @change="handleFileSelect($event, 'banner')"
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
                        <CardTitle>Publish Settings</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="status">{{ $t('radio.stations.status') }}</Label>
                            <Select v-model="form.status">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="published">Published</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.status" />
                        </div>
                        
                        <div class="space-y-2">
                            <Label for="visibility">{{ $t('radio.stations.visibility') }}</Label>
                            <Select v-model="form.visibility">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="public">Public</SelectItem>
                                    <SelectItem value="private">Private</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.visibility" />
                        </div>

                        <div class="pt-4 border-t border-border flex flex-col gap-2">
                            <Button 
                                type="submit" 
                                class="w-full font-bold bg-primary hover:bg-primary/95 text-primary-foreground flex items-center justify-center gap-1.5 shadow-sm"
                                :disabled="form.processing"
                            >
                                <Check class="size-4" />
                                <span>{{ form.processing ? $t('common.states.saving') : $t('common.actions.save') }}</span>
                            </Button>
                            
                            <Link :href="stationsIndexUrl" class="w-full">
                                <Button type="button" variant="outline" class="w-full">
                                    {{ $t('radio.stations.cancel') }}
                                </Button>
                            </Link>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </form>

        <!-- Reusable Image Cropper Dialog -->
        <ImageCropper
            v-model:open="showCropper"
            :src="cropSrc"
            :aspect-ratio="cropAspect"
            :title="activeCropField === 'logo' ? $t('radio.stations.logo') : $t('radio.stations.banner')"
            :description="activeCropField === 'logo' ? $t('radio.stations.logo_hint') : $t('radio.stations.banner_hint')"
            @crop="handleCropComplete"
        />
    </div>
</template>
