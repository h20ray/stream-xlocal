<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    Loader2,
    ShieldCheck,
    XCircle,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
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

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const isScanning = ref(false);
const activeScanTab = ref<'all' | 'valid' | 'static' | 'invalid'>('all');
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

const filteredScanResults = computed(() => {
    if (!scanResults.value) {
        return [];
    }

    if (activeScanTab.value === 'all') {
        return scanResults.value;
    }

    return scanResults.value.filter(
        (item) => item.status === activeScanTab.value,
    );
});

async function runScan() {
    isScanning.value = true;

    try {
        const response = await fetch('/admin/radio/plugins/lyrics/scan', {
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
        } else {
            toast.error('Failed to run lyrics scan.');
        }
    } catch {
        toast.error('Failed to run lyrics scan.');
    } finally {
        isScanning.value = false;
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen && !scanSummary.value && !isScanning.value) {
            runScan();
        }
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="flex max-h-[85vh] sm:max-w-3xl flex-col">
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
                v-if="isScanning"
                class="flex h-64 flex-col items-center justify-center gap-3"
            >
                <Loader2 class="size-8 animate-spin text-primary" />
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.plugins.lyrics.scanning') }}
                </p>
            </div>

            <div
                v-else-if="scanSummary"
                class="my-2 flex-1 space-y-4 overflow-y-auto"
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
                        @click="activeScanTab = 'all'"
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
                        @click="activeScanTab = 'valid'"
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
                        @click="activeScanTab = 'static'"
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
                        @click="activeScanTab = 'invalid'"
                    >
                        <div class="text-xl font-bold text-destructive">
                            {{ scanSummary.invalid }}
                        </div>
                        <div class="text-[11px] text-muted-foreground">
                            {{ $t('radio.plugins.lyrics.status_invalid') }}
                        </div>
                    </div>
                </div>

                <!-- Results List Table -->
                <div class="overflow-x-auto rounded-lg border border-border/50">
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
                                <th class="w-1/4 px-4 py-2.5 text-right">
                                    {{
                                        $t(
                                            'radio.plugins.lyrics.table_synced_total',
                                        )
                                    }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/30">
                            <tr
                                v-for="item in filteredScanResults"
                                :key="item.filename"
                                class="hover:bg-muted/20"
                            >
                                <td
                                    class="max-w-xs truncate px-4 py-2.5 font-mono font-medium text-foreground"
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
                            </tr>
                            <tr v-if="filteredScanResults.length === 0">
                                <td
                                    colspan="3"
                                    class="px-4 py-6 text-center text-muted-foreground"
                                >
                                    No files match the selected filter.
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
                <Button :disabled="isScanning" @click="runScan">
                    <Loader2
                        v-if="isScanning"
                        class="mr-1.5 size-4 animate-spin"
                    />
                    {{ $t('radio.plugins.lyrics.scan_button') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
