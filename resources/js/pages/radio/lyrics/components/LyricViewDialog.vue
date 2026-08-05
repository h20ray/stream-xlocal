<script setup lang="ts">
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    FileCode,
    Loader2,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = defineProps<{
    open: boolean;
    filename: string;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const { t } = useI18n();

const viewingFileContent = ref('');
const isLoadingContent = ref(false);
const isContentTruncated = ref(false);
const viewPage = ref(1);
const viewLinesPerPage = ref(150);

const allLines = computed(() => {
    if (!viewingFileContent.value) {
        return [];
    }

    return viewingFileContent.value.split('\n');
});

const totalViewPages = computed(() => {
    return Math.max(
        1,
        Math.ceil(allLines.value.length / viewLinesPerPage.value),
    );
});

const paginatedViewingLines = computed(() => {
    const start = (viewPage.value - 1) * viewLinesPerPage.value;
    const end = start + viewLinesPerPage.value;

    return allLines.value.slice(start, end);
});

const viewLineStartOffset = computed(() => {
    return (viewPage.value - 1) * viewLinesPerPage.value;
});

const viewRangeText = computed(() => {
    if (allLines.value.length === 0) {
        return '0 - 0';
    }

    const start = viewLineStartOffset.value + 1;
    const end = Math.min(
        allLines.value.length,
        viewPage.value * viewLinesPerPage.value,
    );

    return `${start} - ${end}`;
});

watch(
    () => props.open,
    async (isOpen) => {
        if (!isOpen || !props.filename) {
            return;
        }

        viewingFileContent.value = '';
        isLoadingContent.value = true;
        isContentTruncated.value = false;
        viewPage.value = 1;

        try {
            const response = await fetch(
                `/admin/radio/plugins/lyrics/content/${encodeURIComponent(props.filename)}`,
            );

            if (response.ok) {
                const data = await response.json();
                viewingFileContent.value = data.content || '';
                isContentTruncated.value = data.is_truncated || false;
            } else {
                toast.error(t('radio.plugins.lyrics.delete_error'));
                emit('update:open', false);
            }
        } catch {
            toast.error(t('radio.plugins.lyrics.delete_error'));
            emit('update:open', false);
        } finally {
            isLoadingContent.value = false;
        }
    },
    { immediate: true },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="flex max-h-[85vh] flex-col sm:max-w-3xl">
            <DialogHeader>
                <DialogTitle
                    class="flex items-center gap-2 font-mono text-base"
                >
                    <FileCode class="size-4 text-primary" />
                    <span>{{ filename }}</span>
                </DialogTitle>
                <DialogDescription>
                    {{ $t('radio.plugins.lyrics.view_modal_title') }}
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="isLoadingContent"
                class="flex h-64 items-center justify-center"
            >
                <Loader2 class="size-6 animate-spin text-primary" />
            </div>
            <div
                v-else
                class="my-2 min-h-[320px] flex-1 overflow-y-auto rounded-lg border border-border/50 bg-muted/40 p-4 font-mono text-xs leading-relaxed select-text"
            >
                <div
                    v-for="(line, idx) in paginatedViewingLines"
                    :key="viewLineStartOffset + idx"
                    class="flex items-start gap-3 rounded px-1 py-0.5 hover:bg-muted/80"
                >
                    <span
                        class="w-10 shrink-0 text-right text-muted-foreground/60 select-none"
                    >
                        {{ viewLineStartOffset + idx + 1 }}
                    </span>
                    <span
                        :class="{
                            'font-semibold text-emerald-500 dark:text-emerald-400':
                                line.trim().startsWith('[') &&
                                line.includes(']'),
                            'text-foreground': !(
                                line.trim().startsWith('[') &&
                                line.includes(']')
                            ),
                        }"
                    >
                        {{ line || '&nbsp;' }}
                    </span>
                </div>
            </div>

            <DialogFooter
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div
                    v-if="allLines.length > 0"
                    class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                >
                    <span
                        >Showing lines {{ viewRangeText }} of
                        {{ allLines.length }}</span
                    >

                    <div
                        v-if="totalViewPages > 1"
                        class="ml-2 flex items-center gap-1"
                    >
                        <Button
                            size="icon-sm"
                            variant="outline"
                            class="h-7 w-7"
                            :disabled="viewPage <= 1"
                            @click="viewPage = 1"
                        >
                            <ChevronsLeft class="size-3.5" />
                        </Button>
                        <Button
                            size="icon-sm"
                            variant="outline"
                            class="h-7 w-7"
                            :disabled="viewPage <= 1"
                            @click="viewPage--"
                        >
                            <ChevronLeft class="size-3.5" />
                        </Button>

                        <span
                            class="px-2 font-mono font-semibold text-foreground"
                        >
                            {{ viewPage }} / {{ totalViewPages }}
                        </span>

                        <Button
                            size="icon-sm"
                            variant="outline"
                            class="h-7 w-7"
                            :disabled="viewPage >= totalViewPages"
                            @click="viewPage++"
                        >
                            <ChevronRight class="size-3.5" />
                        </Button>
                        <Button
                            size="icon-sm"
                            variant="outline"
                            class="h-7 w-7"
                            :disabled="viewPage >= totalViewPages"
                            @click="viewPage = totalViewPages"
                        >
                            <ChevronsRight class="size-3.5" />
                        </Button>
                    </div>
                </div>
                <div v-else></div>

                <Button variant="outline" @click="emit('update:open', false)">
                    {{ $t('radio.plugins.lyrics.close') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
