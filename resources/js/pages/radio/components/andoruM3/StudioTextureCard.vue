<script setup lang="ts">
import { Sliders } from '@lucide/vue';
import { Label } from '@/components/ui/label';
import StudioSlider from './StudioSlider.vue';

defineProps<{
    grainIntensity: number;
    blurAmount: number;
}>();

const emit = defineEmits<{
    (e: 'update:grainIntensity', value: number): void;
    (e: 'update:blurAmount', value: number): void;
}>();
</script>

<template>
    <div
        class="space-y-3 rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="flex items-center gap-2">
            <Sliders class="size-4 text-primary" />
            <Label class="text-xs font-semibold">
                {{ $t('radio.stations.m3_grain_intensity') }} &
                {{ $t('radio.stations.m3_blur_amount') }}
            </Label>
        </div>

        <div class="space-y-3 pt-1">
            <StudioSlider
                :label="$t('radio.stations.m3_grain_intensity')"
                :min="0"
                :max="0.05"
                :step="0.005"
                :model-value="grainIntensity"
                :value-text="`${Number((grainIntensity * 100).toFixed(1))}%`"
                @update:model-value="emit('update:grainIntensity', $event)"
            />

            <StudioSlider
                :label="$t('radio.stations.m3_blur_amount')"
                :min="0"
                :max="40"
                :step="2"
                :model-value="blurAmount"
                :value-text="`${blurAmount}px`"
                @update:model-value="emit('update:blurAmount', $event)"
            />
        </div>
    </div>
</template>
