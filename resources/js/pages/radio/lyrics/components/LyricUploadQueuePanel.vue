<script setup lang="ts">
import { Loader2 } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    isUploading: boolean;
    totalFilesCount: number;
    uploadedFilesCount: number;
    failedFilesCount: number;
    skippedFilesCount: number;
}>();

const emit = defineEmits<{
    (e: 'cancel'): void;
}>();

const uploadProgressPercent = computed(() => {
    if (props.totalFilesCount === 0) {
        return 0;
    }

    const processed =
        props.uploadedFilesCount +
        props.failedFilesCount +
        props.skippedFilesCount;

    return Math.min(100, Math.round((processed / props.totalFilesCount) * 100));
});
</script>

<template>
    <div
        v-if="isUploading"
        class="rounded-xl border border-primary/20 bg-primary/5 p-4 shadow-sm"
    >
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <Loader2 class="size-5 animate-spin text-primary" />
                <div>
                    <h4 class="text-sm font-semibold text-foreground">
                        {{ $t('radio.plugins.lyrics.uploading_files') }}
                    </h4>
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t('radio.plugins.lyrics.upload_completed', {
                                completed:
                                    uploadedFilesCount +
                                    failedFilesCount +
                                    skippedFilesCount,
                                total: totalFilesCount,
                            })
                        }}
                    </p>
                </div>
            </div>
            <Button
                variant="outline"
                size="sm"
                class="h-8 text-xs"
                @click="emit('cancel')"
            >
                {{ $t('radio.plugins.lyrics.cancel_upload') }}
            </Button>
        </div>

        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-primary/10">
            <div
                class="h-full bg-primary transition-all duration-300 ease-out"
                :style="{ width: `${uploadProgressPercent}%` }"
            ></div>
        </div>

        <div
            class="mt-2 flex items-center justify-between text-[11px] text-muted-foreground"
        >
            <span>
                {{
                    $t('radio.plugins.lyrics.upload_stats', {
                        success: uploadedFilesCount,
                        skipped: skippedFilesCount,
                        failed: failedFilesCount,
                    })
                }}
            </span>
            <span class="font-mono font-medium"
                >{{ uploadProgressPercent }}%</span
            >
        </div>
    </div>
</template>
