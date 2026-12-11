<script setup lang="ts">
import { Camera, Upload } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MediaItem } from './useMediaLibrary';

const props = defineProps<{
    upload: (file: File) => Promise<MediaItem>;
    maxUploadMb: number;
}>();

const emit = defineEmits<{
    uploaded: [item: MediaItem];
}>();

const { t } = useI18n();

type UploadStatus = {
    key: string;
    name: string;
    state: 'uploading' | 'done' | 'failed';
    message: string;
};

const statuses = ref<UploadStatus[]>([]);
const isDragging = ref(false);

async function handleFiles(files: FileList | File[] | null): Promise<void> {
    if (!files) {
        return;
    }

    for (const file of Array.from(files)) {
        const status: UploadStatus = {
            key: `${file.name}-${Date.now()}-${Math.random()}`,
            name: file.name,
            state: 'uploading',
            message: t('news_admin.media.uploading', { name: file.name }),
        };
        statuses.value = [status, ...statuses.value].slice(0, 8);

        if (file.size > props.maxUploadMb * 1024 * 1024) {
            updateStatus(
                status.key,
                'failed',
                t('news_admin.media.too_large', {
                    name: file.name,
                    size: props.maxUploadMb,
                }),
            );
            continue;
        }

        try {
            const item = await props.upload(file);
            updateStatus(
                status.key,
                'done',
                t('news_admin.media.uploaded', { name: file.name }),
            );
            emit('uploaded', item);
        } catch (error) {
            updateStatus(
                status.key,
                'failed',
                t('news_admin.media.upload_failed', {
                    name: file.name,
                    message: error instanceof Error ? error.message : '',
                }),
            );
        }
    }
}

function updateStatus(
    key: string,
    state: UploadStatus['state'],
    message: string,
): void {
    statuses.value = statuses.value.map((status) =>
        status.key === key ? { ...status, state, message } : status,
    );
}

function onInputChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    void handleFiles(input.files);
    input.value = '';
}

function onDrop(event: DragEvent): void {
    isDragging.value = false;
    void handleFiles(event.dataTransfer?.files ?? null);
}
</script>

<template>
    <div class="space-y-4">
        <div
            class="flex flex-col items-center justify-center gap-4 rounded-lg border-2 border-dashed px-4 py-10 text-center"
            :class="
                isDragging
                    ? 'border-blue-500 bg-blue-50'
                    : 'border-gray-300 bg-gray-50'
            "
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="onDrop"
        >
            <p class="text-xl font-semibold text-gray-800">
                {{ $t('news_admin.media.drop_here') }}
            </p>
            <p class="text-gray-600">{{ $t('news_admin.media.or') }}</p>
            <div class="flex flex-wrap justify-center gap-3">
                <label
                    class="inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-md border border-blue-600 bg-white px-5 text-base font-semibold text-blue-700 hover:bg-blue-50"
                >
                    <Upload class="size-5" />
                    {{ $t('news_admin.media.select_files') }}
                    <input
                        type="file"
                        accept="image/*"
                        multiple
                        class="sr-only"
                        @change="onInputChange"
                    />
                </label>
                <label
                    class="inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-md border border-gray-400 bg-white px-5 text-base font-semibold text-gray-800 hover:bg-gray-100 md:hidden"
                >
                    <Camera class="size-5" />
                    {{ $t('news_admin.media.camera') }}
                    <input
                        type="file"
                        accept="image/*"
                        capture="environment"
                        class="sr-only"
                        @change="onInputChange"
                    />
                </label>
            </div>
            <p class="text-sm text-gray-600">
                {{ $t('news_admin.media.max_size', { size: maxUploadMb }) }}
            </p>
        </div>

        <ul v-if="statuses.length" class="space-y-2" aria-live="polite">
            <li
                v-for="status in statuses"
                :key="status.key"
                class="rounded-md border px-3 py-2 text-sm"
                :class="{
                    'border-gray-300 bg-white text-gray-700':
                        status.state === 'uploading',
                    'border-green-300 bg-green-50 text-green-800':
                        status.state === 'done',
                    'border-red-300 bg-red-50 text-red-800':
                        status.state === 'failed',
                }"
            >
                {{ status.message }}
            </li>
        </ul>
    </div>
</template>
