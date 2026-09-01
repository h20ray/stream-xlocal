<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import {
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import type { AndoruM3WallpaperAspectRatio } from '@/lib/andoruM3/andoruM3WallpaperEngine';

defineProps<{
    activeAspect: AndoruM3WallpaperAspectRatio;
}>();

const emit = defineEmits<{
    (e: 'update:activeAspect', value: AndoruM3WallpaperAspectRatio): void;
}>();

const aspects: { key: 'banner' | 'logo' | 'mobile'; labelKey: string }[] = [
    { key: 'banner', labelKey: 'radio.stations.m3_aspect_banner' },
    { key: 'logo', labelKey: 'radio.stations.m3_aspect_logo' },
    { key: 'mobile', labelKey: 'radio.stations.m3_aspect_mobile' },
];
</script>

<template>
    <DialogHeader
        class="shrink-0 border-b border-border/80 bg-card p-3.5 pr-12 sm:px-6 sm:py-4 sm:pr-20"
    >
        <div
            class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-2.5">
                <div
                    class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary shadow-xs sm:size-9"
                >
                    <Sparkles class="size-4 sm:size-[1.125rem]" />
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <DialogTitle
                            class="truncate text-sm font-bold sm:text-base"
                        >
                            {{ $t('radio.stations.m3_expressive_studio') }}
                        </DialogTitle>
                        <span
                            class="inline-flex shrink-0 items-center rounded-full bg-primary/10 px-2 py-0.5 text-[9px] font-semibold text-primary sm:text-[10px]"
                        >
                            {{ $t('radio.stations.m3_badge') }}
                        </span>
                    </div>
                    <DialogDescription
                        class="truncate text-[11px] text-muted-foreground sm:text-xs"
                    >
                        {{ $t('radio.stations.m3_expressive_studio_desc') }}
                    </DialogDescription>
                </div>
            </div>

            <div
                class="grid w-full grid-cols-3 items-center rounded-xl border border-border/80 bg-muted/50 p-1 sm:flex sm:w-auto"
            >
                <button
                    v-for="aspect in aspects"
                    :key="aspect.key"
                    type="button"
                    class="rounded-lg py-1 text-center text-xs font-medium transition-all sm:px-3"
                    :class="
                        activeAspect === aspect.key
                            ? 'bg-card font-semibold text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="emit('update:activeAspect', aspect.key)"
                >
                    {{ $t(aspect.labelKey) }}
                </button>
            </div>
        </div>
    </DialogHeader>
</template>
