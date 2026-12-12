<script setup lang="ts">
import { Camera, Upload } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { buttonVariants } from '@/components/ui/button';
import { cn } from '@/lib/utils';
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
                    ? 'border-primary bg-primary/5'
                    : 'border-border bg-muted/40'
            "
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="onDrop"
        >
            <p class="text-xl font-semibold">
                {{ $t('news_admin.media.drop_here') }}
            </p>
            <p class="text-base text-muted-foreground">
                {{ $t('news_admin.media.or') }}
            </p>
            <div class="flex flex-wrap justify-center gap-3">
                <label
                    :class="
                        cn(
                            buttonVariants({ size: 'xl' }),
                            'h-12 cursor-pointer focus-within:ring-[3px] focus-within:ring-ring/50',
                        )
                    "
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
                    :class="
                        cn(
                            buttonVariants({ variant: 'outline', size: 'xl' }),
                            'h-12 cursor-pointer focus-within:ring-[3px] focus-within:ring-ring/50 md:hidden',
                        )
                    "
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
            <p class="text-sm text-muted-foreground">
                {{ $t('news_admin.media.max_size', { size: maxUploadMb }) }}
            </p>
        </div>

        <ul v-if="statuses.length" class="space-y-2" aria-live="polite">
            <li
                v-for="status in statuses"
                :key="status.key"
                class="rounded-md border px-3 py-2 text-sm"
                :class="{
                    'bg-card text-muted-foreground':
                        status.state === 'uploading',
                    'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400':
                        status.state === 'done',
                    'border-destructive/40 bg-destructive/10 text-destructive':
                        status.state === 'failed',
                }"
            >
                {{ status.message }}
            </li>
        </ul>
    </div>
</template>
