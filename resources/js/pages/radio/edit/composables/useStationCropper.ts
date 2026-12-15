import type { useForm } from '@inertiajs/vue3';
import { computed, onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { revokeIfBlob } from '@/lib/blobUrl';
import type { EditFormState, StationData } from './useStationForm';

export function useStationCropper(
    station: { data: StationData },
    form: ReturnType<typeof useForm<EditFormState>>,
) {
    const { t } = useI18n();

    const logoPreview = ref<string | null>(station.data.logo_url || null);
    // The logo the M3 studio designs around. Unlike logoPreview it never takes a
    // studio export, so re-opening the studio keeps the original artwork.
    const m3SourceLogo = ref<string | null>(logoPreview.value);
    const bannerPreview = ref<string | null>(station.data.banner_url || null);
    const coverPreview = ref<string | null>(station.data.cover_url || null);
    const pwaIconPreview = ref<string | null>(
        station.data.settings_json?.pwa_icon_url || null,
    );

    const cropperOpen = ref(false);
    const cropperImageSrc = ref<string>('');
    const cropperTargetField = ref<'logo' | 'banner' | 'cover' | 'pwa_icon'>(
        'logo',
    );

    const cropperAspectRatio = computed(() => {
        if (cropperTargetField.value === 'banner') {
            return 16 / 9;
        }

        return 1 / 1;
    });

    const cropperOutputWidth = computed(() => {
        if (cropperTargetField.value === 'banner') {
            return 2660;
        }

        return 1200;
    });

    const cropperOutputHeight = computed(() => {
        if (cropperTargetField.value === 'banner') {
            return 1496;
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
                return t('radio.stations.crop_fallback_artwork');
            case 'pwa_icon':
                return t('radio.stations.crop_pwa_icon');
        }

        return '';
    });

    function handleFileSelect(event: Event, field: string) {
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
            revokeIfBlob(logoPreview.value);
            form.logo = data.file;
            logoPreview.value = data.dataUrl;
            m3SourceLogo.value = data.dataUrl;
        } else if (cropperTargetField.value === 'banner') {
            revokeIfBlob(bannerPreview.value);
            form.banner = data.file;
            bannerPreview.value = data.dataUrl;
        } else if (cropperTargetField.value === 'cover') {
            revokeIfBlob(coverPreview.value);
            form.cover = data.file;
            coverPreview.value = data.dataUrl;
        } else if (cropperTargetField.value === 'pwa_icon') {
            revokeIfBlob(pwaIconPreview.value);
            form.pwa_icon = data.file;
            pwaIconPreview.value = data.dataUrl;
        }

        cropperOpen.value = false;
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
        } else if (field === 'cover') {
            revokeIfBlob(coverPreview.value);
            form.cover = null;
            coverPreview.value = null;
        } else if (field === 'pwa_icon') {
            revokeIfBlob(pwaIconPreview.value);
            form.pwa_icon = null;
            pwaIconPreview.value = null;
        }
    }

    const m3StudioOpen = ref(false);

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

    onUnmounted(() => {
        // Clear preview refs before revoking so nothing can observe a revoked blob.
        const previews = [
            logoPreview,
            bannerPreview,
            coverPreview,
            pwaIconPreview,
        ];

        for (const preview of previews) {
            revokeIfBlob(preview.value);
            preview.value = null;
        }
    });

    return {
        logoPreview,
        m3SourceLogo,
        bannerPreview,
        coverPreview,
        pwaIconPreview,
        cropperOpen,
        cropperImageSrc,
        cropperTargetField,
        cropperAspectRatio,
        cropperOutputWidth,
        cropperOutputHeight,
        cropperTitle,
        m3StudioOpen,
        handleFileSelect,
        handleCroppedImage,
        handleRemoveImage,
        handleM3ApplyBanner,
        handleM3ApplyLogo,
        handleM3ApplyBoth,
        handleM3SyncColor,
    };
}
