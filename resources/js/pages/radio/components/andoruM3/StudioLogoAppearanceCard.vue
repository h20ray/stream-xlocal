<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { useId } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import StudioSlider from './StudioSlider.vue';

const includeLogoId = `m3_include_logo-${useId()}`;

defineProps<{
    logoImageEl: HTMLImageElement | null;
    includeLogo: boolean;
    logoScale: number;
    logoElevation: number;
}>();

const emit = defineEmits<{
    (e: 'update:includeLogo', value: boolean): void;
    (e: 'update:logoScale', value: number): void;
    (e: 'update:logoElevation', value: number): void;
}>();
</script>

<template>
    <div
        v-if="logoImageEl"
        class="space-y-3 rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <Sparkles class="size-4 text-primary" />
                <Label
                    :for="includeLogoId"
                    class="cursor-pointer text-xs font-semibold"
                >
                    {{ $t('radio.stations.m3_include_logo') }}
                </Label>
            </div>
            <Checkbox
                :id="includeLogoId"
                :checked="includeLogo"
                :key="includeLogo ? 'included' : 'excluded'"
                @update:checked="emit('update:includeLogo', Boolean($event))"
            />
        </div>

        <div v-if="includeLogo" class="space-y-3 pt-1">
            <StudioSlider
                :label="$t('radio.stations.m3_logo_scale')"
                :min="0.3"
                :max="0.85"
                :step="0.05"
                :model-value="logoScale"
                :value-text="`${Math.round(logoScale * 100)}%`"
                @update:model-value="emit('update:logoScale', $event)"
            />

            <StudioSlider
                :label="$t('radio.stations.m3_logo_elevation')"
                :min="0"
                :max="5"
                :step="1"
                :model-value="logoElevation"
                :value-text="
                    $t('radio.stations.m3_level', { level: logoElevation })
                "
                @update:model-value="emit('update:logoElevation', $event)"
            />
        </div>
    </div>
</template>
