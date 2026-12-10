<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Eye,
    Loader2,
    Search,
    ShieldCheck,
    XCircle,
} from '@lucide/vue';
import { computed, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { scan as lyricsScan } from '@/routes/admin/radio/plugins/lyrics';
import LyricViewDialog from './LyricViewDialog.vue';

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const { t } = useI18n();

const isScanning = ref(false);
const activeScanTab = ref<'all' | 'valid' | 'static' | 'invalid'>('all');
const searchQuery = ref('');
const currentPage = ref(1);
const lastPage = ref(1);
const filteredTotal = ref(0);

// Rows-per-page derived from viewport height so the result list fits without
// scrolling. Row ≈ 44px; dialog is capped at 88vh with ~300px of chrome
// (header, stats, search bar, footer). Clamped to LyricsScanner::MAX_PER_PAGE.
const ROW_HEIGHT = 44;
const DIALOG_CHROME = 300;
const MAX_PER_PAGE = 200;
const viewportHeight = ref(
    typeof window === 'undefined' ? 768 : window.innerHeight,
);
const perPage = computed(() =>
    Math.min(
        MAX_PER_PAGE,
        Math.max(
            5,
            Math.floor(
                (viewportHeight.value * 0.88 - DIALOG_CHROME) / ROW_HEIGHT,
            ),
        ),
    ),
);

function handleResize(): void {
    viewportHeight.value = window.innerHeight;
}

if (typeof window !== 'undefined') {
    window.addEventListener('resize', handleResize);
}

onUnmounted(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('resize', handleResize);
    }
});

const scanSummary = ref<{
    total: number;
    valid: number;
    static: number;
    invalid: number;
} | null>(null);

const scanResults = ref<
    Array<{
        filename: string;
        status: 'valid' | 'static' | 'invalid';
        synced_lines: number;
        total_lines: number;
        reason?: string;
    }>
>([]);

// View Lyric Content Modal State
const showViewModal = ref(false);
const selectedFilename = ref('');

function openViewModal(filename: string) {
    selectedFilename.value = filename;
    showViewModal.value = true;
}

async function runScan(page = 1) {
    isScanning.value = true;
    currentPage.value = page;

    try {
        const response = await fetch(lyricsScan.url(), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN':
                    (
                        document.querySelector(
                            'meta[name="csrf-token"]',
                        ) as HTMLMetaElement
                    )?.content || '',
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                page,
                per_page: perPage.value,
                status: activeScanTab.value,
                search: searchQuery.value,
            }),
        });

        if (response.ok) {
            const data = await response.json();
            scanSummary.value = {
                total: data.total,
                valid: data.valid,
                static: data.static,
                invalid: data.invalid,
            };
            scanResults.value = data.results || [];
            currentPage.value = data.current_page || 1;
            lastPage.value = data.last_page || 1;
            filteredTotal.value = data.filtered_total || 0;
        } else {
            toast.error(t('radio.plugins.lyrics.scan_failed'));
        }
    } catch {
        toast.error(t('radio.plugins.lyrics.scan_failed'));
    } finally {
        isScanning.value = false;
    }
}

function selectTab(tab: 'all' | 'valid' | 'static' | 'invalid') {
    activeScanTab.value = tab;
    runScan(1);
}

function onSearch() {
    runScan(1);
}

// Re-run the scan when the viewport-driven per-page count changes (window
// resize, dialog already open) so the list always fills the available height.
// Debounced: a drag-resize fires dozens of resize events, each of which would
// otherwise restart the scan.
let perPageTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => perPage.value,
    () => {
        if (perPageTimer !== null) {
            clearTimeout(perPageTimer);
        }

        perPageTimer = setTimeout(() => {
            perPageTimer = null;

            if (props.open && !isScanning.value) {
                runScan(1);
            }
        }, 200);
    },
);

onUnmounted(() => {
    if (perPageTimer !== null) {
        clearTimeout(perPageTimer);
    }
});

watch(
    () => props.open,
    (isOpen) => {
        if (
            isOpen &&
            (!scanSummary.value || scanResults.value.length === 0) &&
            !isScanning.value
        ) {
            runScan(1);
        }
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="flex max-h-[88vh] flex-col sm:max-w-3xl">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2 text-lg">
                    <ShieldCheck class="size-5 text-emerald-500" />
                    <span>{{ $t('radio.plugins.lyrics.scan_title') }}</span>
                </DialogTitle>
                <DialogDescription>
                    {{ $t('radio.plugins.lyrics.scan_desc') }}
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="isScanning && !scanSummary"
                class="flex h-64 flex-col items-center justify-center gap-3"
            >
                <Loader2 class="size-8 animate-spin text-primary" />
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.plugins.lyrics.scanning') }}
                </p>
            </div>

            <div
                v-else-if="scanSummary"
                class="my-2 flex-1 space-y-4 overflow-y-auto pr-1"
            >
                <!-- Summary Stats Badges -->
                <div class="grid grid-cols-4 gap-3 text-center select-none">
                    <div
                        class="cursor-pointer rounded-lg border p-3 transition-colors"
                        :class="
                            activeScanTab === 'all'
                                ? 'border-primary bg-primary/10'
                                : 'border-border bg-card hover:bg-muted/30'
                        "
                        @click="selectTab('all')"
                    >
                        <div class="text-xl font-bold text-foreground">
                            {{ scanSummary.total }}
                        </div>
                        <div class="text-[11px] text-muted-foreground">
                            {{ $t('radio.plugins.lyrics.status_all') }}
                        </div>
                    </div>
                    <div
                        class="cursor-pointer rounded-lg border p-3 transition-colors"
                        :class="
                            activeScanTab === 'valid'
                                ? 'border-emerald-500 bg-emerald-500/10'
                                : 'border-border bg-card hover:bg-muted/30'
                        "
                        @click="selectTab('valid')"
                    >
                        <div class="text-xl font-bold text-emerald-500">
                            {{ scanSummary.valid }}
                        </div>
                        <div class="text-[11px] text-muted-foreground">
                            {{ $t('radio.plugins.lyrics.status_valid') }}
                        </div>
                    </div>
                    <div
                        class="cursor-pointer rounded-lg border p-3 transition-colors"
                        :class="
                            activeScanTab === 'static'
                                ? 'border-amber-500 bg-amber-500/10'
                                : 'border-border bg-card hover:bg-muted/30'
                        "
                        @click="selectTab('static')"
                    >
                        <div class="text-xl font-bold text-amber-500">
                            {{ scanSummary.static }}
                        </div>
                        <div class="text-[11px] text-muted-foreground">
                            {{ $t('radio.plugins.lyrics.status_static') }}
                        </div>
                    </div>
                    <div
                        class="cursor-pointer rounded-lg border p-3 transition-colors"
                        :class="
                            activeScanTab === 'invalid'
                                ? 'border-destructive bg-destructive/10'
                                : 'border-border bg-card hover:bg-muted/30'
                        "
                        @click="selectTab('invalid')"
                    >
                        <div class="text-xl font-bold text-destructive">
                            {{ scanSummary.invalid }}
                        </div>
                        <div class="text-[11px] text-muted-foreground">
                            {{ $t('radio.plugins.lyrics.status_invalid') }}
                        </div>
                    </div>
                </div>

                <!-- Search and Pagination Controls Bar -->
                <div class="flex items-center justify-between gap-3">
                    <div class="relative max-w-sm flex-1">
                        <Search
                            class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                        />
                        <input
                            v-model="searchQuery"
                            type="text"
                            :placeholder="
                                $t('radio.plugins.lyrics.search_placeholder')
                            "
                            class="h-9 w-full rounded-md border border-input bg-background pr-3 pl-9 text-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            @keyup.enter="onSearch"
                        />
                    </div>

                    <div
                        class="flex items-center gap-2 text-xs text-muted-foreground"
                    >
                        <span
                            >{{
                                $t('radio.plugins.lyrics.page_info', {
                                    current: currentPage,
                                    total: lastPage,
                                })
                            }}
                            ({{ filteredTotal }}
                            {{ $t('radio.plugins.lyrics.total_files') }})</span
                        >
                        <div class="flex items-center gap-1">
                            <Button
                                variant="outline"
                                size="sm"
                                class="size-8 p-0"
                                :disabled="currentPage <= 1 || isScanning"
                                @click="runScan(currentPage - 1)"
                            >
                                <ChevronLeft class="size-4" />
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                class="size-8 p-0"
                                :disabled="
                                    currentPage >= lastPage || isScanning
                                "
                                @click="runScan(currentPage + 1)"
                            >
                                <ChevronRight class="size-4" />
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Results List Table -->
                <div
                    class="relative overflow-x-auto rounded-lg border border-border/50"
                >
                    <div
                        v-if="isScanning"
                        class="absolute inset-0 z-10 flex items-center justify-center bg-background/60 backdrop-blur-sm"
                    >
                        <Loader2 class="size-6 animate-spin text-primary" />
                    </div>

                    <table class="w-full text-left text-xs">
                        <thead
                            class="border-b border-border bg-muted/40 font-semibold text-muted-foreground"
                        >
                            <tr>
                                <th class="w-1/2 px-4 py-2.5">
                                    {{
                                        $t(
                                            'radio.plugins.lyrics.table_filename',
                                        )
                                    }}
                                </th>
                                <th class="w-1/4 px-4 py-2.5 text-center">
                                    {{
                                        $t('radio.plugins.lyrics.table_status')
                                    }}
                                </th>
                                <th class="w-1/6 px-4 py-2.5 text-right">
                                    {{
                                        $t(
                                            'radio.plugins.lyrics.table_synced_total',
                                        )
                                    }}
                                </th>
                                <th class="w-16 px-4 py-2.5 text-center">
                                    {{
                                        $t('radio.plugins.lyrics.table_actions')
                                    }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/30">
                            <tr
                                v-for="item in scanResults"
                                :key="item.filename"
                                class="hover:bg-muted/20"
                            >
                                <td
                                    class="max-w-xs truncate px-4 py-2.5 font-mono font-medium text-foreground"
                                    :title="item.filename"
                                >
                                    {{ item.filename }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <Badge
                                        v-if="item.status === 'valid'"
                                        variant="outline"
                                        class="border-emerald-500/30 bg-emerald-500/10 text-emerald-500"
                                    >
                                        <CheckCircle2 class="mr-1 size-3" />
                                        {{
                                            $t(
                                                'radio.plugins.lyrics.status_valid',
                                            )
                                        }}
                                    </Badge>
                                    <Badge
                                        v-else-if="item.status === 'static'"
                                        variant="outline"
                                        class="border-amber-500/30 bg-amber-500/10 text-amber-500"
                                    >
                                        <AlertTriangle class="mr-1 size-3" />
                                        {{
                                            $t(
                                                'radio.plugins.lyrics.status_static',
                                            )
                                        }}
                                    </Badge>
                                    <Badge
                                        v-else
                                        variant="outline"
                                        class="border-destructive/30 bg-destructive/10 text-destructive"
                                    >
                                        <XCircle class="mr-1 size-3" />
                                        {{
                                            $t(
                                                'radio.plugins.lyrics.status_invalid',
                                            )
                                        }}
                                    </Badge>
                                </td>
                                <td
                                    class="px-4 py-2.5 text-right font-mono text-muted-foreground"
                                >
                                    {{ item.synced_lines }} /
                                    {{ item.total_lines }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        class="size-7 p-0"
                                        :title="
                                            $t(
                                                'radio.plugins.lyrics.view_lyric',
                                            )
                                        "
                                        @click="openViewModal(item.filename)"
                                    >
                                        <Eye
                                            class="size-4 text-muted-foreground hover:text-foreground"
                                        />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="scanResults.length === 0">
                                <td
                                    colspan="4"
                                    class="px-4 py-6 text-center text-muted-foreground"
                                >
                                    {{ $t('radio.plugins.lyrics.no_results') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <DialogFooter class="gap-2">
                <Button variant="outline" @click="emit('update:open', false)">
                    {{ $t('radio.plugins.lyrics.close') }}
                </Button>
                <Button :disabled="isScanning" @click="runScan(currentPage)">
                    <Loader2
                        v-if="isScanning"
                        class="mr-1.5 size-4 animate-spin"
                    />
                    {{ $t('radio.plugins.lyrics.scan_button') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Lyric View Dialog (Eye Icon Preview) -->
    <LyricViewDialog
        v-if="showViewModal"
        :open="showViewModal"
        :filename="selectedFilename"
        @update:open="showViewModal = $event"
    />
</template>
