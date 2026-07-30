import type { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { EditFormState, StationData } from './useStationForm';

export function useStationCropper(
    station: { data: StationData },
    form: ReturnType<typeof useForm<EditFormState>>,
) {
    const { t } = useI18n();

    const logoPreview = ref<string | null>(station.data.logo_url || null);
    const bannerPreview = ref<string | null>(station.data.banner_url || null);
    const coverPreview = ref<string | null>(station.data.cover_url || null);
    const pwaIconPreview = ref<string | null>(
        station.data.settings_json?.pwa_icon_url || null,
    );

    const cropperOpen = ref(false);
    const cropperImageSrc = ref<string>('');
    const cropperTargetField = ref<'logo' | 'banner' | 'cover' | 'pwa_icon'>('logo');

    const cropperAspectRatio = computed(() => {
        if (
            cropperTargetField.value === 'banner' ||
            cropperTargetField.value === 'cover'
        ) {
            return 16 / 9;
        }

        return 1 / 1;
    });

    const cropperOutputWidth = computed(() => {
        if (
            cropperTargetField.value === 'banner' ||
            cropperTargetField.value === 'cover'
        ) {
            return 2660;
        }

        return 1200;
    });

    const cropperOutputHeight = computed(() => {
        if (
            cropperTargetField.value === 'banner' ||
            cropperTargetField.value === 'cover'
        ) {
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
                return t('radio.stations.crop_cover');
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

        cropperOpen.value = false;
    }

    function handleRemoveImage(field: string) {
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

    return {
        logoPreview,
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
        handleFileSelect,
        handleCroppedImage,
        handleRemoveImage,
    };
}
