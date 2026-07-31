<script setup lang="ts">
import ImageCropper from '@/components/ImageCropper.vue';

defineProps<{
    open: boolean;
    imageSrc: string;
    aspectRatio: number;
    outputWidth: number;
    outputHeight: number;
    title: string;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'crop', data: { file: File; dataUrl: string }): void;
}>();
</script>

<template>
    <ImageCropper
        v-if="open"
        :open="open"
        :src="imageSrc"
        :aspect-ratio="aspectRatio"
        :output-width="outputWidth"
        :output-height="outputHeight"
        :title="title"
        @update:open="emit('update:open', $event)"
        @crop="emit('crop', $event)"
    />
</template>
