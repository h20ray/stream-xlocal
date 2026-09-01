<script setup lang="ts">
import { Layers } from '@lucide/vue';
import { Label } from '@/components/ui/label';
import type { AndoruM3WallpaperComposition } from '@/lib/andoruM3/andoruM3WallpaperEngine';

defineProps<{
    composition: AndoruM3WallpaperComposition;
}>();

const emit = defineEmits<{
    (e: 'update:composition', value: AndoruM3WallpaperComposition): void;
}>();

const compositions: AndoruM3WallpaperComposition[] = [
    'fluid_blobs',
    'aura_glow',
    'expressive_waves',
    'bento_mosaic',
    'minimalist_mesh',
    'geometric_shapes',
    'cosmic_nebula',
    'prismatic_caustics',
    'topographic_contour',
    'radial_sunburst',
    'cyber_grid',
    'abstract_collage',
    'liquid_ripple',
    'glass_orbs',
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
    </div>
</template>
