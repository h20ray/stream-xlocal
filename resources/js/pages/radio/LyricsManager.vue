<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, FileText, Loader2, Search, Trash2, UploadCloud, AlertTriangle } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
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
}>();

const searchQuery = ref(props.filters.search || '');
const isDragging = ref(false);
const isUploading = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

// Queue-based batch uploader states
const queue = ref<File[]>([]);
const maxConcurrent = 5;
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

// Watch search query with debounce
let searchTimeout: any = null;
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
            }
        );
    }, 300);
});

const uploadProgressPercentage = computed(() => {
    if (totalFilesCount.value === 0) {
return 0;
}

    const completed = uploadedFilesCount.value + failedFilesCount.value + skippedFilesCount.value;

    return Math.round((completed / totalFilesCount.value) * 100);
});

function handleDragEnter(e: DragEvent): void {
    e.preventDefault();
    isDragging.value = true;
}

function handleDragOver(e: DragEvent): void {
    e.preventDefault();
}

function handleDragLeave(e: DragEvent): void {
    e.preventDefault();
    isDragging.value = false;
}

function handleDrop(e: DragEvent): void {
    isDragging.value = false;
    const droppedFiles = e.dataTransfer?.files;

    if (droppedFiles && droppedFiles.length > 0) {
        initiateUploadProcess(Array.from(droppedFiles));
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

    // Filter only .lrc files
    const lrcFiles = filesList.filter(f => f.name.endsWith('.lrc'));
    const nonLrcCount = filesList.length - lrcFiles.length;

    if (lrcFiles.length === 0) {
        alert('Only .lrc files are allowed.');

        return;
    }

    if (nonLrcCount > 0) {
        alert(`Skipped ${nonLrcCount} non-.lrc file(s).`);
    }

    try {
        isUploading.value = true;
        // Check for duplicates on server
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
        const response = await fetch('/admin/radio/plugins/lyrics/check-duplicates', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ files: lrcFiles.map(f => f.name) }),
        });

        if (response.ok) {
            const data = await response.json();
            const duplicates = data.duplicates || [];

            if (duplicates.length > 0) {
                // Duplicates found, show confirmation modal
                duplicateFilesList.value = duplicates;
                pendingUploadFiles.value = lrcFiles;
                showDuplicateModal.value = true;
            } else {
                // No duplicates, proceed to upload all immediately
                startUploadQueue(lrcFiles, true);
            }
        } else {
            // Server error, fallback to safe upload (overwrite = true)
            startUploadQueue(lrcFiles, true);
        }
    } catch {
        // Network error, fallback
        startUploadQueue(lrcFiles, true);
    }
}

function startUploadQueue(files: File[], overwrite: boolean): void {
    showDuplicateModal.value = false;
    overwritePolicy.value = overwrite;

    // Set queue states
    totalFilesCount.value = files.length;
    uploadedFilesCount.value = 0;
    failedFilesCount.value = 0;
    skippedFilesCount.value = 0;
    queue.value.push(...files);

    processQueue();
}

function cancelUpload(): void {
    showDuplicateModal.value = false;
    isUploading.value = false;
    pendingUploadFiles.value = [];
    duplicateFilesList.value = [];
}

function processQueue(): void {
    if (queue.value.length === 0 && activeCount.value === 0) {
        // Complete! Reload list from server
        isUploading.value = false;
        router.reload({
            preserveUrl: true,
            onSuccess: () => {
                if (fileInput.value) {
                    fileInput.value.value = '';
                }
            }
        });

        return;
    }

    // Spawn uploads up to concurrency limit
    while (activeCount.value < maxConcurrent && queue.value.length > 0) {
        const file = queue.value.shift();

        if (!file) {
break;
}

        activeCount.value++;
        uploadFileDirectly(file);
    }
}

async function uploadFileDirectly(file: File): Promise<void> {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('overwrite', overwritePolicy.value ? 'true' : 'false');

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
        const response = await fetch('/admin/radio/plugins/lyrics/upload', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: formData,
        });

        if (response.ok) {
            const data = await response.json();

            if (data.status === 'skipped') {
                skippedFilesCount.value++;
            } else {
                uploadedFilesCount.value++;
            }
        } else {
            failedFilesCount.value++;
        }
    } catch {
        failedFilesCount.value++;
    } finally {
        activeCount.value--;
        processQueue();
    }
}

const deletingFile = ref<string | null>(null);

function deleteFile(filename: string): void {
    if (confirm(`Are you sure you want to delete ${filename}?`)) {
        deletingFile.value = filename;
        router.delete(`/admin/radio/plugins/lyrics/${encodeURIComponent(filename)}`, {
            preserveUrl: true,
            onFinish: () => {
                deletingFile.value = null;
            },
        });
    }
}

function formatDate(isoString: string): string {
    try {
        const d = new Date(isoString);

        if (isNaN(d.getTime())) {
            return isoString;
        }
        
        const year = d.getFullYear();
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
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

    <div class="py-8 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto space-y-6">
        <!-- Breadcrumbs -->
        <div>
            <Link 
                href="/admin/radio/plugins" 
                class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors"
            >
                <ArrowLeft class="size-3" /> 
                Back to Plugins
            </Link>
        </div>

        <!-- Header Row -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-border/40 pb-6">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.plugins.lyrics.manager_title') }}
                </h1>
                <p class="text-muted-foreground text-sm mt-1.5 leading-relaxed max-w-2xl">
                    {{ $t('radio.plugins.lyrics.desc') }}
                </p>
            </div>
            <Button 
                size="sm" 
                class="h-9 gap-1.5 shadow-xs shrink-0 self-start md:self-auto" 
                :disabled="isUploading"
                @click="fileInput?.click()"
            >
                <Loader2 v-if="isUploading" class="size-4 animate-spin" />
                <UploadCloud v-else class="size-4" />
                Upload LRC Files
            </Button>
        </div>

        <!-- Bulk Upload Progress Panel -->
        <div 
            v-if="isUploading && !showDuplicateModal" 
            class="border border-primary/20 bg-primary/5 rounded-xl p-5 space-y-3 animate-in slide-in-from-top-4 duration-200"
        >
            <div class="flex items-center justify-between text-sm font-semibold text-primary">
                <span class="flex items-center gap-2">
                    <Loader2 class="size-4 animate-spin" />
                    Uploading Lyric Files...
                </span>
                <span>{{ uploadProgressPercentage }}%</span>
            </div>
            <div class="h-2 w-full bg-primary/10 rounded-full overflow-hidden">
                <div 
                    class="h-full bg-primary transition-all duration-300" 
                    :style="{ width: `${uploadProgressPercentage}%` }"
                ></div>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-muted-foreground pt-1 border-t border-primary/15">
                <span>Completed: {{ uploadedFilesCount + failedFilesCount + skippedFilesCount }} / {{ totalFilesCount }} files</span>
                <span class="font-mono text-[10px]">
                    Success: {{ uploadedFilesCount }} | Skipped: {{ skippedFilesCount }} | Failed: {{ failedFilesCount }}
                </span>
            </div>
        </div>

        <!-- Toolbar area -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="relative w-full sm:w-72">
                <Search class="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground/75" />
                <Input
                    v-model="searchQuery"
                    type="text"
                    :placeholder="$t('radio.plugins.lyrics.search_placeholder')"
                    class="h-9 w-full pl-9 text-xs bg-background border-border shadow-xs focus-visible:ring-1"
                />
            </div>
            <div class="text-xs text-muted-foreground font-medium shrink-0 self-end sm:self-auto">
                Total Files: <span class="text-foreground font-bold font-mono">{{ props.files.total }}</span>
            </div>
        </div>

        <!-- File Manager Card -->
        <Card 
            class="border-border bg-card shadow-xs relative overflow-hidden min-h-[400px] transition-all duration-200 flex flex-col justify-between"
            @dragenter.prevent="handleDragEnter"
            @dragover.prevent="handleDragOver"
        >
            <!-- Drag & Drop Overlay -->
            <div
                v-if="isDragging"
                class="absolute inset-0 bg-background/95 backdrop-blur-xs border-2 border-dashed border-primary rounded-xl z-50 flex flex-col items-center justify-center transition-all duration-200"
                @dragleave.prevent="handleDragLeave"
                @dragover.prevent=""
                @drop.prevent="handleDrop"
            >
                <div class="flex flex-col items-center gap-3 p-6 text-center animate-in fade-in zoom-in-95 duration-200 pointer-events-none">
                    <div class="p-4 bg-primary/10 rounded-full text-primary border border-primary/20">
                        <UploadCloud class="size-10 animate-bounce" />
                    </div>
                    <h3 class="text-sm font-semibold">Drop your .lrc files here</h3>
                    <p class="text-xs text-muted-foreground">Only .lrc files will be uploaded directly to the library</p>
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

            <CardContent class="p-0 flex-1">
                <!-- Table list -->
                <div v-if="props.files.data.length === 0" class="flex flex-col items-center justify-center py-24 px-8 text-center bg-muted/5 min-h-[400px]">
                    <div class="p-3 bg-muted rounded-full text-muted-foreground/30 border border-border/50 mb-4">
                        <FileText class="size-8" />
                    </div>
                    <p class="text-sm font-medium text-foreground">
                        {{ $t('radio.plugins.lyrics.no_files') }}
                    </p>
                    <p class="text-xs text-muted-foreground mt-1.5 max-w-xs leading-relaxed">
                        Get started by dragging and dropping .lrc files directly into this window, or click upload above.
                    </p>
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-border/50 text-muted-foreground font-semibold bg-muted/15 select-none">
                                <th class="py-3 px-6 h-10 align-middle">{{ $t('radio.plugins.lyrics.table_filename') }}</th>
                                <th class="py-3 px-6 h-10 align-middle text-right w-28">{{ $t('radio.plugins.lyrics.table_size') }}</th>
                                <th class="py-3 px-6 h-10 align-middle hidden sm:table-cell w-56">{{ $t('radio.plugins.lyrics.table_uploaded') }}</th>
                                <th class="py-3 px-6 h-10 align-middle text-right w-20"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/30">
                            <tr v-for="file in props.files.data" :key="file.name" class="hover:bg-muted/15 transition-colors group">
                                <td class="py-3.5 px-6 font-medium text-foreground truncate max-w-xs sm:max-w-md">
                                    <div class="flex items-center gap-3">
                                        <div class="p-1.5 bg-muted rounded-md border border-border/10 shrink-0">
                                            <FileText class="size-4 text-muted-foreground group-hover:text-primary transition-colors shrink-0" />
                                        </div>
                                        <span class="truncate font-mono font-medium" :title="file.name">{{ file.name }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-6 text-right text-muted-foreground font-mono">{{ file.size }}</td>
                                <td class="py-3.5 px-6 text-muted-foreground hidden sm:table-cell">{{ formatDate(file.uploaded_at) }}</td>
                                <td class="py-3.5 px-6 text-right">
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="h-7 w-7 text-destructive hover:bg-destructive/10 shrink-0 opacity-0 group-hover:opacity-100 transition-opacity"
                                        :disabled="deletingFile === file.name"
                                        @click="deleteFile(file.name)"
                                    >
                                        <Loader2 v-if="deletingFile === file.name" class="size-3.5 animate-spin" />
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
            class="flex justify-center gap-2 mt-6 select-none"
        >
            <Component
                :is="link.url ? Link : 'span'"
                v-for="link in props.files.links"
                :key="link.label"
                :href="link.url || '#'"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors border border-border/10 select-none shadow-xs"
                :class="{
                    'bg-primary text-primary-foreground font-bold border-primary': link.active,
                    'text-muted-foreground hover:bg-muted hover:text-foreground bg-card': !link.active && link.url,
                    'cursor-not-allowed text-muted-foreground/30 bg-card opacity-50': !link.url,
                }"
            >
                <span v-html="link.label" />
            </Component>
        </div>

        <!-- Duplicate Files Confirmation Dialog -->
        <Dialog :open="showDuplicateModal" @update:open="cancelUpload">
            <DialogContent class="sm:max-w-md bg-card border-border">
                <DialogHeader class="space-y-2">
                    <DialogTitle class="flex items-center gap-2.5 text-warning font-semibold">
                        <AlertTriangle class="size-5 text-warning shrink-0" />
                        Duplicate Files Detected
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground leading-relaxed">
                        We found {{ duplicateFilesList.length }} file(s) that already exist in your library. Choose an action for the duplicate files:
                    </DialogDescription>
                </DialogHeader>
                
                <!-- List of duplicates (max 5 shown) -->
                <div class="max-h-40 overflow-y-auto border border-border/50 rounded-lg p-3 bg-muted/15 text-xs font-mono divide-y divide-border/20 my-2">
                    <div v-for="file in duplicateFilesList.slice(0, 5)" :key="file" class="py-1.5 truncate text-foreground flex items-center gap-2">
                        <FileText class="size-3.5 text-muted-foreground shrink-0" />
                        <span class="truncate">{{ file }}</span>
                    </div>
                    <div v-if="duplicateFilesList.length > 5" class="py-1.5 text-muted-foreground italic text-[10px]">
                        ...and {{ duplicateFilesList.length - 5 }} more file(s).
                    </div>
                </div>

                <DialogFooter class="flex flex-col sm:flex-row gap-2 sm:justify-end border-t border-border/40 pt-4 mt-2">
                    <Button variant="outline" size="sm" class="h-9" @click="cancelUpload">
                        Cancel Upload
                    </Button>
                    <Button variant="secondary" size="sm" class="h-9" @click="startUploadQueue(pendingUploadFiles, false)">
                        Skip Duplicates
                    </Button>
                    <Button variant="default" size="sm" class="h-9" @click="startUploadQueue(pendingUploadFiles, true)">
                        Overwrite All
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
