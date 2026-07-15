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
    Radio as RadioIcon
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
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
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { status as radioDiscoverStatus } from '@/routes/admin/radio/discover';
import { index as radioStationsIndex, store as radioStationsStore } from '@/routes/admin/radio/stations';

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
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify({ url: form.stream_url }),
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
                form.api_base_url = result.api_base_url || '';
                form.station_identifier = result.station_identifier || '';
                form.mount_name = result.mount_name || '';
                form.codec = result.codec || 'mp3';
                form.bitrate = result.bitrate || 128;
                form.name = result.name || form.name;
                form.genre = result.genre || form.genre;

                form.supports_metadata = result.supports_metadata ?? form.supports_metadata;
                form.supports_history = result.supports_history ?? form.supports_history;
                form.supports_listeners = result.supports_listeners ?? form.supports_listeners;
                form.supports_artwork = result.supports_artwork ?? form.supports_artwork;
                form.supports_requests = result.supports_requests ?? form.supports_requests;

                wasDiscovered.value = true;
                currentStep.value = 3;
            } else if (data.status === 'failed') {
                clearInterval(discoveryPollInterval!);
                discoveryPollInterval = null;
                isDiscovering.value = false;
                discoveryError.value = data.error || t('radio.stations.discovery_failed');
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
    if (currentStep.value === 2) {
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
        form.tags = rawTagsString.value.split(',').map(t => t.trim()).filter(Boolean);
    }

    form.post(storeStationUrl);
}
</script>

<template>
    <Head :title="$t('radio.stations.create')" />

    <div class="max-w-3xl mx-auto p-6 space-y-8">
        <div class="flex items-center gap-4">
            <Link :href="stationsIndexUrl">
                <Button variant="ghost" size="icon">
                    <ArrowLeft class="size-4" />
                </Button>
            </Link>
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">{{ $t('radio.stations.create') }}</h1>
                <p class="text-muted-foreground">Add a new station using step-by-step assistant.</p>
            </div>
        </div>

        <!-- Wizard Progress Bar -->
        <div class="relative flex items-center justify-between w-full">
            <div class="absolute top-1/2 left-0 right-0 h-0.5 bg-muted -translate-y-1/2 -z-10"></div>
            <div 
                class="absolute top-1/2 left-0 h-0.5 bg-primary -translate-y-1/2 -z-10 transition-all duration-300"
                :style="{ width: ((currentStep - 1) / 3 * 100) + '%' }"
            ></div>

            <div 
                v-for="step in 4" 
                :key="step"
                class="size-10 rounded-full border flex items-center justify-center font-semibold text-sm transition-all duration-300"
                :class="{
                    'bg-primary border-primary text-primary-foreground shadow-md scale-110': currentStep === step,
                    'bg-background border-primary text-primary': currentStep > step,
                    'bg-background border-muted text-muted-foreground': currentStep < step,
                }"
            >
                <Check v-if="currentStep > step" class="size-4" />
                <span v-else>{{ step }}</span>
            </div>
        </div>

        <!-- Step content -->
        <Card class="border-border bg-card shadow-sm">
            <CardContent class="p-6">
                <!-- Step 1: Select Provider -->
                <div v-if="currentStep === 1" class="space-y-6">
                    <div class="text-center space-y-2">
                        <h2 class="text-xl font-semibold">{{ $t('radio.stations.wizard.step_1') }}</h2>
                        <p class="text-muted-foreground text-sm">Select the backend streaming provider for this radio station.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4">
                        <div 
                            class="border-2 rounded-xl p-5 flex flex-col items-center gap-4 cursor-pointer transition-all hover:border-primary/50"
                            :class="form.provider === 'azuracast' ? 'border-primary bg-primary/5' : 'border-border bg-card'"
                            @click="form.provider = 'azuracast'"
                        >
                            <div class="size-12 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                                <RadioIcon class="size-6" />
                            </div>
                            <div class="text-center">
                                <h3 class="font-bold text-lg text-foreground">AzuraCast</h3>
                                <p class="text-xs text-muted-foreground mt-1">Full API integration, metadata syncing, listeners monitoring, and request features.</p>
                            </div>
                        </div>

                        <div 
                            class="border border-border opacity-50 rounded-xl p-5 flex flex-col items-center gap-4 cursor-not-allowed bg-muted/20"
                        >
                            <div class="size-12 rounded-lg bg-muted text-muted-foreground flex items-center justify-center">
                                <Globe class="size-6" />
                            </div>
                            <div class="text-center">
                                <h3 class="font-bold text-lg text-muted-foreground">Icecast / Shoutcast</h3>
                                <p class="text-xs text-muted-foreground mt-1">Direct stream metadata parsing. (Coming soon in Phase 2)</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Station URL -->
                <div v-if="currentStep === 2" class="space-y-6">
                    <div class="text-center space-y-2">
                        <h2 class="text-xl font-semibold">{{ $t('radio.stations.wizard.step_2') }}</h2>
                        <p class="text-muted-foreground text-sm">Enter the listen stream URL of the station. We will attempt to discover configuration endpoints.</p>
                    </div>

                    <div class="space-y-4 pt-4">
                        <div class="space-y-2">
                            <Label for="stream-url">{{ $t('radio.stations.stream_url') }}</Label>
                            <Input 
                                id="stream-url" 
                                v-model="form.stream_url" 
                                placeholder="https://example.com/radio/8000/stream.mp3" 
                                required
                            />
                            <p class="text-xs text-muted-foreground">{{ $t('radio.stations.url_hint') }}</p>
                        </div>

                        <div v-if="isDiscovering" class="flex flex-col items-center justify-center py-6 gap-3 bg-muted/30 rounded-lg">
                            <Loader2 class="size-8 text-primary animate-spin" />
                            <span class="text-sm font-semibold">{{ $t('radio.stations.discovering') }}</span>
                            <span class="text-xs text-muted-foreground">Probing stream server and discovering API endpoints...</span>
                        </div>

                        <div v-if="discoveryError" class="p-4 bg-red-500/10 border border-red-500/20 text-red-500 rounded-lg text-sm flex gap-2">
                            <Info class="size-5 shrink-0" />
                            <div class="flex-1">
                                <h4 class="font-bold">Auto-discovery failed</h4>
                                <p class="mt-1 text-xs opacity-90">{{ discoveryError }}</p>
                                <Button 
                                    type="button" 
                                    variant="outline" 
                                    size="sm" 
                                    class="mt-3 text-foreground hover:bg-muted"
                                    @click="currentStep = 3"
                                >
                                    Configure Manually
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Discovery Results & Feature Flags -->
                <div v-if="currentStep === 3" class="space-y-6">
                    <div class="text-center space-y-2">
                        <h2 class="text-xl font-semibold">{{ $t('radio.stations.wizard.step_3') }}</h2>
                        <p class="text-muted-foreground text-sm">Review detected endpoints and toggle optional features.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4">
                        <!-- Discovered details -->
                        <div class="space-y-4">
                            <h3 class="font-semibold border-b pb-2 text-foreground">Technical Config</h3>

                            <div class="space-y-2">
                                <Label for="api-base-url">{{ $t('radio.stations.api_base_url') }}</Label>
                                <Input id="api-base-url" v-model="form.api_base_url" placeholder="https://demo.azuracast.com" :disabled="wasDiscovered" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="station-id">Identifier (Shortcode)</Label>
                                    <Input id="station-id" v-model="form.station_identifier" placeholder="radio_station" :disabled="wasDiscovered" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="mount-name">{{ $t('radio.stations.mount_point') }}</Label>
                                    <Input id="mount-name" v-model="form.mount_name" placeholder="/radio.mp3" :disabled="wasDiscovered" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label for="codec">{{ $t('radio.stations.codec') }}</Label>
                                    <Input id="codec" v-model="form.codec" placeholder="mp3" :disabled="wasDiscovered" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="bitrate">{{ $t('radio.stations.bitrate') }}</Label>
                                    <Input id="bitrate" type="number" v-model.number="form.bitrate" :disabled="wasDiscovered" />
                                </div>
                            </div>
                        </div>

                        <!-- Feature switches -->
                        <div class="space-y-4 bg-muted/20 p-4 rounded-lg border border-border">
                            <h3 class="font-semibold border-b pb-2 text-foreground">Integrations & Features</h3>

                            <div class="flex items-center justify-between py-2 border-b border-border/40">
                                <div>
                                    <label class="font-medium text-sm">Real-time Metadata Sync</label>
                                    <p class="text-xs text-muted-foreground">Periodically sync nowplaying track details.</p>
                                </div>
                                <Checkbox v-model="form.supports_metadata" :disabled="wasDiscovered" />
                            </div>

                            <div class="flex items-center justify-between py-2 border-b border-border/40">
                                <div>
                                    <label class="font-medium text-sm">Song History</label>
                                    <p class="text-xs text-muted-foreground">Keep and display recently played songs.</p>
                                </div>
                                <Checkbox v-model="form.supports_history" :disabled="wasDiscovered" />
                            </div>

                            <div class="flex items-center justify-between py-2 border-b border-border/40">
                                <div>
                                    <label class="font-medium text-sm">Artwork Display</label>
                                    <p class="text-xs text-muted-foreground">Fetch and display current track album cover.</p>
                                </div>
                                <Checkbox v-model="form.supports_artwork" :disabled="wasDiscovered" />
                            </div>

                            <div class="flex items-center justify-between py-2 border-b border-border/40">
                                <div>
                                    <label class="font-medium text-sm">Listeners Count Graph</label>
                                    <p class="text-xs text-muted-foreground">Gather and store stats about active listeners.</p>
                                </div>
                                <Checkbox v-model="form.supports_listeners" :disabled="wasDiscovered" />
                            </div>

                            <div class="flex items-center justify-between py-2 border-b border-border/40">
                                <div>
                                    <label class="font-medium text-sm">Song Requests</label>
                                    <p class="text-xs text-muted-foreground">Enable request features directly from website.</p>
                                </div>
                                <Checkbox v-model="form.supports_requests" :disabled="wasDiscovered" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Basic Info & Uploads -->
                <div v-if="currentStep === 4" class="space-y-6">
                    <div class="text-center space-y-2">
                        <h2 class="text-xl font-semibold">{{ $t('radio.stations.wizard.step_4') }}</h2>
                        <p class="text-muted-foreground text-sm">Add station details, branding logos, and cover banner assets.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4">
                        <div class="space-y-4">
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
                                                v-for="cat in categories"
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
                                    <Input id="country" v-model="form.country" placeholder="e.g. Indonesia" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="language">{{ $t('radio.stations.language') }}</Label>
                                    <Input id="language" v-model="form.language" placeholder="e.g. Indonesian" />
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label for="website">Website URL</Label>
                                <Input id="website" v-model="form.website" placeholder="https://example.com" />
                            </div>

                            <div class="space-y-2">
                                <Label for="tags">{{ $t('radio.stations.tags') }}</Label>
                                <Input id="tags" v-model="rawTagsString" placeholder="pop, top40, hits" />
                            </div>

                            <div class="space-y-2">
                                <Label for="desc">{{ $t('radio.stations.description') }}</Label>
                                <textarea id="desc" v-model="form.description" rows="3" class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                            </div>
                        </div>

                        <!-- Logo and cover banner uploads with cropping -->
                        <div class="space-y-6">
                            <!-- Logo upload -->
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
                                    <div class="size-20 rounded-2xl bg-muted border border-dashed border-border flex items-center justify-center overflow-hidden shrink-0 shadow-inner">
                                        <img v-if="logoPreview" :src="logoPreview" class="size-full object-cover" alt="Logo preview" />
                                        <ImageIcon v-else class="size-6 text-muted-foreground" />
                                    </div>
                                    <div class="flex-1 space-y-1.5">
                                        <Input
                                            type="file"
                                            accept="image/*"
                                            class="cursor-pointer"
                                            @change="handleFileSelect($event, 'logo')"
                                        />
                                        <InputError :message="form.errors.logo" />
                                    </div>
                                </div>
                            </div>

                            <!-- Banner upload -->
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
                                <div class="flex flex-col gap-3">
                                    <div class="w-full aspect-video rounded-lg bg-muted border border-dashed border-border flex items-center justify-center overflow-hidden shadow-inner">
                                        <img v-if="bannerPreview" :src="bannerPreview" class="w-full h-full object-cover" alt="Banner preview" />
                                        <ImageIcon v-else class="size-8 text-muted-foreground" />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Input
                                            type="file"
                                            accept="image/*"
                                            class="cursor-pointer"
                                            @change="handleFileSelect($event, 'banner')"
                                        />
                                        <InputError :message="form.errors.banner" />
                                    </div>
                                </div>
                            </div>

                            <!-- Meta / Status -->
                            <div class="grid grid-cols-2 gap-4 bg-muted/20 p-4 rounded-lg border border-border">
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
                <span>Back</span>
            </Button>
            <div v-else></div>

            <Button 
                v-if="currentStep < 4" 
                type="button" 
                class="flex items-center gap-2"
                :disabled="currentStep === 2 && !form.stream_url"
                @click="nextStep"
            >
                <span>{{ currentStep === 2 ? $t('radio.stations.discover') : $t('radio.stations.continue') }}</span>
                <ArrowRight class="size-4" />
            </Button>

            <Button 
                v-else 
                type="button" 
                class="flex items-center gap-2 bg-primary hover:bg-primary/95 text-primary-foreground font-semibold"
                :disabled="form.processing"
                @click="submit"
            >
                <span>{{ form.processing ? $t('common.states.saving') : $t('radio.stations.create') }}</span>
                <Check class="size-4" />
            </Button>
        </div>

        <!-- Image Cropper Dialog -->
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
