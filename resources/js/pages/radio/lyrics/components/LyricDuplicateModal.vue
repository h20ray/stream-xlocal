<script setup lang="ts">
import { AlertTriangle, FileText } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineProps<{
    open: boolean;
    duplicateFiles: string[];
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'cancel'): void;
    (e: 'startQueue', overwrite: boolean): void;
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2 text-amber-500">
                    <AlertTriangle class="size-5" />
                    <span>{{
                        $t('radio.plugins.lyrics.duplicate_detected')
                    }}</span>
                </DialogTitle>
                <DialogDescription>
                    {{ $t('radio.plugins.lyrics.duplicate_description') }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="my-2 max-h-40 overflow-y-auto rounded-lg border border-border bg-muted/40 p-3"
            >
                <ul class="space-y-1.5 font-mono text-xs text-foreground">
                    <li
                        v-for="name in duplicateFiles.slice(0, 8)"
                        :key="name"
                        class="flex items-center gap-2 truncate"
                    >
                        <FileText class="size-3.5 text-muted-foreground" />
                        <span class="truncate">{{ name }}</span>
                    </li>
                </ul>
                <p
                    v-if="duplicateFiles.length > 8"
                    class="mt-2 text-xs font-semibold text-muted-foreground"
                >
                    {{
                        $t('radio.plugins.lyrics.duplicate_more', {
                            count: duplicateFiles.length - 8,
                        })
                    }}
                </p>
            </div>

            <DialogFooter
                class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2"
            >
                <Button
                    variant="outline"
                    size="sm"
                    class="h-9"
                    @click="emit('cancel')"
                >
                    {{ $t('radio.plugins.lyrics.cancel_upload') }}
                </Button>
                <Button
                    variant="secondary"
                    size="sm"
                    class="h-9"
                    @click="emit('startQueue', false)"
                >
                    {{ $t('radio.plugins.lyrics.skip_duplicates') }}
                </Button>
                <Button
                    variant="default"
                    size="sm"
                    class="h-9"
                    @click="emit('startQueue', true)"
                >
                    {{ $t('radio.plugins.lyrics.overwrite_all') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
