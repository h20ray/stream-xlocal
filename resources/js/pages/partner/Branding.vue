<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Palette, Upload } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ColorSafetyBadge from '@/components/ColorSafetyBadge.vue';
import ImageCropper from '@/components/ImageCropper.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update as updateBrandingRoute } from '@/routes/partner/branding';

interface StationProps {
    id: number;
    name: string;
    logo_url: string | null;
    banner_url: string | null;
    cover_url: string | null;
    primary_color: string | null;
    secondary_color: string | null;
    accent_color: string | null;
}

const props = defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();

const form = useForm({
    primary_color: props.station.primary_color || '#7c3aed',
    secondary_color: props.station.secondary_color || '#3b82f6',
    accent_color: props.station.accent_color || '#ec4899',
    logo: null as File | null,
    banner: null as File | null,
    cover: null as File | null,
});

const logoPreview = ref<string | null>(props.station.logo_url);
const bannerPreview = ref<string | null>(props.station.banner_url);
const coverPreview = ref<string | null>(props.station.cover_url);

// Cropper State
const cropperOpen = ref(false);
const cropperImageSrc = ref('');
const cropperTargetField = ref<'logo' | 'banner' | 'cover'>('logo');

const cropperAspectRatio = computed(() => {
    if (cropperTargetField.value === 'banner') {
        return 16 / 9;
    }

    return 1;
});

const cropperOutputWidth = computed(() => {
    if (cropperTargetField.value === 'banner') {
        return 2660; // Spotify Studio high-res header width
    }

    return 1200; // Spotify Studio high-res square width
});

const cropperOutputHeight = computed(() => {
    if (cropperTargetField.value === 'banner') {
        return 1496;
    }

    return 1200;
});

function handleFileChange(
    event: Event,
    type: 'logo' | 'banner' | 'cover',
): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] || null;

    if (file) {
        cropperTargetField.value = type;
        cropperImageSrc.value = URL.createObjectURL(file);
        cropperOpen.value = true;
        target.value = '';
    }
}

function handleCroppedImage(data: { file: File; dataUrl: string }): void {
    const type = cropperTargetField.value;
    form[type] = data.file;

    if (type === 'logo') {
        logoPreview.value = data.dataUrl;
    } else if (type === 'banner') {
        bannerPreview.value = data.dataUrl;
    } else if (type === 'cover') {
        coverPreview.value = data.dataUrl;
    }
}

function submit() {
    form.post(updateBrandingRoute.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('partner.branding.title')" />

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-white">
                {{ t('partner.branding.title') }}
            </h2>
            <p class="text-sm text-white/50">
                {{
                    t('partner.branding.subtitle') ||
                    'Customize your public profile appearance.'
                }}
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="grid gap-6 md:grid-cols-3">
                <!-- Colors Card -->
                <Card
                    class="border-white/5 bg-white/5 text-white backdrop-blur-md md:col-span-1"
                >
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-white">
                            <Palette class="size-5 text-purple-400" />
                            {{ t('partner.branding.colors') || 'Theme Colors' }}
                        </CardTitle>
                        <CardDescription class="text-white/40">
                            {{
                                t('partner.branding.colors_desc') ||
                                'Define primary, secondary, and accent colors for branding.'
                            }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Primary Color -->
                        <div class="space-y-2">
                            <Label for="primary_color" class="text-white/80">
                                {{ t('partner.branding.primary_color') }}
                            </Label>
                            <div class="flex items-center gap-3">
                                <Input
                                    id="primary_color"
                                    type="color"
                                    v-model="form.primary_color"
                                    class="size-10 cursor-pointer rounded-lg border-white/10 bg-white/5 p-1"
                                />
                                <Input
                                    type="text"
                                    v-model="form.primary_color"
                                    class="flex-1 border-white/10 bg-white/5 text-white"
                                    placeholder="#000000"
                                />
                            </div>
                            <ColorSafetyBadge :color="form.primary_color" />
                        </div>

                        <!-- Secondary Color -->
                        <div class="space-y-2">
                            <Label for="secondary_color" class="text-white/80">
                                {{ t('partner.branding.secondary_color') }}
                            </Label>
                            <div class="flex items-center gap-3">
                                <Input
                                    id="secondary_color"
                                    type="color"
                                    v-model="form.secondary_color"
                                    class="size-10 cursor-pointer rounded-lg border-white/10 bg-white/5 p-1"
                                />
                                <Input
                                    type="text"
                                    v-model="form.secondary_color"
                                    class="flex-1 border-white/10 bg-white/5 text-white"
                                    placeholder="#000000"
                                />
                            </div>
                        </div>

                        <!-- Accent Color -->
                        <div class="space-y-2">
                            <Label for="accent_color" class="text-white/80">
                                {{ t('partner.branding.accent_color') }}
                            </Label>
                            <div class="flex items-center gap-3">
                                <Input
                                    id="accent_color"
                                    type="color"
                                    v-model="form.accent_color"
                                    class="size-10 cursor-pointer rounded-lg border-white/10 bg-white/5 p-1"
                                />
                                <Input
                                    type="text"
                                    v-model="form.accent_color"
                                    class="flex-1 border-white/10 bg-white/5 text-white"
                                    placeholder="#000000"
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Media Assets Card -->
                <Card
                    class="border-white/5 bg-white/5 text-white backdrop-blur-md md:col-span-2"
                >
                    <CardHeader>
                        <CardTitle class="text-white">
                            {{ t('partner.branding.media') }}
                        </CardTitle>
                        <CardDescription class="text-white/40">
                            {{
                                t('partner.branding.media_desc') ||
                                'Upload your station logo, banner, and profile cover image.'
                            }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <!-- Logo Upload -->
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-1">
                                <Label class="mb-2 block text-white/80">{{
                                    t('partner.branding.logo')
                                }}</Label>
                                <div
                                    class="relative flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-dashed border-white/20 bg-white/5 transition-colors hover:bg-white/10"
                                >
                                    <img
                                        v-if="logoPreview"
                                        :src="logoPreview"
                                        alt="Logo Preview"
                                        class="size-full object-cover"
                                    />
                                    <Upload
                                        v-else
                                        class="size-8 text-white/20"
                                    />
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="absolute inset-0 cursor-pointer opacity-0"
                                        @change="
                                            (e) => handleFileChange(e, 'logo')
                                        "
                                    />
                                </div>
                            </div>

                            <!-- Cover Image Upload -->
                            <div class="sm:col-span-2">
                                <Label class="mb-2 block text-white/80">{{
                                    t('partner.branding.cover')
                                }}</Label>
                                <div
                                    class="relative flex h-40 items-center justify-center overflow-hidden rounded-xl border border-dashed border-white/20 bg-white/5 transition-colors hover:bg-white/10"
                                >
                                    <img
                                        v-if="coverPreview"
                                        :src="coverPreview"
                                        alt="Cover Preview"
                                        class="size-full object-cover"
                                    />
                                    <Upload
                                        v-else
                                        class="size-8 text-white/20"
                                    />
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="absolute inset-0 cursor-pointer opacity-0"
                                        @change="
                                            (e) => handleFileChange(e, 'cover')
                                        "
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Banner Upload -->
                        <div class="space-y-2">
                            <Label class="block text-white/80">{{
                                t('partner.branding.banner')
                            }}</Label>
                            <div
                                class="relative flex h-32 items-center justify-center overflow-hidden rounded-xl border border-dashed border-white/20 bg-white/5 transition-colors hover:bg-white/10"
                            >
                                <img
                                    v-if="bannerPreview"
                                    :src="bannerPreview"
                                    alt="Banner Preview"
                                    class="size-full object-cover"
                                />
                                <Upload v-else class="size-8 text-white/20" />
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="absolute inset-0 cursor-pointer opacity-0"
                                    @change="
                                        (e) => handleFileChange(e, 'banner')
                                    "
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end gap-3">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-full bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-2.5 font-semibold text-white transition-all hover:from-purple-500 hover:to-blue-500"
                >
                    {{
                        form.processing
                            ? t('partner.branding.saving') || 'Saving...'
                            : t('partner.branding.save')
                    }}
                </Button>
            </div>
        </form>

        <!-- Image Cropper Dialog -->
        <ImageCropper
            v-model:open="cropperOpen"
            :src="cropperImageSrc"
            :aspect-ratio="cropperAspectRatio"
            :output-width="cropperOutputWidth"
            :output-height="cropperOutputHeight"
            mime-type="image/webp"
            :quality="0.92"
            @crop="handleCroppedImage"
        />
    </div>
</template>
