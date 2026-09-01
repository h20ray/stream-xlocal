<script setup lang="ts">
import { Download, Image as ImageIcon, Layers, Sparkles } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';

defineProps<{
    isExporting: boolean;
    hasLogo: boolean;
}>();

const emit = defineEmits<{
    (e: 'cancel'): void;
    (e: 'download'): void;
    (e: 'applyLogo'): void;
    (e: 'applyBanner'): void;
    (e: 'applyBoth'): void;
}>();
</script>

<template>
    <DialogFooter
        class="shrink-0 border-t border-border/80 bg-card p-3 sm:px-6 sm:py-4"
    >
        <div class="hidden w-full items-center justify-between gap-3 sm:flex">
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="gap-1.5 rounded-xl text-xs font-medium"
                :disabled="isExporting"
                @click="emit('download')"
            >
                <Download class="size-3.5" />
                <span>{{ $t('radio.stations.m3_download_webp') }}</span>
            </Button>

            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="rounded-xl text-xs"
                    :disabled="isExporting"
                    @click="emit('cancel')"
                >
                    {{ $t('common.cancel') }}
                </Button>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="gap-1.5 rounded-xl text-xs font-medium"
                    :disabled="isExporting || !hasLogo"
                    :title="
                        hasLogo
                            ? undefined
                            : $t('radio.stations.m3_logo_required_hint')
                    "
                    @click="emit('applyLogo')"
                >
                    <ImageIcon class="size-3.5 text-primary" />
                    <span>{{ $t('radio.stations.m3_apply_logo') }}</span>
                </Button>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="gap-1.5 rounded-xl text-xs font-medium"
                    :disabled="isExporting"
                    @click="emit('applyBanner')"
                >
                    <Layers class="size-3.5 text-primary" />
                    <span>{{ $t('radio.stations.m3_apply_banner') }}</span>
                </Button>

                <Button
                    type="button"
                    size="sm"
                    class="gap-1.5 rounded-xl text-xs font-semibold shadow-xs"
                    :disabled="isExporting || !hasLogo"
                    :title="
                        hasLogo
                            ? undefined
                            : $t('radio.stations.m3_logo_required_hint')
                    "
                    @click="emit('applyBoth')"
                >
                    <Sparkles class="size-3.5" />
                    <span>{{ $t('radio.stations.m3_apply_both') }}</span>
                </Button>
            </div>
        </div>

        <div class="flex w-full flex-col gap-2 sm:hidden">
            <Button
                type="button"
                class="w-full gap-2 rounded-xl py-2 text-xs font-semibold shadow-xs"
                :disabled="isExporting || !hasLogo"
                :title="
                    hasLogo
                        ? undefined
                        : $t('radio.stations.m3_logo_required_hint')
                "
                @click="emit('applyBoth')"
            >
                <Sparkles class="size-4" />
                <span>{{ $t('radio.stations.m3_apply_both') }}</span>
            </Button>

            <div class="grid grid-cols-3 gap-1.5">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-[2.125rem] rounded-xl px-2 text-[11px]"
                    :disabled="isExporting || !hasLogo"
                    :title="
                        hasLogo
                            ? undefined
                            : $t('radio.stations.m3_logo_required_hint')
                    "
                    @click="emit('applyLogo')"
                >
                    <ImageIcon class="mr-1 size-3 shrink-0 text-primary" />
                    <span class="truncate">{{
                        $t('radio.stations.m3_apply_logo')
                    }}</span>
                </Button>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-[2.125rem] rounded-xl px-2 text-[11px]"
                    :disabled="isExporting"
                    @click="emit('applyBanner')"
                >
                    <Layers class="mr-1 size-3 shrink-0 text-primary" />
                    <span class="truncate">{{
                        $t('radio.stations.m3_apply_banner')
                    }}</span>
                </Button>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-[2.125rem] rounded-xl px-2 text-[11px]"
                    :disabled="isExporting"
                    @click="emit('download')"
                >
                    <Download class="mr-1 size-3 shrink-0" />
                    <span class="truncate">{{
                        $t('radio.stations.m3_download_webp_short')
                    }}</span>
                </Button>
            </div>
        </div>
    </DialogFooter>
</template>
