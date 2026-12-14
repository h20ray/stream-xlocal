<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { useId } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { AndoruM3AdaptiveBackdropMode } from '@/lib/andoruM3/andoruM3WallpaperEngine';
import StudioSlider from './StudioSlider.vue';

const includeLogoId = `m3_include_logo-${useId()}`;

defineProps<{
    logoImageEl: HTMLImageElement | null;
    includeLogo: boolean;
    logoScale: number;
    logoElevation: number;
    adaptiveBackdrop: AndoruM3AdaptiveBackdropMode;
}>();

const emit = defineEmits<{
    (e: 'update:includeLogo', value: boolean): void;
    (e: 'update:logoScale', value: number): void;
    (e: 'update:logoElevation', value: number): void;
    (e: 'update:adaptiveBackdrop', value: AndoruM3AdaptiveBackdropMode): void;
}>();

const backdropModes: AndoruM3AdaptiveBackdropMode[] = ['auto', 'on', 'off'];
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

            <div class="space-y-1.5 pt-1">
                <Label class="text-[11px] text-muted-foreground">
                    {{ $t('radio.stations.m3_logo_backdrop') }}
                </Label>
                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="mode in backdropModes"
                        :key="mode"
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl border px-2.5 py-1.5 text-xs font-medium shadow-xs transition-all"
                        :class="
                            adaptiveBackdrop === mode
                                ? 'border-primary bg-primary/10 font-semibold text-primary ring-2 ring-primary/20'
                                : 'border-border/80 bg-background/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground'
                        "
                        @click="emit('update:adaptiveBackdrop', mode)"
                    >
                        {{ $t(`radio.stations.m3_backdrop_${mode}`) }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
