<script setup lang="ts">
import { Check, Image as ImageIcon, Upload } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

defineProps<{
    logoPreviewSrc: string | null;
    hasTransparency: boolean;
}>();

const emit = defineEmits<{
    (e: 'upload', event: Event): void;
}>();
</script>

<template>
    <div
        class="space-y-3 rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <ImageIcon class="size-4 text-primary" />
                <Label class="text-xs font-semibold">
                    {{ $t('radio.stations.m3_upload_image') }}
                </Label>
            </div>
            <span
                v-if="logoPreviewSrc && hasTransparency"
                class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-medium text-emerald-600 dark:text-emerald-400"
            >
                <Check class="size-3" />
                {{ $t('radio.stations.m3_transparent_detected') }}
            </span>
        </div>

        <div class="flex items-center gap-3">
            <div
                class="relative flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-[linear-gradient(45deg,#f0f0f0_25%,transparent_25%),linear-gradient(-45deg,#f0f0f0_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#f0f0f0_75%)] bg-[size:10px_10px] dark:bg-[linear-gradient(45deg,#222_25%,transparent_25%),linear-gradient(-45deg,#222_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#222_75%)]"
            >
                <img
                    v-if="logoPreviewSrc"
                    :src="logoPreviewSrc"
                    class="size-full object-contain p-1"
                    :alt="$t('radio.stations.m3_logo_preview')"
                />
                <ImageIcon v-else class="size-5 text-muted-foreground" />
            </div>

            <div class="flex-1 space-y-1">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="relative w-full cursor-pointer overflow-hidden rounded-xl text-xs font-medium"
                >
                    <Upload class="mr-1.5 size-3.5" />
                    <span>{{ $t('radio.stations.m3_upload_image') }}</span>
                    <input
                        type="file"
                        accept="image/png,image/webp,image/svg+xml,image/jpeg"
                        class="absolute inset-0 cursor-pointer opacity-0"
                        @change="emit('upload', $event)"
                    />
                </Button>
                <p class="text-[10px] text-muted-foreground">
                    {{ $t('radio.stations.m3_upload_hint') }}
                </p>
            </div>
        </div>
    </div>
</template>
