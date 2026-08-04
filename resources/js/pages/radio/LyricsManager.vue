<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Eye,
    FileText,
    FolderUp,
    Loader2,
    Search,
    ShieldCheck,
    Trash2,
    UploadCloud,
    Zap,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import LyricDuplicateModal from './lyrics/components/LyricDuplicateModal.vue';
import LyricScanDialog from './lyrics/components/LyricScanDialog.vue';
import LyricUploadQueuePanel from './lyrics/components/LyricUploadQueuePanel.vue';
import LyricViewDialog from './lyrics/components/LyricViewDialog.vue';

interface LyricFile {
    name: string;
    size: string;
    uploaded_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedFiles {
    data: LyricFile[];
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
    links: PaginationLink[];
}

const props = defineProps<{
    files: PaginatedFiles;
    filters: { search: string | null };
    max_file_uploads?: number;
}>();

const { t } = useI18n();

const searchQuery = ref(props.filters.search || '');
const isDraggingGlobal = ref(false);
const isUploading = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

// Batch uploader state
const BATCH_SIZE = computed(() => {
    const serverLimit = props.max_file_uploads || 20;

    return Math.min(15, Math.max(1, serverLimit - 2));
});
const batchQueue = ref<File[][]>([]);
const maxConcurrent = 3;
const activeCount = ref(0);
const totalFilesCount = ref(0);
const uploadedFilesCount = ref(0);
const failedFilesCount = ref(0);
const skippedFilesCount = ref(0);
const overwritePolicy = ref(true);

// Modal states
const showDuplicateModal = ref(false);
const duplicateFilesList = ref<string[]>([]);
const pendingUploadFiles = ref<File[]>([]);

const showViewModal = ref(false);
const viewingFileName = ref('');

const showScanModal = ref(false);

function openViewModal(filename: string) {
    viewingFileName.value = filename;
    showViewModal.value = true;
}

function runScan() {
    showScanModal.value = true;
}

// Window drag counter
let dragCounter = 0;

function onWindowDragEnter(e: DragEvent): void {
    e.preventDefault();
    dragCounter++;
    isDraggingGlobal.value = true;
}

function onWindowDragOver(e: DragEvent): void {
    e.preventDefault();
}

function onWindowDragLeave(e: DragEvent): void {
    e.preventDefault();
    dragCounter--;

    if (dragCounter <= 0) {
        dragCounter = 0;
        isDraggingGlobal.value = false;
    }
}

async function onWindowDrop(e: DragEvent): Promise<void> {
    e.preventDefault();
    dragCounter = 0;
    isDraggingGlobal.value = false;

    const files = await extractFilesFromDropEvent(e);

    if (files.length > 0) {
        initiateUploadProcess(files);
    }
}

onMounted(() => {
    window.addEventListener('dragenter', onWindowDragEnter);
    window.addEventListener('dragover', onWindowDragOver);
    window.addEventListener('dragleave', onWindowDragLeave);
    window.addEventListener('drop', onWindowDrop);
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (newVal) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        router.get(
            '/admin/radio/plugins/lyrics',
            { search: newVal, page: 1 },
            { preserveState: true, replace: true },
        );
    }, 300);
});

onUnmounted(() => {
    window.removeEventListener('dragenter', onWindowDragEnter);
    window.removeEventListener('dragover', onWindowDragOver);
    window.removeEventListener('dragleave', onWindowDragLeave);
    window.removeEventListener('drop', onWindowDrop);

    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
});

async function extractFilesFromDropEvent(e: DragEvent): Promise<File[]> {
    const extractedFiles: File[] = [];
    const items = e.dataTransfer?.items;

    if (items && items.length > 0) {
        const promises: Promise<void>[] = [];

        for (let i = 0; i < items.length; i++) {
            const item = items[i];
            const entry = item.webkitGetAsEntry
                ? item.webkitGetAsEntry()
                : null;

            if (entry) {
                promises.push(readEntryRecursively(entry, extractedFiles));
            } else {
                const file = item.getAsFile();

                if (file) {
                    extractedFiles.push(file);
                }
            }
        }

        await Promise.all(promises);
    } else if (e.dataTransfer?.files) {
        extractedFiles.push(...Array.from(e.dataTransfer.files));
    }

    return extractedFiles;
}

async function readEntryRecursively(
    entry: any,
    fileList: File[],
): Promise<void> {
    if (entry.isFile) {
        await new Promise<void>((resolve) => {
            entry.file(
                (file: File) => {
                    fileList.push(file);
                    resolve();
                },
                () => resolve(),
            );
        });
    } else if (entry.isDirectory) {
        const dirReader = entry.createReader();
        const readEntries = async (): Promise<void> => {
            const entries: any[] = await new Promise((resolve) => {
                dirReader.readEntries(
                    (results: any[]) => resolve(results || []),
                    () => resolve([]),
                );
            });

            if (entries.length > 0) {
                for (const childEntry of entries) {
                    await readEntryRecursively(childEntry, fileList);
                }

                await readEntries();
            }
        };

        await readEntries();
    }
}

function handleFileSelect(e: Event): void {
    const target = e.target as HTMLInputElement;
    const selectedFiles = target.files;

    if (selectedFiles && selectedFiles.length > 0) {
        initiateUploadProcess(Array.from(selectedFiles));
    }
}

async function initiateUploadProcess(filesList: File[]): Promise<void> {
    if (filesList.length === 0) {
        return;
    }

    const lrcFiles = filesList.filter((f) =>
        f.name.toLowerCase().endsWith('.lrc'),
    );
    const nonLrcCount = filesList.length - lrcFiles.length;

    if (lrcFiles.length === 0) {
        toast.error(t('radio.plugins.lyrics.only_lrc_allowed'));

        return;
    }

    if (nonLrcCount > 0) {
        toast.info(
            t('radio.plugins.lyrics.skipped_non_lrc', { count: nonLrcCount }),
        );
    }

    try {
        isUploading.value = true;
        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';

        const response = await fetch(
            '/admin/radio/plugins/lyrics/check-duplicates',
            {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ files: lrcFiles.map((f) => f.name) }),
            },
        );

        if (response.ok) {
            const data = await response.json();
            const duplicates = data.duplicates || [];

            if (duplicates.length > 0) {
                duplicateFilesList.value = duplicates;
                pendingUploadFiles.value = lrcFiles;
                showDuplicateModal.value = true;
            } else {
                startUploadQueue(lrcFiles, true);
            }
        } else {
            startUploadQueue(lrcFiles, true);
        }
    } catch {
        startUploadQueue(lrcFiles, true);
    }
}

function startUploadQueue(files: File[], overwrite: boolean): void {
    showDuplicateModal.value = false;
    overwritePolicy.value = overwrite;

    totalFilesCount.value = files.length;
    uploadedFilesCount.value = 0;
    failedFilesCount.value = 0;
    skippedFilesCount.value = 0;

    const chunkSize = BATCH_SIZE.value;
    const chunks: File[][] = [];

    for (let i = 0; i < files.length; i += chunkSize) {
        chunks.push(files.slice(i, i + chunkSize));
    }

    batchQueue.value = chunks;
    activeCount.value = 0;

    for (let i = 0; i < maxConcurrent; i++) {
        processNextChunk();
    }
}

async function processNextChunk(): Promise<void> {
    if (batchQueue.value.length === 0) {
        if (activeCount.value === 0) {
            finishBatchUpload();
        }

        return;
    }

    const chunk = batchQueue.value.shift()!;
    activeCount.value++;

    try {
        const formData = new FormData();
        formData.append('overwrite', overwritePolicy.value ? 'true' : 'false');
        chunk.forEach((file) => formData.append('files[]', file));

        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';

        const response = await fetch('/admin/radio/plugins/lyrics/upload', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: formData,
        });

        if (response.ok) {
            const data = await response.json();
            uploadedFilesCount.value += data.uploaded?.length || 0;
            skippedFilesCount.value += data.skipped?.length || 0;
            failedFilesCount.value += data.failed?.length || 0;
        } else {
            failedFilesCount.value += chunk.length;
        }
    } catch {
        failedFilesCount.value += chunk.length;
    } finally {
        activeCount.value--;
        processNextChunk();
    }
}

function finishBatchUpload(): void {
    isUploading.value = false;
    toast.success(
        t('radio.plugins.lyrics.upload_stats', {
            success: uploadedFilesCount.value,
            skipped: skippedFilesCount.value,
            failed: failedFilesCount.value,
        }),
    );

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    router.reload();
}

function cancelUpload(): void {
    batchQueue.value = [];
    showDuplicateModal.value = false;
    isUploading.value = false;
}

const deletingFile = ref<string | null>(null);

function deleteFile(filename: string): void {
    if (!confirm(t('radio.plugins.lyrics.confirm_delete', { filename }))) {
        return;
    }

    deletingFile.value = filename;
    router.delete(
        `/admin/radio/plugins/lyrics/${encodeURIComponent(filename)}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(t('radio.plugins.lyrics.delete_success'));
            },
            onError: () => {
                toast.error(t('radio.plugins.lyrics.delete_error'));
            },
            onFinish: () => {
                deletingFile.value = null;
            },
        },
    );
}

function formatDate(isoString: string): string {
    if (!isoString) {
        return '-';
    }

    try {
        const date = new Date(isoString);

        return date.toLocaleDateString(undefined, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return isoString;
    }
}
</script>

<template>
    <Head :title="$t('radio.plugins.lyrics.title')" />

    <!-- Fullscreen Drop Overlay -->
    <div
        v-if="isDraggingGlobal"
        class="fixed inset-0 z-50 flex flex-col items-center justify-center gap-4 bg-background/90 backdrop-blur-md transition-all duration-300 select-none"
    >
        <div
            class="animate-pulse rounded-full bg-primary/10 p-6 text-primary ring-8 ring-primary/5"
        >
            <FolderUp class="size-16" />
        </div>
        <div class="text-center">
            <h3 class="text-2xl font-bold tracking-tight text-foreground">
                Drop LRC files anywhere to upload
            </h3>
            <p class="mt-1 text-sm text-muted-foreground">
                Files will be processed with high-speed parallel batching
            </p>
        </div>
    </div>

    <div class="space-y-6 p-6">
        <!-- Top Action Bar -->
        <div
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-3">
                <Link
                    href="/admin/radio/plugins"
                    class="flex size-9 items-center justify-center rounded-lg border border-border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                >
                    <ArrowLeft class="size-4" />
                </Link>
                <div>
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        {{ $t('radio.plugins.lyrics.title') }}
                    </h1>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.plugins.lyrics.upload_hint') }}
                    </p>
                </div>
            </div>

            <input
                ref="fileInput"
                type="file"
                multiple
                accept=".lrc"
                class="hidden"
                @change="handleFileSelect"
            />

            <div class="flex items-center gap-2 self-start md:self-auto">
                <Button
                    size="sm"
                    variant="outline"
                    class="h-9 shrink-0 gap-1.5 shadow-xs"
                    @click="runScan"
                >
                    <ShieldCheck class="size-4 text-emerald-500" />
                    {{ $t('radio.plugins.lyrics.scan_lyrics') }}
                </Button>
                <Button
                    size="sm"
                    class="h-9 shrink-0 gap-1.5 shadow-xs"
                    :disabled="isUploading"
                    @click="fileInput?.click()"
                >
                    <Loader2 v-if="isUploading" class="size-4 animate-spin" />
                    <UploadCloud v-else class="size-4" />
                    {{ $t('radio.plugins.lyrics.upload_files') }}
                </Button>
            </div>
        </div>

        <!-- Bulk Upload Progress Panel Component -->
        <LyricUploadQueuePanel
            :is-uploading="isUploading"
            :total-files-count="totalFilesCount"
            :uploaded-files-count="uploadedFilesCount"
            :failed-files-count="failedFilesCount"
            :skipped-files-count="skippedFilesCount"
            @cancel="cancelUpload"
        />

        <!-- Files List Card -->
        <Card class="border-border bg-card shadow-sm">
            <div
                class="flex flex-col gap-3 border-b border-border/50 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="relative w-full max-w-sm">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="searchQuery"
                        type="text"
                        :placeholder="
                            $t('radio.plugins.lyrics.search_placeholder')
                        "
                        class="h-9 pl-9 text-xs"
                    />
                </div>

                <div
                    class="flex items-center gap-2 text-xs text-muted-foreground"
                >
                    <Zap class="size-3.5 text-emerald-500" />
                    <span>
                        {{ $t('radio.plugins.lyrics.total_files') }}:
                        <strong class="text-foreground">{{
                            files.total
                        }}</strong>
                    </span>
                </div>
            </div>

            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead
                            class="border-b border-border bg-muted/40 font-semibold text-muted-foreground select-none"
                        >
                            <tr>
                                <th class="px-4 py-3">
                                    {{
                                        $t(
                                            'radio.plugins.lyrics.table_filename',
                                        )
                                    }}
                                </th>
                                <th class="px-4 py-3">
                                    {{ $t('radio.plugins.lyrics.table_size') }}
                                </th>
                                <th class="px-4 py-3">
                                    {{
                                        $t(
                                            'radio.plugins.lyrics.table_uploaded',
                                        )
                                    }}
                                </th>
                                <th class="px-4 py-3 text-right">
                                    {{
                                        $t('radio.plugins.lyrics.table_actions')
                                    }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/30">
                            <tr
                                v-for="file in files.data"
                                :key="file.name"
                                class="group transition-colors hover:bg-muted/30"
                            >
                                <td
                                    class="px-4 py-3 font-mono font-medium text-foreground"
                                >
                                    <div
                                        class="flex items-center gap-2 truncate"
                                    >
                                        <FileText
                                            class="size-4 shrink-0 text-primary"
                                        />
                                        <span class="truncate">{{
                                            file.name
                                        }}</span>
                                    </div>
                                </td>
                                <td
                                    class="px-4 py-3 font-mono text-muted-foreground"
                                >
                                    {{ file.size }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ formatDate(file.uploaded_at) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            class="h-7 w-7 shrink-0 text-muted-foreground transition-opacity hover:bg-accent hover:text-foreground"
                                            :title="
                                                $t(
                                                    'radio.plugins.lyrics.view_lyric',
                                                )
                                            "
                                            @click="openViewModal(file.name)"
                                        >
                                            <Eye class="size-3.5" />
                                        </Button>
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            class="h-7 w-7 shrink-0 text-destructive transition-opacity hover:bg-destructive/10"
                                            :disabled="
                                                deletingFile === file.name
                                            "
                                            @click="deleteFile(file.name)"
                                        >
                                            <Loader2
                                                v-if="
                                                    deletingFile === file.name
                                                "
                                                class="size-3.5 animate-spin"
                                            />
                                            <Trash2 v-else class="size-3.5" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="files.data.length === 0">
                                <td colspan="4" class="px-4 py-12 text-center">
                                    <div
                                        class="flex flex-col items-center gap-2 text-muted-foreground"
                                    >
                                        <FolderUp
                                            class="size-8 text-muted-foreground/40"
                                        />
                                        <p class="text-sm font-medium">
                                            {{
                                                $t(
                                                    'radio.plugins.lyrics.no_files',
                                                )
                                            }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="files.last_page > 1"
                    class="flex items-center justify-between border-t border-border/50 p-4 text-xs"
                >
                    <span class="text-muted-foreground">
                        Page {{ files.current_page }} of {{ files.last_page }}
                    </span>

                    <div class="flex items-center gap-1">
                        <Component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, idx) in files.links"
                            :key="idx"
                            :href="link.url || '#'"
                            class="flex h-8 min-w-[2rem] items-center justify-center rounded-md border px-2 font-medium transition-colors select-none"
                            :class="{
                                'border-primary bg-primary text-primary-foreground':
                                    link.active,
                                'border-border bg-card text-foreground hover:bg-muted':
                                    !link.active && link.url,
                                'cursor-not-allowed bg-card text-muted-foreground/30 opacity-50':
                                    !link.url,
                            }"
                        >
                            <span v-html="link.label" />
                        </Component>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Sub-components for Modals -->
        <LyricDuplicateModal
            v-model:open="showDuplicateModal"
            :duplicate-files="duplicateFilesList"
            @cancel="cancelUpload"
            @start-queue="startUploadQueue(pendingUploadFiles, $event)"
        />

        <LyricViewDialog
            v-model:open="showViewModal"
            :filename="viewingFileName"
        />

        <LyricScanDialog v-model:open="showScanModal" />
    </div>
</template>
