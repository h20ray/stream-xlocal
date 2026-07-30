<script setup lang="ts">
import type Cropper from 'cropperjs';
import { nextTick, onUnmounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = withDefaults(
    defineProps<{
        src: string | null;
        aspectRatio?: number;
        outputSize?: number;
        outputWidth?: number;
        outputHeight?: number;
        mimeType?: string;
        quality?: number;
        title?: string;
        description?: string;
    }>(),
    {
        aspectRatio: 1,
        outputSize: 1400,
        mimeType: 'image/webp',
        quality: 0.92,
    },
);

const open = defineModel<boolean>('open', { default: false });

const emit = defineEmits<{
    crop: [data: { file: File; dataUrl: string }];
}>();

const imageRef = ref<HTMLImageElement>();
let cropper: Cropper | null = null;
const initToken = ref(0);

async function initCropper() {
    await nextTick();

    if (!imageRef.value) {
        return;
    }

    // Destroy previous instance if any
    destroyCropper();

    const token = ++initToken.value;

    const { default: CropperClass } = await import('cropperjs');

    // If the dialog was closed while the dynamic import was in flight,
    // abort — the cropper has already been destroyed by the watch.
    if (token !== initToken.value) {
        return;
    }

    cropper = new CropperClass(imageRef.value, {
        aspectRatio: props.aspectRatio,
        viewMode: 1,
        autoCropArea: 1,
        guides: true,
    });

    // Explicitly enforce aspect ratio
    cropper.setAspectRatio(props.aspectRatio);
    cropper.crop();
}

function destroyCropper() {
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }
}

function applyCrop() {
    if (!cropper) {
        return;
    }

    const width =
        props.outputWidth ||
        (props.aspectRatio && props.aspectRatio > 1
            ? Math.round(props.outputSize * props.aspectRatio)
            : props.outputSize);

    const height =
        props.outputHeight ||
        (props.aspectRatio
            ? Math.round(width / props.aspectRatio)
            : props.outputSize);

    const canvas = cropper.getCroppedCanvas({
        width,
        height,
        imageSmoothingEnabled: true,
        imageSmoothingQuality: 'high',
    });

    if (!canvas) {
        return;
    }

    const format = props.mimeType || 'image/webp';
    const ext =
        format === 'image/webp'
            ? 'webp'
            : format === 'image/jpeg'
              ? 'jpg'
              : 'png';
    const quality = props.quality || 0.92;

    canvas.toBlob(
        (blob) => {
            if (!blob) {
                return;
            }

            const file = new File([blob], `cropped.${ext}`, { type: format });
            const dataUrl = canvas.toDataURL(format, quality);

            emit('crop', { file, dataUrl });
            open.value = false;
        },
        format,
        quality,
    );
}

function cancel() {
    open.value = false;
}

// Clean up cropper when dialog closes or component unmounts
watch(open, (isOpen) => {
    if (!isOpen) {
        destroyCropper();
    }
});

onUnmounted(() => {
    destroyCropper();

    // Clean up any blob URLs created externally
    if (props.src?.startsWith('blob:')) {
        URL.revokeObjectURL(props.src);
    }
});
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    title || $t('settings.general.crop_title')
                }}</DialogTitle>
                <DialogDescription>
                    {{ description || $t('settings.general.crop_description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="overflow-hidden rounded-md bg-muted">
                <img
                    v-if="src"
                    ref="imageRef"
                    :src="src"
                    class="max-w-full"
                    :alt="title || $t('settings.general.crop_title')"
                    @load="initCropper"
                />
                <div
                    v-else
                    class="flex items-center justify-center py-20 text-muted-foreground"
                >
                    {{ $t('settings.general.crop_no_image') }}
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" @click="cancel">
                    {{ $t('common.actions.cancel') }}
                </Button>
                <Button @click="applyCrop">
                    {{ $t('settings.general.crop_apply') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<style>
@import 'cropperjs/dist/cropper.css';
</style>
