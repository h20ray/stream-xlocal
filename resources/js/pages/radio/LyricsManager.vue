<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    FileText,
    FolderUp,
    Loader2,
    Search,
    Trash2,
    UploadCloud,
    Zap,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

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

// Queue-based batch uploader states
const BATCH_SIZE = computed(() => {
    const serverLimit = props.max_file_uploads || 20;

    // Keep batch size under PHP max_file_uploads limit (max 15) to prevent payload truncation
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

// Duplicate check modal states
const showDuplicateModal = ref(false);
const duplicateFilesList = ref<string[]>([]);
const pendingUploadFiles = ref<File[]>([]);

// Global window drag counter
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

// Watch search query with debounce
let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (newVal) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        router.get(
            '/admin/radio/plugins/lyrics',
            { search: newVal, page: 1 },
            {
                preserveState: true,
                replace: true,
            },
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

/**
 * Recursively extract files from DragEvent including nested directory traversal
 */
async function extractFilesFromDropEvent(e: DragEvent): Promise<File[]> {
    const extractedFiles: File[] = [];
    const items = e.dataTransfer?.items;

    if (items && items.length > 0) {
        const promises: Promise<void>[] = [];

        for (let i = 0; i < items.length; i++) {
            const item = items[i];
            const entry = item.webkitGetAsEntry ? item.webkitGetAsEntry() : null;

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

async function readEntryRecursively(entry: any, fileList: File[]): Promise<void> {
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

const uploadProgressPercentage = computed(() => {
    if (totalFilesCount.value === 0) {
        return 0;
    }

    const completed =
        uploadedFilesCount.value +
        failedFilesCount.value +
        skippedFilesCount.value;

    return Math.round((completed / totalFilesCount.value) * 100);
});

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

    // Filter only .lrc files
    const lrcFiles = filesList.filter((f) => f.name.toLowerCase().endsWith('.lrc'));
    const nonLrcCount = filesList.length - lrcFiles.length;

    if (lrcFiles.length === 0) {
        toast.error(t('radio.plugins.lyrics.only_lrc_allowed'));

        return;
    }

    if (nonLrcCount > 0) {
        toast.info(t('radio.plugins.lyrics.skipped_non_lrc', { count: nonLrcCount }));
    }

    try {
        isUploading.value = true;
        // High-speed duplicate check for large file lists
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

    // Split files into chunks of BATCH_SIZE for maximum throughput without hitting PHP max_file_uploads
    const chunkSize = BATCH_SIZE.value;
    const chunks: File[][] = [];

    for (let i = 0; i < files.length; i += chunkSize) {
        chunks.push(files.slice(i, i + chunkSize));
    }

    batchQueue.value = chunks;
    processBatchQueue();
}

function cancelUpload(): void {
    showDuplicateModal.value = false;
    isUploading.value = false;
    pendingUploadFiles.value = [];
    duplicateFilesList.value = [];
}

function processBatchQueue(): void {
    if (batchQueue.value.length === 0 && activeCount.value === 0) {
        // Complete! Reload list from server
        isUploading.value = false;
        router.reload({
            preserveUrl: true,
            onSuccess: () => {
                if (fileInput.value) {
                    fileInput.value.value = '';
                }
            },
        });

        return;
    }

    while (activeCount.value < maxConcurrent && batchQueue.value.length > 0) {
        const batch = batchQueue.value.shift();

        if (!batch) {
            break;
        }

        activeCount.value++;
        uploadBatchDirectly(batch);
    }
}

async function uploadBatchDirectly(batch: File[]): Promise<void> {
    const formData = new FormData();

    for (const file of batch) {
        formData.append('files[]', file);
    }

    formData.append('overwrite', overwritePolicy.value ? 'true' : 'false');

    try {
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
            const uploaded = data.uploaded || 0;
            const skipped = data.skipped || 0;
            const failed = data.failed || 0;
            const processedTotal = uploaded + skipped + failed;

            uploadedFilesCount.value += uploaded;
            skippedFilesCount.value += skipped;

            // Account for any files dropped at PHP level (e.g. max_file_uploads limit)
            const missingFiles = Math.max(0, batch.length - processedTotal);
            failedFilesCount.value += (failed + missingFiles);
        } else {
            failedFilesCount.value += batch.length;
        }
    } catch {
        failedFilesCount.value += batch.length;
    } finally {
        activeCount.value--;
        processBatchQueue();
    }
}

const deletingFile = ref<string | null>(null);

function deleteFile(filename: string): void {
    if (confirm(t('radio.plugins.lyrics.confirm_delete', { filename }))) {
        deletingFile.value = filename;
        router.delete(
            `/admin/radio/plugins/lyrics/${encodeURIComponent(filename)}`,
            {
                preserveUrl: true,
                onFinish: () => {
                    deletingFile.value = null;
                },
            },
        );
    }
}

function formatDate(isoString: string): string {
    try {
        const d = new Date(isoString);

        if (isNaN(d.getTime())) {
            return isoString;
        }

        const year = d.getFullYear();
        const monthNames = [
            'Jan',
            'Feb',
            'Mar',
            'Apr',
            'May',
            'Jun',
            'Jul',
            'Aug',
            'Sep',
            'Oct',
            'Nov',
            'Dec',
        ];
        const month = monthNames[d.getMonth()];
        const day = String(d.getDate()).padStart(2, '0');
        const hours = String(d.getHours()).padStart(2, '0');
        const minutes = String(d.getMinutes()).padStart(2, '0');

        return `${day} ${month} ${year}, ${hours}:${minutes}`;
    } catch {
        return isoString;
    }
}
</script>

<template>
    <Head :title="$t('radio.plugins.lyrics.manager_title')" />

    <!-- Global Full-Screen Drag & Drop Overlay -->
    <Teleport to="body">
        <div
            v-if="isDraggingGlobal"
            class="fixed inset-0 z-[100] flex flex-col items-center justify-center bg-background/85 p-6 backdrop-blur-md transition-all duration-300 select-none pointer-events-none"
        >
            <div
                class="flex animate-in flex-col items-center gap-4 rounded-2xl border-2 border-dashed border-primary bg-card/95 p-10 text-center shadow-2xl duration-200 zoom-in-95"
            >
                <div class="rounded-full border border-primary/30 bg-primary/10 p-5 text-primary shadow-xs">
                    <FolderUp class="size-12 animate-bounce" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-lg font-bold tracking-tight text-foreground">
                        {{ $t('radio.plugins.lyrics.drop_global_title') }}
                    </h3>
                    <p class="max-w-xs text-xs leading-relaxed text-muted-foreground">
                        {{ $t('radio.plugins.lyrics.drop_global_hint') }}
                    </p>
                </div>
                <div class="inline-flex items-center gap-1.5 rounded-full border border-primary/20 bg-primary/5 px-3 py-1 font-mono text-[11px] font-medium text-primary">
                    <Zap class="size-3.5" />
                    <span>Supports 2,000+ files &amp; folder drop</span>
                </div>
            </div>
        </div>
    </Teleport>

    <div class="space-y-6 p-6">
        <!-- Breadcrumbs -->
        <div>
            <Link
                href="/admin/radio/plugins"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <ArrowLeft class="size-3" />
                {{ $t('radio.plugins.lyrics.back_to_plugins') }}
            </Link>
        </div>

        <!-- Header Row -->
        <div
            class="flex flex-col gap-4 border-b border-border/40 pb-6 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.plugins.lyrics.manager_title') }}
                </h1>
                <p
                    class="mt-1.5 max-w-2xl text-sm leading-relaxed text-muted-foreground"
                >
                    {{ $t('radio.plugins.lyrics.desc') }}
                </p>
            </div>
            <Button
                size="sm"
                class="h-9 shrink-0 gap-1.5 self-start shadow-xs md:self-auto"
                :disabled="isUploading"
                @click="fileInput?.click()"
            >
                <Loader2 v-if="isUploading" class="size-4 animate-spin" />
                <UploadCloud v-else class="size-4" />
                {{ $t('radio.plugins.lyrics.upload_files') }}
            </Button>
        </div>

        <!-- Bulk Upload Progress Panel -->
        <div
            v-if="isUploading && !showDuplicateModal"
            class="animate-in space-y-3 rounded-xl border border-primary/20 bg-primary/5 p-5 duration-200 slide-in-from-top-4"
        >
            <div
                class="flex items-center justify-between text-sm font-semibold text-primary"
            >
                <span class="flex items-center gap-2">
                    <Loader2 class="size-4 animate-spin" />
                    {{ $t('radio.plugins.lyrics.uploading_files') }}
                </span>
                <span>{{ uploadProgressPercentage }}%</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-primary/10">
                <div
                    class="h-full bg-primary transition-all duration-300"
                    :style="{ width: `${uploadProgressPercentage}%` }"
                ></div>
            </div>
            <div
                class="flex flex-col gap-2 border-t border-primary/15 pt-1 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
            >
                <span>{{ $t('radio.plugins.lyrics.upload_completed', { completed: uploadedFilesCount + failedFilesCount + skippedFilesCount, total: totalFilesCount }) }}</span>
                <span class="font-mono text-[10px]">
                    {{ $t('radio.plugins.lyrics.upload_stats', { success: uploadedFilesCount, skipped: skippedFilesCount, failed: failedFilesCount }) }}
                </span>
            </div>
        </div>

        <!-- Toolbar area -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="relative w-full sm:w-72">
                <Search
                    class="absolute top-2.5 left-3 h-4 w-4 text-muted-foreground/75"
                />
                <Input
                    v-model="searchQuery"
                    type="text"
                    :placeholder="$t('radio.plugins.lyrics.search_placeholder')"
                    class="h-9 w-full border-border bg-background pl-9 text-xs shadow-xs focus-visible:ring-1"
                />
            </div>
            <div
                class="shrink-0 self-end text-xs font-medium text-muted-foreground sm:self-auto"
            >
                {{ $t('radio.plugins.lyrics.total_files') }}:
                <span class="font-mono font-bold text-foreground">{{
                    props.files.total
                }}</span>
            </div>
        </div>

        <!-- File Manager Card -->
        <Card
            class="relative flex min-h-[400px] flex-col justify-between overflow-hidden border-border bg-card shadow-xs transition-all duration-200"
        >
            <!-- Drag & Drop Overlay -->
            <div
                v-if="isDraggingGlobal"
                class="absolute inset-0 z-50 flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-primary bg-background/95 backdrop-blur-xs transition-all duration-200"
            >
                <div
                    class="pointer-events-none flex animate-in flex-col items-center gap-3 p-6 text-center duration-200 zoom-in-95 fade-in"
                >
                    <div
                        class="rounded-full border border-primary/20 bg-primary/10 p-4 text-primary"
                    >
                        <UploadCloud class="size-10 animate-bounce" />
                    </div>
                    <h3 class="text-sm font-semibold">
                        {{ $t('radio.plugins.lyrics.drop_files_here') }}
                    </h3>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.plugins.lyrics.drop_hint') }}
                    </p>
                </div>
            </div>

            <input
                ref="fileInput"
                type="file"
                accept=".lrc"
                multiple
                class="hidden"
                @change="handleFileSelect"
            />

            <CardContent class="flex-1 p-0">
                <!-- Table list -->
                <div
                    v-if="props.files.data.length === 0"
                    class="flex min-h-[400px] flex-col items-center justify-center bg-muted/5 px-8 py-24 text-center"
                >
                    <div
                        class="mb-4 rounded-full border border-border/50 bg-muted p-3 text-muted-foreground/30"
                    >
                        <FileText class="size-8" />
                    </div>
                    <p class="text-sm font-medium text-foreground">
                        {{ $t('radio.plugins.lyrics.no_files') }}
                    </p>
                    <p
                        class="mt-1.5 max-w-xs text-xs leading-relaxed text-muted-foreground"
                    >
                        {{ $t('radio.plugins.lyrics.empty_hint') }}
                    </p>
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[500px] border-collapse text-left text-xs">
                        <thead>
                            <tr
                                class="border-b border-border/50 bg-muted/15 font-semibold text-muted-foreground select-none"
                            >
                                <th class="h-10 whitespace-nowrap px-6 py-3 align-middle">
                                    {{
                                        $t(
                                            'radio.plugins.lyrics.table_filename',
                                        )
                                    }}
                                </th>
                                <th
                                    class="h-10 w-28 whitespace-nowrap px-6 py-3 text-right align-middle"
                                >
                                    {{ $t('radio.plugins.lyrics.table_size') }}
                                </th>
                                <th
                                    class="hidden h-10 w-56 whitespace-nowrap px-6 py-3 align-middle sm:table-cell"
                                >
                                    {{
                                        $t(
                                            'radio.plugins.lyrics.table_uploaded',
                                        )
                                    }}
                                </th>
                                <th
                                    class="h-10 w-20 whitespace-nowrap px-6 py-3 text-right align-middle"
                                ></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/30">
                            <tr
                                v-for="file in props.files.data"
                                :key="file.name"
                                class="group transition-colors hover:bg-muted/15"
                            >
                                <td
                                    class="max-w-xs truncate px-6 py-3.5 font-medium text-foreground sm:max-w-md"
                                >
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="shrink-0 rounded-md border border-border/10 bg-muted p-1.5"
                                        >
                                            <FileText
                                                class="size-4 shrink-0 text-muted-foreground transition-colors group-hover:text-primary"
                                            />
                                        </div>
                                        <span
                                            class="truncate font-mono font-medium"
                                            :title="file.name"
                                            >{{ file.name }}</span
                                        >
                                    </div>
                                </td>
                                <td
                                    class="px-6 py-3.5 text-right font-mono text-muted-foreground"
                                >
                                    {{ file.size }}
                                </td>
                                <td
                                    class="hidden px-6 py-3.5 text-muted-foreground sm:table-cell"
                                >
                                    {{ formatDate(file.uploaded_at) }}
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="h-7 w-7 shrink-0 text-destructive opacity-0 transition-opacity group-hover:opacity-100 hover:bg-destructive/10"
                                        :disabled="deletingFile === file.name"
                                        @click="deleteFile(file.name)"
                                    >
                                        <Loader2
                                            v-if="deletingFile === file.name"
                                            class="size-3.5 animate-spin"
                                        />
                                        <Trash2 v-else class="size-3.5" />
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Centered Pagination (matching Stations.vue style) -->
        <div
            v-if="props.files.links && props.files.last_page > 1"
            class="mt-6 flex justify-center gap-2 select-none"
        >
            <Component
                :is="link.url ? Link : 'span'"
                v-for="link in props.files.links"
                :key="link.label"
                :href="link.url || '#'"
                class="rounded-lg border border-border/10 px-3 py-1.5 text-xs font-semibold shadow-xs transition-colors select-none"
                :class="{
                    'border-primary bg-primary font-bold text-primary-foreground':
                        link.active,
                    'bg-card text-muted-foreground hover:bg-muted hover:text-foreground':
                        !link.active && link.url,
                    'cursor-not-allowed bg-card text-muted-foreground/30 opacity-50':
                        !link.url,
                }"
            >
                <span v-html="link.label" />
            </Component>
        </div>

        <!-- Duplicate Files Confirmation Dialog -->
        <Dialog :open="showDuplicateModal" @update:open="cancelUpload">
            <DialogContent class="border-border bg-card sm:max-w-md">
                <DialogHeader class="space-y-2">
                    <DialogTitle
                        class="text-warning flex items-center gap-2.5 font-semibold"
                    >
                        <AlertTriangle class="text-warning size-5 shrink-0" />
                        {{ $t('radio.plugins.lyrics.duplicate_detected') }}
                    </DialogTitle>
                    <DialogDescription
                        class="text-xs leading-relaxed text-muted-foreground"
                    >
                        {{ $t('radio.plugins.lyrics.duplicate_description', { count: duplicateFilesList.length }) }}
                    </DialogDescription>
                </DialogHeader>

                <!-- List of duplicates (max 5 shown) -->
                <div
                    class="my-2 max-h-40 divide-y divide-border/20 overflow-y-auto rounded-lg border border-border/50 bg-muted/15 p-3 font-mono text-xs"
                >
                    <div
                        v-for="file in duplicateFilesList.slice(0, 5)"
                        :key="file"
                        class="flex items-center gap-2 truncate py-1.5 text-foreground"
                    >
                        <FileText
                            class="size-3.5 shrink-0 text-muted-foreground"
                        />
                        <span class="truncate">{{ file }}</span>
                    </div>
                    <div
                        v-if="duplicateFilesList.length > 5"
                        class="py-1.5 text-[10px] text-muted-foreground italic"
                    >
                        {{ $t('radio.plugins.lyrics.duplicate_more', { count: duplicateFilesList.length - 5 }) }}
                    </div>
                </div>

                <DialogFooter
                    class="mt-2 flex flex-col gap-2 border-t border-border/40 pt-4 sm:flex-row sm:justify-end"
                >
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-9"
                        @click="cancelUpload"
                    >
                        {{ $t('radio.plugins.lyrics.cancel_upload') }}
                    </Button>
                    <Button
                        variant="secondary"
                        size="sm"
                        class="h-9"
                        @click="startUploadQueue(pendingUploadFiles, false)"
                    >
                        {{ $t('radio.plugins.lyrics.skip_duplicates') }}
                    </Button>
                    <Button
                        variant="default"
                        size="sm"
                        class="h-9"
                        @click="startUploadQueue(pendingUploadFiles, true)"
                    >
                        {{ $t('radio.plugins.lyrics.overwrite_all') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
