<script setup lang="ts">
import { Head, Link, useForm, useHttp } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    FileText,
    Link as LinkIcon,
    Radio,
    Sliders,
} from '@lucide/vue';
import { computed, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    checkDiscoveryStatus,
    discover as discoverAction,
} from '@/actions/Modules/Radio/Http/Controllers/Admin/StationDiscoveryController';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import ImageCropper from '@/components/ImageCropper.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { revokeIfBlob } from '@/lib/blobUrl';
import AndoruM3ExpressiveStudio from '@/pages/radio/components/AndoruM3ExpressiveStudio.vue';
import {
    index as radioStationsIndex,
    store as radioStationsStore,
} from '@/routes/admin/radio/stations';
import StepBasicInfo from './create/steps/StepBasicInfo.vue';
import StepConnectionUrl from './create/steps/StepConnectionUrl.vue';
import StepProvider from './create/steps/StepProvider.vue';
import StepTechnicalConfig from './create/steps/StepTechnicalConfig.vue';

interface Category {
    id: number;
    name: string;
}

interface Collection {
    id: number;
    name: string;
    description?: string;
}

interface Network {
    id: number;
    name: string;
    slug: string;
}

const props = defineProps<{
    categories?: { data: Category[] };
    genres?: string[];
    collections?: { data: Collection[] };
    networks?: Network[];
    availableProviders?: Record<string, boolean>;
}>();

const categories = computed(() => props.categories?.data ?? []);

const { t } = useI18n();

const stationsIndexUrl = radioStationsIndex.url();
const storeStationUrl = radioStationsStore.url();

const currentStep = ref(1);

const wizardSteps = computed(() => [
    { number: 1, title: t('radio.stations.wizard.step_1'), icon: Radio },
    { number: 2, title: t('radio.stations.wizard.step_2'), icon: LinkIcon },
    { number: 3, title: t('radio.stations.wizard.step_3'), icon: Sliders },
    { number: 4, title: t('radio.stations.wizard.step_4'), icon: FileText },
]);

interface WizardFormState {
    provider: string;
    name: string;
    frequency: string;
    slug: string;
    description: string;
    website: string;
    country: string;
    city: string;
    language: string;
    genre: string;
    tags: string[];
    category_id: string | number;
    status: string;
    visibility: string;
    stream_url: string;
    api_base_url: string;
    station_identifier: string;
    mount_name: string;
    codec: string;
    bitrate: number;
    logo: File | null;
    banner: File | null;
    supports_metadata: boolean;
    supports_history: boolean;
    supports_listeners: boolean;
    supports_artwork: boolean;
    supports_requests: boolean;
    seo_title: string;
    seo_description: string;
    primary_color?: string;
    settings_json: Record<string, any>;
}

// Form
const form = useForm<WizardFormState>({
    provider: 'azuracast',
    name: '',
    frequency: '',
    slug: '',
    description: '',
    website: '',
    country: 'Indonesia',
    city: 'Jakarta',
    language: 'Bahasa Indonesia',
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
    primary_color: '#7c3aed',

    settings_json: {
        artwork_source: 'auto',
        stream_proxy_enabled: true,
    },
});

// Prefill from query parameters — used by the admin inquiry Inbox's
// "Create station" action for station submissions.
if (typeof window !== 'undefined') {
    const params = new URLSearchParams(window.location.search);

    if (params.get('name')) {
        form.name = params.get('name') ?? '';
    }

    if (params.get('stream_url')) {
        form.stream_url = params.get('stream_url') ?? '';
    }
}

const isDiscovering = ref(false);
const discoveryError = ref<string | null>(null);
const rawTagsString = ref('');

const discoverHttp = useHttp({
    url: '',
    provider: '' as string | null,
});

// Image Cropper State
const showCropper = ref(false);
const cropSrc = ref<string | null>(null);
const activeCropField = ref<'logo' | 'banner'>('logo');
const logoPreview = ref<string | null>(null);
// The logo the M3 studio designs around; never replaced by a studio export.
const m3SourceLogo = ref<string | null>(null);
const bannerPreview = ref<string | null>(null);

const cropAspect = computed(() =>
    activeCropField.value === 'logo' ? 1 : 16 / 9,
);
const cropWidth = computed(() =>
    activeCropField.value === 'logo' ? 1200 : 2660,
);
const cropHeight = computed(() =>
    activeCropField.value === 'logo' ? 1200 : 1496,
);

function handleFileSelect(event: Event, field: string) {
    const targetField = field as 'logo' | 'banner';
    const input = event.target as HTMLInputElement;

    if (input.files && input.files[0]) {
        const file = input.files[0];
        activeCropField.value = targetField;
        revokeIfBlob(cropSrc.value);
        cropSrc.value = URL.createObjectURL(file);
        showCropper.value = true;
    }
}

function handleCropComplete(croppedData: { file: File; dataUrl: string }) {
    if (activeCropField.value === 'logo') {
        revokeIfBlob(logoPreview.value);
        form.logo = croppedData.file;
        logoPreview.value = croppedData.dataUrl;
        m3SourceLogo.value = croppedData.dataUrl;
    } else {
        revokeIfBlob(bannerPreview.value);
        form.banner = croppedData.file;
        bannerPreview.value = croppedData.dataUrl;
    }

    showCropper.value = false;
}

function handleRemoveImage(field: string) {
    if (field === 'logo') {
        revokeIfBlob(logoPreview.value);
        form.logo = null;
        logoPreview.value = null;
        m3SourceLogo.value = null;
    } else if (field === 'banner') {
        revokeIfBlob(bannerPreview.value);
        form.banner = null;
        bannerPreview.value = null;
    }
}

watch(showCropper, (isOpen) => {
    if (!isOpen) {
        revokeIfBlob(cropSrc.value);
        cropSrc.value = null;
    }
});

const showM3Studio = ref(false);

function handleM3ApplyBanner(data: { file: File; dataUrl: string }) {
    revokeIfBlob(bannerPreview.value);
    form.banner = data.file;
    bannerPreview.value = data.dataUrl;
}

function handleM3ApplyLogo(data: { file: File; dataUrl: string }) {
    revokeIfBlob(logoPreview.value);
    form.logo = data.file;
    logoPreview.value = data.dataUrl;
}

function handleM3ApplyBoth(data: {
    bannerFile: File;
    bannerDataUrl: string;
    logoFile: File;
    logoDataUrl: string;
}) {
    handleM3ApplyBanner({
        file: data.bannerFile,
        dataUrl: data.bannerDataUrl,
    });
    handleM3ApplyLogo({ file: data.logoFile, dataUrl: data.logoDataUrl });
}

function handleM3SyncColor(colorHex: string) {
    form.primary_color = colorHex;

    if (form.settings_json) {
        form.settings_json.pwa_theme_color = colorHex;
    }
}

async function startDiscovery() {
    if (!form.stream_url || isDiscovering.value) {
        return;
    }

    isDiscovering.value = true;
    discoveryError.value = null;

    try {
        // Step 1: POST to start discovery (returns a token)
        discoverHttp.url = form.stream_url;
        discoverHttp.provider = form.provider || null;

        const startResponse = (await discoverHttp.submit(discoverAction())) as {
            token: string;
            status: string;
        };

        const token = startResponse.token;

        // Step 2: Poll discovery status (runs sync, so usually ready immediately)
        const statusResponse = await fetch(checkDiscoveryStatus.url(token));
        const data = await statusResponse.json();

        if (data.status === 'success' && data.result) {
            const result = data.result;

            if (result.provider) {
                form.provider = result.provider;
            }

            // Auto-fill basic info
            if (result.name && !form.name) {
                form.name = result.name;
            }

            if (result.genre && !form.genre) {
                form.genre = result.genre;
            }

            if (result.description && !form.description) {
                form.description = result.description;
            }

            if (result.website && !form.website) {
                form.website = result.website;
            }

            // Auto-fill technical config
            if (result.stream_url) {
                form.stream_url = result.stream_url;
            }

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

            // Auto-fill feature flags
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

            currentStep.value = 3;
        } else {
            discoveryError.value =
                data.error || t('radio.stations.wizard.auto_discovery_failed');
        }
    } catch (e: any) {
        discoveryError.value =
            e.message || t('radio.stations.wizard.auto_discovery_failed');
    } finally {
        isDiscovering.value = false;
    }
}

function nextStep() {
    if (currentStep.value === 2 && form.stream_url) {
        startDiscovery();
    } else {
        currentStep.value++;
    }
}

function prevStep() {
    if (currentStep.value > 1) {
        currentStep.value--;
    }
}

function submit() {
    const rawArray = rawTagsString.value
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
    form.tags = rawArray;

    form.post(storeStationUrl, {
        preserveScroll: true,
    });
}

onUnmounted(() => {
    // Clear refs before revoking so nothing can observe a revoked blob.
    const urls = [cropSrc.value, logoPreview.value, bannerPreview.value];

    for (const url of urls) {
        revokeIfBlob(url);
    }

    cropSrc.value = null;
    logoPreview.value = null;
    m3SourceLogo.value = null;
    bannerPreview.value = null;
});
</script>

<template>
    <Head :title="$t('radio.stations.wizard.title')" />

    <div class="space-y-6 p-6">
        <!-- Header -->
        <div class="flex items-center gap-3">
            <Button variant="outline" size="icon" as-child>
                <Link :href="stationsIndexUrl">
                    <ArrowLeft class="size-4" />
                    <span class="sr-only">{{ $t('common.actions.back') }}</span>
                </Link>
            </Button>
            <AdminPageHeader
                class="flex-1"
                :title="$t('radio.stations.wizard.title')"
                :description="$t('radio.stations.wizard.subtitle')"
            />
        </div>

        <!-- Wizard Stepper Indicator -->
        <div class="flex w-full items-start justify-between px-4 py-1">
            <template v-for="(step, index) in wizardSteps" :key="step.number">
                <!-- Step Item -->
                <div
                    role="button"
                    :tabindex="step.number <= currentStep ? 0 : -1"
                    class="group z-10 flex cursor-pointer flex-col items-center gap-2 select-none focus:outline-hidden"
                    @click="
                        step.number < currentStep
                            ? (currentStep = step.number)
                            : null
                    "
                    @keydown.enter="
                        step.number < currentStep
                            ? (currentStep = step.number)
                            : null
                    "
                    @keydown.space.prevent="
                        step.number < currentStep
                            ? (currentStep = step.number)
                            : null
                    "
                >
                    <div
                        class="flex size-10 items-center justify-center rounded-full border-2 text-xs font-semibold transition-all duration-200"
                        :class="{
                            'scale-105 border-primary bg-primary text-primary-foreground shadow-md ring-4 ring-primary/20':
                                currentStep === step.number,
                            'border-primary bg-primary text-primary-foreground shadow-xs hover:bg-primary/90':
                                currentStep > step.number,
                            'border-border bg-card text-muted-foreground group-hover:border-muted-foreground/40':
                                currentStep < step.number,
                        }"
                    >
                        <Check
                            v-if="currentStep > step.number"
                            class="size-4 stroke-[3]"
                        />
                        <component v-else :is="step.icon" class="size-4" />
                    </div>
                    <span
                        class="max-w-[110px] text-center text-xs transition-colors"
                        :class="{
                            'font-bold text-primary':
                                currentStep === step.number,
                            'font-medium text-foreground':
                                currentStep > step.number,
                            'text-muted-foreground': currentStep < step.number,
                        }"
                    >
                        {{ step.title }}
                    </span>
                </div>

                <!-- Connecting Line Segment (between steps) -->
                <div
                    v-if="index < wizardSteps.length - 1"
                    class="mx-2 mt-5 h-0.5 flex-1 transition-colors duration-300"
                    :class="
                        currentStep > step.number
                            ? 'bg-primary'
                            : 'bg-border/60'
                    "
                ></div>
            </template>
        </div>

        <!-- Step content -->
        <Card class="border-border bg-card shadow-md">
            <CardContent class="p-6">
                <StepProvider
                    v-if="currentStep === 1"
                    :form="form"
                    :available-providers="availableProviders"
                />

                <StepConnectionUrl
                    v-if="currentStep === 2"
                    :form="form"
                    :is-discovering="isDiscovering"
                    :discovery-error="discoveryError"
                    @start-discovery="startDiscovery"
                    @go-to-step="currentStep = $event"
                />

                <StepTechnicalConfig v-if="currentStep === 3" :form="form" />

                <StepBasicInfo
                    v-if="currentStep === 4"
                    :form="form"
                    :categories="categories"
                    :genres="genres"
                    :raw-tags-string="rawTagsString"
                    :logo-preview="logoPreview"
                    :banner-preview="bannerPreview"
                    @update:raw-tags-string="rawTagsString = $event"
                    @file-select="handleFileSelect"
                    @remove-image="handleRemoveImage"
                    @open-m3-studio="showM3Studio = true"
                />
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
            :output-width="cropWidth"
            :output-height="cropHeight"
            mime-type="image/webp"
            :quality="0.92"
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

        <!-- andoruM3 Expressive Studio Dialog -->
        <AndoruM3ExpressiveStudio
            v-model:open="showM3Studio"
            :initial-image="m3SourceLogo"
            :initial-seed-color="form.primary_color"
            :station-name="form.name"
            @apply-banner="handleM3ApplyBanner"
            @apply-logo="handleM3ApplyLogo"
            @apply-both="handleM3ApplyBoth"
            @sync-color="handleM3SyncColor"
        />
    </div>
</template>
