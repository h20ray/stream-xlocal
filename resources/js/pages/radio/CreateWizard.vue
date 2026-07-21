<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    Globe,
    Image as ImageIcon,
    Info,
    Loader2,
    Radio as RadioIcon,
    Server,
    Wifi,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import ImageCropper from '@/components/ImageCropper.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { status as radioDiscoverStatus } from '@/routes/admin/radio/discover';
import {
    index as radioStationsIndex,
    store as radioStationsStore,
} from '@/routes/admin/radio/stations';

interface Category {
    id: number;
    name: string;
}

const props = defineProps<{
    categories?: { data: Category[] };
    genres?: string[];
}>();

const categories = computed(() => props.categories?.data ?? []);

const { t } = useI18n();

const discoverUrl = '/admin/radio/discover';
const stationsIndexUrl = radioStationsIndex.url();
const storeStationUrl = radioStationsStore.url();

const currentStep = ref(1);

// Form
const form = useForm({
    provider: 'azuracast',
    name: '',
    slug: '',
    description: '',
    website: '',
    country: '',
    city: '',
    language: '',
    genre: '',
    tags: [] as string[],
    category_id: '' as string | number,
    status: 'draft',
    visibility: 'public',

    stream_url: '',
    api_base_url: '',
    station_identifier: '',
    mount_name: '',
    codec: 'mp3',
    bitrate: 128,

    logo: null as File | null,
    banner: null as File | null,

    supports_metadata: true,
    supports_history: true,
    supports_listeners: true,
    supports_artwork: true,
    supports_requests: false,

    seo_title: '',
    seo_description: '',

    settings_json: {
        artwork_source: 'auto',
    },
});

// Auto-discovery state
const isDiscovering = ref(false);
const discoveryError = ref<string | null>(null);
const wasDiscovered = ref(false);
const rawTagsString = ref('');
let discoveryPollInterval: ReturnType<typeof setInterval> | null = null;

// Cropper state
const showCropper = ref(false);
const cropSrc = ref<string | null>(null);
const cropAspect = ref(1);
const activeCropField = ref<'logo' | 'banner'>('logo');

const logoPreview = ref<string | null>(null);
const bannerPreview = ref<string | null>(null);

// Watch for provider change to toggle default feature supports
watch(
    () => form.provider,
    (newProvider) => {
        if (newProvider === 'manual') {
            form.supports_metadata = false;
            form.supports_history = false;
            form.supports_listeners = false;
            form.supports_requests = false;
        } else if (newProvider === 'icecast' || newProvider === 'shoutcast') {
            form.supports_metadata = true;
            form.supports_history = false;
            form.supports_listeners = false;
            form.supports_requests = false;
        } else {
            form.supports_metadata = true;
            form.supports_history = true;
            form.supports_listeners = true;
            form.supports_requests = true;
        }
    },
);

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

    // Reset input value so same file can be selected again
    input.value = '';
}

function handleCropComplete(data: { file: File; dataUrl: string }) {
    if (activeCropField.value === 'logo') {
        form.logo = data.file;
        logoPreview.value = data.dataUrl;
    } else {
        form.banner = data.file;
        bannerPreview.value = data.dataUrl;
    }
}

// Background discovery poller
async function startDiscovery() {
    if (!form.stream_url) {
        return;
    }

    isDiscovering.value = true;
    discoveryError.value = null;

    try {
        const response = await fetch(discoverUrl, {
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
            throw new Error(t('radio.stations.discovery_failed'));
        }

        const data = await response.json();
        pollDiscoveryStatus(data.token);
    } catch (e: any) {
        isDiscovering.value = false;
        discoveryError.value = e.message;
    }
}

function pollDiscoveryStatus(token: string) {
    discoveryPollInterval = setInterval(async () => {
        try {
            const res = await fetch(radioDiscoverStatus.url({ token }));
            const data = await res.json();

            if (data.status === 'success') {
                clearInterval(discoveryPollInterval!);
                discoveryPollInterval = null;
                isDiscovering.value = false;

                const result = data.result;
                form.api_base_url = result.api_base_url || form.api_base_url;
                form.station_identifier =
                    result.station_identifier || form.station_identifier;
                form.mount_name = result.mount_name || form.mount_name;
                form.codec = result.codec || form.codec;
                form.bitrate = result.bitrate || form.bitrate;
                form.name = result.name || form.name;
                form.genre = result.genre || form.genre;

                form.supports_metadata =
                    result.supports_metadata ?? form.supports_metadata;
                form.supports_history =
                    result.supports_history ?? form.supports_history;
                form.supports_listeners =
                    result.supports_listeners ?? form.supports_listeners;
                form.supports_artwork =
                    result.supports_artwork ?? form.supports_artwork;
                form.supports_requests =
                    result.supports_requests ?? form.supports_requests;

                wasDiscovered.value = true;
                currentStep.value = 3;
            } else if (data.status === 'failed') {
                clearInterval(discoveryPollInterval!);
                discoveryPollInterval = null;
                isDiscovering.value = false;
                discoveryError.value =
                    data.error || t('radio.stations.discovery_failed');
            }
        } catch {
            clearInterval(discoveryPollInterval!);
            discoveryPollInterval = null;
            isDiscovering.value = false;
            discoveryError.value = t('radio.stations.discovery_failed');
        }
    }, 2000);
}

onBeforeUnmount(() => {
    if (discoveryPollInterval) {
        clearInterval(discoveryPollInterval);
        discoveryPollInterval = null;
    }
});

function nextStep() {
    if (currentStep.value === 2 && form.provider !== 'manual') {
        startDiscovery();
    } else {
        currentStep.value++;
    }
}

function prevStep() {
    currentStep.value--;
}

function submit() {
    if (rawTagsString.value) {
        form.tags = rawTagsString.value
            .split(',')
            .map((t) => t.trim())
            .filter(Boolean);
    }

    form.post(storeStationUrl);
}
</script>

<template>
    <Head :title="$t('radio.stations.create')" />

    <div class="mx-auto max-w-4xl space-y-8 p-6">
        <div class="flex items-center gap-4">
            <Link :href="stationsIndexUrl">
                <Button variant="ghost" size="icon">
                    <ArrowLeft class="size-4" />
                </Button>
            </Link>
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.stations.create') }}
                </h1>
                <p class="text-muted-foreground">
                    {{ $t('radio.stations.wizard.subtitle') }}
                </p>
            </div>
        </div>

        <!-- Wizard Progress Bar -->
        <div
            class="relative mx-auto flex w-full max-w-2xl items-center justify-between px-4"
        >
            <div
                class="absolute top-1/2 right-0 left-0 -z-10 h-0.5 -translate-y-1/2 bg-muted"
            ></div>
            <div
                class="absolute top-1/2 left-0 -z-10 h-0.5 -translate-y-1/2 bg-primary transition-all duration-300"
                :style="{ width: ((currentStep - 1) / 3) * 100 + '%' }"
            ></div>

            <div
                v-for="step in 4"
                :key="step"
                class="flex size-10 cursor-default items-center justify-center rounded-full border text-sm font-semibold transition-all duration-300"
                :class="{
                    'scale-110 border-primary bg-primary text-primary-foreground shadow-md':
                        currentStep === step,
                    'border-primary bg-background text-primary':
                        currentStep > step,
                    'border-muted bg-background text-muted-foreground':
                        currentStep < step,
                }"
            >
                <Check v-if="currentStep > step" class="size-4" />
                <span v-else>{{ step }}</span>
            </div>
        </div>

        <!-- Step content -->
        <Card class="border-border bg-card shadow-md">
            <CardContent class="p-6">
                <!-- Step 1: Select Provider -->
                <div v-if="currentStep === 1" class="space-y-6">
                    <div class="space-y-2 text-center">
                        <h2 class="text-xl font-semibold">
                            {{ $t('radio.stations.wizard.step_1') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('radio.stations.wizard.step_1_desc') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 pt-4 md:grid-cols-2">
                        <!-- AzuraCast -->
                        <div
                            class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                            :class="
                                form.provider === 'azuracast'
                                    ? 'border-primary bg-primary/5 shadow-sm'
                                    : 'border-border bg-card'
                            "
                            @click="form.provider = 'azuracast'"
                        >
                            <div
                                class="flex size-12 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <RadioIcon class="size-6" />
                            </div>
                            <div class="text-center">
                                <h3 class="text-lg font-bold text-foreground">
                                    {{
                                        $t(
                                            'radio.stations.wizard.azura_cast_name',
                                        )
                                    }}
                                </h3>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.stations.wizard.azura_cast_desc',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>

                        <!-- Icecast -->
                        <div
                            class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                            :class="
                                form.provider === 'icecast'
                                    ? 'border-primary bg-primary/5 shadow-sm'
                                    : 'border-border bg-card'
                            "
                            @click="form.provider = 'icecast'"
                        >
                            <div
                                class="flex size-12 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-500"
                            >
                                <Server class="size-6" />
                            </div>
                            <div class="text-center">
                                <h3 class="text-lg font-bold text-foreground">
                                    {{
                                        $t('radio.stations.wizard.icecast_name')
                                    }}
                                </h3>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{
                                        $t('radio.stations.wizard.icecast_desc')
                                    }}
                                </p>
                            </div>
                        </div>

                        <!-- Shoutcast -->
                        <div
                            class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                            :class="
                                form.provider === 'shoutcast'
                                    ? 'border-primary bg-primary/5 shadow-sm'
                                    : 'border-border bg-card'
                            "
                            @click="form.provider = 'shoutcast'"
                        >
                            <div
                                class="flex size-12 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-500"
                            >
                                <Wifi class="size-6" />
                            </div>
                            <div class="text-center">
                                <h3 class="text-lg font-bold text-foreground">
                                    {{
                                        $t(
                                            'radio.stations.wizard.shoutcast_name',
                                        )
                                    }}
                                </h3>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.stations.wizard.shoutcast_desc',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>

                        <!-- Manual -->
                        <div
                            class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                            :class="
                                form.provider === 'manual'
                                    ? 'border-primary bg-primary/5 shadow-sm'
                                    : 'border-border bg-card'
                            "
                            @click="form.provider = 'manual'"
                        >
                            <div
                                class="flex size-12 items-center justify-center rounded-lg bg-amber-500/10 text-amber-500"
                            >
                                <Globe class="size-6" />
                            </div>
                            <div class="text-center">
                                <h3 class="text-lg font-bold text-foreground">
                                    {{
                                        $t('radio.stations.wizard.manual_name')
                                    }}
                                </h3>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{
                                        $t('radio.stations.wizard.manual_desc')
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Connection URL -->
                <div v-if="currentStep === 2" class="space-y-6">
                    <div class="space-y-2 text-center">
                        <h2 class="text-xl font-semibold">
                            {{ $t('radio.stations.wizard.step_2') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('radio.stations.wizard.step_2_desc') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 pt-4 md:grid-cols-2">
                        <!-- Left column: inputs -->
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <Label for="stream-url">{{
                                    $t('radio.stations.stream_url')
                                }}</Label>
                                <Input
                                    id="stream-url"
                                    v-model="form.stream_url"
                                    :placeholder="
                                        $t(
                                            'radio.stations.wizard.stream_url_placeholder',
                                        )
                                    "
                                    required
                                    @blur="startDiscovery"
                                />
                                <p class="text-xs text-muted-foreground">
                                    {{ $t('radio.stations.url_hint') }}
                                </p>
                            </div>

                            <!-- AzuraCast-specific API settings -->
                            <div
                                v-if="form.provider === 'azuracast'"
                                class="space-y-4 rounded-lg border border-border bg-muted/20 p-4"
                            >
                                <h4
                                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                                >
                                    {{
                                        $t(
                                            'radio.stations.wizard.optional_api_settings',
                                        )
                                    }}
                                </h4>
                                <div class="space-y-2">
                                    <Label for="api-base-url">{{
                                        $t('radio.stations.api_base_url')
                                    }}</Label>
                                    <Input
                                        id="api-base-url"
                                        v-model="form.api_base_url"
                                        :placeholder="
                                            $t(
                                                'radio.stations.wizard.api_base_url_placeholder',
                                            )
                                        "
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="station-id">{{
                                        $t(
                                            'radio.stations.wizard.station_shortcode',
                                        )
                                    }}</Label>
                                    <Input
                                        id="station-id"
                                        v-model="form.station_identifier"
                                        :placeholder="
                                            $t(
                                                'radio.stations.wizard.station_shortcode_placeholder',
                                            )
                                        "
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Right column: status / helpers -->
                        <div class="flex flex-col justify-center">
                            <div
                                v-if="isDiscovering"
                                class="flex h-full min-h-[200px] flex-col items-center justify-center gap-3 rounded-lg border border-dashed border-border bg-muted/30 py-8"
                            >
                                <Loader2
                                    class="size-8 animate-spin text-primary"
                                />
                                <span class="text-sm font-semibold">{{
                                    $t('radio.stations.discovering')
                                }}</span>
                                <span
                                    class="px-4 text-center text-xs text-muted-foreground"
                                    >{{
                                        $t(
                                            'radio.stations.wizard.probing_message',
                                        )
                                    }}</span
                                >
                            </div>

                            <div
                                v-else-if="discoveryError"
                                class="flex h-full min-h-[200px] items-start gap-3 rounded-lg border border-red-500/20 bg-red-500/10 p-5 text-sm text-red-500"
                            >
                                <Info class="mt-0.5 size-5 shrink-0" />
                                <div class="flex-1">
                                    <h4 class="text-base font-bold">
                                        {{
                                            $t(
                                                'radio.stations.wizard.auto_discovery_failed',
                                            )
                                        }}
                                    </h4>
                                    <p
                                        class="mt-2 text-xs leading-relaxed opacity-90"
                                    >
                                        {{ discoveryError }}
                                    </p>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="mt-4 bg-background font-medium text-foreground hover:bg-muted"
                                        @click="currentStep = 3"
                                    >
                                        {{
                                            $t(
                                                'radio.stations.wizard.configure_manually',
                                            )
                                        }}
                                    </Button>
                                </div>
                            </div>

                            <div
                                v-else
                                class="flex h-full min-h-[200px] flex-col justify-center gap-2 rounded-lg border border-border bg-muted/20 p-5 text-sm"
                            >
                                <h4
                                    class="flex items-center gap-2 font-semibold text-foreground"
                                >
                                    <RadioIcon class="size-4 text-primary" />
                                    {{
                                        $t(
                                            'radio.stations.wizard.connectivity_validation',
                                        )
                                    }}
                                </h4>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    {{
                                        $t(
                                            'radio.stations.wizard.connectivity_desc',
                                        )
                                    }}
                                </p>
                                <p
                                    v-if="form.provider === 'azuracast'"
                                    class="text-xs leading-relaxed text-muted-foreground"
                                >
                                    {{
                                        $t(
                                            'radio.stations.wizard.connectivity_azuracast_desc',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Discovery Results & Feature Flags -->
                <div v-if="currentStep === 3" class="space-y-6">
                    <div class="space-y-2 text-center">
                        <h2 class="text-xl font-semibold">
                            {{ $t('radio.stations.wizard.step_3') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('radio.stations.wizard.step_3_desc') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 pt-4 md:grid-cols-2">
                        <!-- Discovered details -->
                        <div class="space-y-4">
                            <h3
                                class="border-b pb-2 font-semibold text-foreground"
                            >
                                {{
                                    $t('radio.stations.wizard.technical_config')
                                }}
                            </h3>

                            <div class="space-y-2">
                                <Label for="api-base-url-3">{{
                                    $t('radio.stations.api_base_url')
                                }}</Label>
                                <Input
                                    id="api-base-url-3"
                                    v-model="form.api_base_url"
                                    :placeholder="
                                        $t(
                                            'radio.stations.wizard.api_base_url_placeholder',
                                        )
                                    "
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="station-id-3">{{
                                        $t(
                                            'radio.stations.wizard.station_shortcode',
                                        )
                                    }}</Label>
                                    <Input
                                        id="station-id-3"
                                        v-model="form.station_identifier"
                                        :placeholder="
                                            $t(
                                                'radio.stations.wizard.station_shortcode_placeholder',
                                            )
                                        "
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="mount-name">{{
                                        $t('radio.stations.mount_point')
                                    }}</Label>
                                    <Input
                                        id="mount-name"
                                        v-model="form.mount_name"
                                        :placeholder="
                                            $t(
                                                'radio.stations.wizard.mount_point_placeholder',
                                            )
                                        "
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="codec">{{
                                        $t('radio.stations.codec')
                                    }}</Label>
                                    <Input
                                        id="codec"
                                        v-model="form.codec"
                                        :placeholder="
                                            $t(
                                                'radio.stations.wizard.codec_placeholder',
                                            )
                                        "
                                    />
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
                        </div>

                        <!-- Feature switches -->
                        <div
                            class="space-y-4 rounded-lg border border-border bg-muted/20 p-4"
                        >
                            <h3
                                class="border-b pb-2 font-semibold text-foreground"
                            >
                                {{
                                    $t(
                                        'radio.stations.wizard.integrations_features',
                                    )
                                }}
                            </h3>

                            <div
                                class="flex items-center justify-between border-b border-border/40 py-2"
                            >
                                <div>
                                    <label class="text-sm font-medium">{{
                                        $t('radio.stations.realtime_metadata')
                                    }}</label>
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

                            <div
                                v-if="form.provider === 'azuracast'"
                                class="flex items-center justify-between border-b border-border/40 py-2"
                            >
                                <div>
                                    <label class="text-sm font-medium">{{
                                        $t('radio.stations.history_tracking')
                                    }}</label>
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

                            <div
                                class="flex items-center justify-between border-b border-border/40 py-2"
                            >
                                <div>
                                    <label class="text-sm font-medium">{{
                                        $t(
                                            'radio.stations.wizard.artwork_display',
                                        )
                                    }}</label>
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.wizard.artwork_display_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox v-model="form.supports_artwork" />
                            </div>

                            <div
                                v-if="form.provider === 'azuracast'"
                                class="flex items-center justify-between border-b border-border/40 py-2"
                            >
                                <div>
                                    <label class="text-sm font-medium">{{
                                        $t(
                                            'radio.stations.listeners_count_sync',
                                        )
                                    }}</label>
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

                            <div
                                v-if="form.provider === 'azuracast'"
                                class="flex items-center justify-between border-b border-border/40 py-2"
                            >
                                <div>
                                    <label class="text-sm font-medium">{{
                                        $t('radio.stations.song_requests')
                                    }}</label>
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            $t(
                                                'radio.stations.wizard.song_requests_desc',
                                            )
                                        }}
                                    </p>
                                </div>
                                <Checkbox v-model="form.supports_requests" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Basic Info & Uploads -->
                <div v-if="currentStep === 4" class="space-y-6">
                    <div class="space-y-2 text-center">
                        <h2 class="text-xl font-semibold">
                            {{ $t('radio.stations.wizard.step_4') }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('radio.stations.wizard.step_4_desc') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 pt-4 md:grid-cols-2">
                        <div class="space-y-4">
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
                                                    $t('radio.stations.genre')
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
                                                        'radio.stations.category',
                                                    )
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="cat in categories"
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
                                        :placeholder="
                                            $t(
                                                'radio.stations.country_placeholder',
                                            )
                                        "
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="city">{{
                                        $t('radio.stations.city')
                                    }}</Label>
                                    <Input
                                        id="city"
                                        v-model="form.city"
                                        :placeholder="
                                            $t(
                                                'radio.stations.city_placeholder',
                                            )
                                        "
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="language">{{
                                        $t('radio.stations.language')
                                    }}</Label>
                                    <Input
                                        id="language"
                                        v-model="form.language"
                                        :placeholder="
                                            $t(
                                                'radio.stations.language_placeholder',
                                            )
                                        "
                                    />
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label for="website">{{
                                    $t('radio.stations.website')
                                }}</Label>
                                <Input
                                    id="website"
                                    v-model="form.website"
                                    :placeholder="
                                        $t('radio.stations.website_placeholder')
                                    "
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="tags">{{
                                    $t('radio.stations.tags')
                                }}</Label>
                                <Input
                                    id="tags"
                                    v-model="rawTagsString"
                                    :placeholder="
                                        $t('radio.stations.tags_placeholder')
                                    "
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="desc">{{
                                    $t('radio.stations.description')
                                }}</Label>
                                <textarea
                                    id="desc"
                                    v-model="form.description"
                                    rows="3"
                                    class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Logo and cover banner uploads with cropping -->
                        <div class="space-y-6">
                            <!-- Logo upload -->
                            <div class="space-y-2">
                                <div class="flex items-center gap-1.5">
                                    <Label>{{
                                        $t('radio.stations.logo')
                                    }}</Label>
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
                                        class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-border bg-muted shadow-inner"
                                    >
                                        <img
                                            v-if="logoPreview"
                                            :src="logoPreview"
                                            class="size-full object-cover"
                                            :alt="$t('radio.stations.logo')"
                                        />
                                        <ImageIcon
                                            v-else
                                            class="size-6 text-muted-foreground"
                                        />
                                    </div>
                                    <div class="flex-1 space-y-1.5">
                                        <Input
                                            type="file"
                                            accept="image/*"
                                            class="cursor-pointer"
                                            @change="
                                                handleFileSelect($event, 'logo')
                                            "
                                        />
                                        <InputError
                                            :message="form.errors.logo"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Banner upload -->
                            <div class="space-y-2">
                                <div class="flex items-center gap-1.5">
                                    <Label>{{
                                        $t('radio.stations.banner')
                                    }}</Label>
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Info
                                                class="size-3.5 cursor-help text-muted-foreground"
                                            />
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            {{
                                                $t('radio.stations.banner_hint')
                                            }}
                                        </TooltipContent>
                                    </Tooltip>
                                </div>
                                <div class="flex flex-col gap-3">
                                    <div
                                        class="flex aspect-video w-full items-center justify-center overflow-hidden rounded-lg border border-dashed border-border bg-muted shadow-inner"
                                    >
                                        <img
                                            v-if="bannerPreview"
                                            :src="bannerPreview"
                                            class="h-full w-full object-cover"
                                            :alt="$t('radio.stations.banner')"
                                        />
                                        <ImageIcon
                                            v-else
                                            class="size-8 text-muted-foreground"
                                        />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Input
                                            type="file"
                                            accept="image/*"
                                            class="cursor-pointer"
                                            @change="
                                                handleFileSelect(
                                                    $event,
                                                    'banner',
                                                )
                                            "
                                        />
                                        <InputError
                                            :message="form.errors.banner"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Meta / Status -->
                            <div
                                class="grid grid-cols-2 gap-4 rounded-lg border border-border bg-muted/20 p-4"
                            >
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
                                                $t('radio.stations.public')
                                            }}</SelectItem>
                                            <SelectItem value="private">{{
                                                $t('radio.stations.private')
                                            }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Footer Navigation buttons -->
        <div class="flex items-center justify-between">
            <Button
                v-if="currentStep > 1"
                type="button"
                variant="outline"
                class="flex items-center gap-2"
                @click="prevStep"
            >
                <ArrowLeft class="size-4" />
                <span>{{ $t('radio.stations.back') }}</span>
            </Button>
            <div v-else></div>

            <Button
                v-if="currentStep < 4"
                type="button"
                class="flex items-center gap-2"
                :disabled="currentStep === 2 && !form.stream_url"
                @click="nextStep"
            >
                <span>{{
                    currentStep === 2 && form.provider !== 'manual'
                        ? $t('radio.stations.discover')
                        : $t('radio.stations.continue')
                }}</span>
                <ArrowRight class="size-4" />
            </Button>

            <Button
                v-else
                type="button"
                class="flex items-center gap-2 bg-primary font-semibold text-primary-foreground hover:bg-primary/95"
                :disabled="form.processing"
                @click="submit"
            >
                <span>{{
                    form.processing
                        ? $t('common.states.saving')
                        : $t('radio.stations.create')
                }}</span>
                <Check class="size-4" />
            </Button>
        </div>

        <!-- Image Cropper Dialog -->
        <ImageCropper
            v-model:open="showCropper"
            :src="cropSrc"
            :aspect-ratio="cropAspect"
            :title="
                activeCropField === 'logo'
                    ? $t('radio.stations.logo')
                    : $t('radio.stations.banner')
            "
            :description="
                activeCropField === 'logo'
                    ? $t('radio.stations.logo_hint')
                    : $t('radio.stations.banner_hint')
            "
            @crop="handleCropComplete"
        />
    </div>
</template>
