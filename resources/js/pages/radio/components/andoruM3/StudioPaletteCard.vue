<script setup lang="ts">
import { Palette } from '@lucide/vue';
import { Label } from '@/components/ui/label';
import type { AndoruM3ExtractedColor } from '@/lib/andoruM3/andoruM3ColorExtractor';
import type {
    AndoruM3ContrastLevel,
    AndoruM3Variant,
} from '@/lib/andoruM3/andoruM3Scheme';
import { wcagForeground } from '@/lib/color/colorContrast';
import StudioColorSwatch from './StudioColorSwatch.vue';

defineProps<{
    extractedColors: AndoruM3ExtractedColor[];
    selectedSeedHex: string;
    variant: AndoruM3Variant;
    contrastLevel: AndoruM3ContrastLevel;
}>();

const emit = defineEmits<{
    (e: 'update:selectedSeedHex', value: string): void;
    (e: 'update:variant', value: AndoruM3Variant): void;
    (e: 'update:contrastLevel', value: AndoruM3ContrastLevel): void;
}>();

const variants: AndoruM3Variant[] = [
    'expressive',
    'vibrant',
    'fruit_salad',
    'rainbow',
    'tonal_spot',
];

const contrastLevels: { value: AndoruM3ContrastLevel; key: string }[] = [
    { value: 0.0, key: 'standard' },
    { value: 0.5, key: 'medium' },
    { value: 1.0, key: 'high' },
];
</script>

<template>
    <div
        class="space-y-3 rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="flex items-center gap-2">
            <Palette class="size-4 text-primary" />
            <Label class="text-xs font-semibold">
                {{ $t('radio.stations.m3_seed_palette') }}
            </Label>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <StudioColorSwatch
                v-for="color in extractedColors"
                :key="color.hex"
                :color="color"
                :selected="
                    selectedSeedHex.toLowerCase() === color.hex.toLowerCase()
                "
                @click="emit('update:selectedSeedHex', color.hex)"
            />

            <div class="relative flex items-center">
                <input
                    type="color"
                    :value="selectedSeedHex"
                    class="size-7 cursor-pointer rounded-full border border-input opacity-0"
                    :aria-label="$t('radio.stations.m3_custom_seed_color')"
                    @input="
                        emit(
                            'update:selectedSeedHex',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <div
                    class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-full border border-dashed border-border text-xs shadow-xs"
                    :style="{ backgroundColor: selectedSeedHex }"
                >
                    <Palette
                        class="size-3"
                        :style="{ color: wcagForeground(selectedSeedHex) }"
                    />
                </div>
            </div>
        </div>

        <div class="space-y-2 pt-1">
            <Label class="text-[11px] text-muted-foreground">
                {{ $t('radio.stations.m3_variant') }}
            </Label>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="v in variants"
                    :key="v"
                    type="button"
                    class="inline-flex items-center rounded-xl border px-3 py-1.5 text-xs font-medium whitespace-nowrap shadow-xs transition-all"
                    :class="
                        variant === v
                            ? 'border-primary bg-primary/10 font-semibold text-primary shadow-xs ring-2 ring-primary/20'
                            : 'border-border/80 bg-background/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground'
                    "
                    @click="emit('update:variant', v)"
                >
                    {{ $t(`radio.stations.m3_variant_${v}`) }}
                </button>
            </div>
        </div>

        <div class="space-y-2 pt-1">
            <Label class="text-[11px] text-muted-foreground">
                {{ $t('radio.stations.m3_contrast_level') }}
            </Label>
            <div class="grid grid-cols-3 gap-2">
                <button
                    v-for="lvl in contrastLevels"
                    :key="lvl.key"
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border px-2.5 py-1.5 text-xs font-medium whitespace-nowrap shadow-xs transition-all"
                    :class="
                        contrastLevel === lvl.value
                            ? 'border-primary bg-primary/10 font-semibold text-primary shadow-xs ring-2 ring-primary/20'
                            : 'border-border/80 bg-background/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground'
                    "
                    @click="emit('update:contrastLevel', lvl.value)"
                >
                    {{ $t(`radio.stations.m3_contrast_${lvl.key}`) }}
                </button>
            </div>
        </div>
    </div>
</template>
