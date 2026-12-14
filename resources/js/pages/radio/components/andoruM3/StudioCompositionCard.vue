<script setup lang="ts">
import { Layers, Palette, Trash2, Upload } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type {
    AndoruM3SolidColorMode,
    AndoruM3WallpaperComposition,
} from '@/lib/andoruM3/andoruM3WallpaperEngine';
import { wcagForeground } from '@/lib/color/colorContrast';
import StudioSlider from './StudioSlider.vue';

defineProps<{
    composition: AndoruM3WallpaperComposition;
    solidColorMode: AndoruM3SolidColorMode;
    customSolidHex: string;
    customBgPreviewSrc: string | null;
    customBgOverlayOpacity: number | null;
}>();

const emit = defineEmits<{
    (e: 'update:composition', value: AndoruM3WallpaperComposition): void;
    (e: 'update:solidColorMode', value: AndoruM3SolidColorMode): void;
    (e: 'update:customSolidHex', value: string): void;
    (e: 'uploadCustomBg', event: Event): void;
    (e: 'clearCustomBg'): void;
    (e: 'update:customBgOverlayOpacity', value: number | null): void;
}>();

const compositions: AndoruM3WallpaperComposition[] = [
    'solid_color',
    'custom_image',
    'silk_aurora',
    'fluid_ribbons',
    'bento_mosaic',
    'topographic_contour',
    'studio_spotlight',
    'editorial_geometric',
    'prism_glass',
    'minimalist_mesh',
];

const solidModes: { value: AndoruM3SolidColorMode; key: string }[] = [
    { value: 'surface', key: 'surface' },
    { value: 'primary_container', key: 'primary_container' },
    { value: 'primary', key: 'primary' },
    { value: 'deep', key: 'deep' },
    { value: 'custom', key: 'custom' },
];
</script>

<template>
    <div
        class="space-y-3 rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <Layers class="size-4 text-primary" />
                <Label class="text-xs font-semibold">
                    {{ $t('radio.stations.m3_composition_style') }}
                </Label>
            </div>
            <span
                class="rounded-full bg-muted px-2 py-0.5 font-mono text-[10px] font-medium text-muted-foreground"
            >
                {{
                    $t('radio.stations.m3_styles_count', {
                        count: compositions.length,
                    })
                }}
            </span>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <button
                v-for="c in compositions"
                :key="c"
                type="button"
                class="flex items-center gap-2 rounded-xl border p-2.5 text-left text-xs shadow-xs transition-all"
                :class="
                    composition === c
                        ? 'border-primary bg-primary/10 font-semibold text-primary shadow-xs ring-2 ring-primary/20'
                        : 'border-border/80 bg-background/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground'
                "
                @click="emit('update:composition', c)"
            >
                <span class="truncate text-xs font-medium">
                    {{ $t(`radio.stations.m3_comp_${c}`) }}
                </span>
            </button>
        </div>

        <div
            v-if="composition === 'solid_color'"
            class="space-y-2.5 border-t border-border/50 pt-3"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    v-for="m in solidModes"
                    :key="m.value"
                    type="button"
                    class="rounded-lg border px-2.5 py-1 text-[11px] font-medium transition-all"
                    :class="
                        solidColorMode === m.value
                            ? 'border-primary bg-primary/10 font-semibold text-primary'
                            : 'border-border/80 bg-background/50 text-muted-foreground hover:text-foreground'
                    "
                    @click="emit('update:solidColorMode', m.value)"
                >
                    {{ $t(`radio.stations.m3_solid_${m.key}`) }}
                </button>

                <div
                    v-if="solidColorMode === 'custom'"
                    class="relative ml-auto flex items-center"
                >
                    <input
                        type="color"
                        :value="customSolidHex"
                        class="size-7 cursor-pointer rounded-full border border-input opacity-0"
                        :aria-label="$t('radio.stations.m3_solid_custom')"
                        @input="
                            emit(
                                'update:customSolidHex',
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />
                    <div
                        class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-full border border-border shadow-xs"
                        :style="{ backgroundColor: customSolidHex }"
                    >
                        <Palette
                            class="size-3"
                            :style="{ color: wcagForeground(customSolidHex) }"
                        />
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="composition === 'custom_image'"
            class="space-y-3 border-t border-border/50 pt-3"
        >
            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="relative flex-1 cursor-pointer overflow-hidden rounded-xl text-xs"
                >
                    <Upload class="mr-1.5 size-3.5" />
                    <span>{{ $t('radio.stations.m3_custom_bg_upload') }}</span>
                    <input
                        type="file"
                        accept="image/png,image/webp,image/jpeg"
                        class="absolute inset-0 cursor-pointer opacity-0"
                        @change="emit('uploadCustomBg', $event)"
                    />
                </Button>
                <Button
                    v-if="customBgPreviewSrc"
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="text-destructive hover:text-destructive"
                    :title="$t('radio.stations.m3_custom_bg_remove')"
                    @click="emit('clearCustomBg')"
                >
                    <Trash2 class="size-3.5" />
                </Button>
            </div>

            <div v-if="customBgPreviewSrc" class="space-y-2">
                <StudioSlider
                    :label="$t('radio.stations.m3_custom_bg_overlay')"
                    :min="0"
                    :max="0.85"
                    :step="0.05"
                    :model-value="customBgOverlayOpacity ?? 0"
                    :value-text="
                        customBgOverlayOpacity === null
                            ? $t('radio.stations.m3_custom_bg_auto_veil')
                            : `${Math.round(customBgOverlayOpacity * 100)}%`
                    "
                    @update:model-value="
                        emit('update:customBgOverlayOpacity', $event)
                    "
                />
                <button
                    v-if="customBgOverlayOpacity !== null"
                    type="button"
                    class="text-[11px] font-medium text-primary hover:underline"
                    @click="emit('update:customBgOverlayOpacity', null)"
                >
                    {{ $t('radio.stations.m3_custom_bg_auto_veil') }}
                </button>
            </div>
        </div>
    </div>
</template>
