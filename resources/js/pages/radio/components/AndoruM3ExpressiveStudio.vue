<script setup lang="ts">
import { toRef } from 'vue';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { useAndoruM3Studio } from '@/pages/radio/composables/useAndoruM3Studio';
import StudioBrandSyncCard from './andoruM3/StudioBrandSyncCard.vue';
import StudioCanvasStage from './andoruM3/StudioCanvasStage.vue';
import StudioCompositionCard from './andoruM3/StudioCompositionCard.vue';
import StudioFooter from './andoruM3/StudioFooter.vue';
import StudioHeader from './andoruM3/StudioHeader.vue';
import StudioImageUploadCard from './andoruM3/StudioImageUploadCard.vue';
import StudioLogoAppearanceCard from './andoruM3/StudioLogoAppearanceCard.vue';
import StudioPaletteCard from './andoruM3/StudioPaletteCard.vue';
import StudioTextureCard from './andoruM3/StudioTextureCard.vue';

const props = defineProps<{
    open: boolean;
    initialImage?: string | null;
    initialSeedColor?: string | null;
    stationName?: string | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'applyBanner', data: { file: File; dataUrl: string }): void;
    (e: 'applyLogo', data: { file: File; dataUrl: string }): void;
    (
        e: 'applyBoth',
        data: {
            bannerFile: File;
            bannerDataUrl: string;
            logoFile: File;
            logoDataUrl: string;
        },
    ): void;
    (e: 'syncColor', hex: string): void;
}>();

const studio = useAndoruM3Studio(
    {
        open: toRef(props, 'open'),
        initialImage: toRef(props, 'initialImage'),
        initialSeedColor: toRef(props, 'initialSeedColor'),
        stationName: toRef(props, 'stationName'),
    },
    {
        applyBanner: (data) => {
            emit('applyBanner', data);
            emit('update:open', false);
        },
        applyLogo: (data) => {
            emit('applyLogo', data);
            emit('update:open', false);
        },
        applyBoth: (data) => {
            emit('applyBoth', data);
            emit('update:open', false);
        },
        syncColor: (hex) => emit('syncColor', hex),
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="flex h-[95vh] max-h-[95vh] w-[95vw] max-w-5xl flex-col gap-0 overflow-hidden p-0 sm:h-[92vh] sm:max-h-[92vh] sm:w-full sm:max-w-5xl"
        >
            <StudioHeader v-model:active-aspect="studio.activeAspect.value" />

            <div
                class="flex min-h-0 flex-1 flex-col overflow-y-auto lg:grid lg:grid-cols-12 lg:overflow-hidden"
            >
                <StudioCanvasStage
                    :is-dark="studio.isDark.value"
                    :active-aspect="studio.activeAspect.value"
                    :composition="studio.composition.value"
                    :wcag-report="studio.wcagReport.value"
                    @toggle-dark="studio.isDark.value = !studio.isDark.value"
                    @shuffle-seed="studio.shuffleSeed"
                    @reset="studio.handleReset"
                    @apply-recommended-mode="studio.applyRecommendedMode"
                    @auto-adjust-solid-tone="studio.autoAdjustSolidTone"
                >
                    <canvas
                        :ref="
                            (el) => {
                                studio.previewCanvasRef.value =
                                    el as HTMLCanvasElement | null;
                            }
                        "
                        class="size-full object-contain"
                        role="img"
                        :aria-label="$t('radio.stations.m3_preview_canvas')"
                    />
                </StudioCanvasStage>

                <div
                    class="space-y-4 p-3.5 sm:space-y-5 sm:p-6 lg:col-span-5 lg:overflow-y-auto"
                >
                    <StudioImageUploadCard
                        :logo-preview-src="studio.logoPreviewSrc.value"
                        :has-transparency="studio.hasTransparency.value"
                        :logo-source-mode="studio.logoSourceMode.value"
                        :monogram-text="studio.monogramText.value"
                        :selected-icon-id="studio.selectedIconId.value"
                        :emblem-shape="studio.emblemShape.value"
                        :station-name="stationName"
                        @upload="studio.handleImageUpload"
                        @update:logo-source-mode="studio.setLogoSourceMode"
                        @update:monogram-text="studio.setMonogramText"
                        @update:selected-icon-id="
                            studio.selectedIconId.value = $event
                        "
                        @update:emblem-shape="studio.emblemShape.value = $event"
                        @auto-generate-monogram="studio.autoGenerateMonogram"
                    />

                    <StudioPaletteCard
                        :extracted-colors="studio.extractedColors.value"
                        :selected-seed-hex="studio.selectedSeedHex.value"
                        :variant="studio.variant.value"
                        :contrast-level="studio.contrastLevel.value"
                        @update:selected-seed-hex="
                            studio.selectedSeedHex.value = $event
                        "
                        @update:variant="studio.variant.value = $event"
                        @update:contrast-level="
                            studio.contrastLevel.value = $event
                        "
                    />

                    <StudioCompositionCard
                        :composition="studio.composition.value"
                        :solid-color-mode="studio.solidColorMode.value"
                        :custom-solid-hex="studio.customSolidHex.value"
                        :custom-bg-preview-src="studio.customBgPreviewSrc.value"
                        :custom-bg-overlay-opacity="
                            studio.customBgOverlayOpacity.value
                        "
                        @update:composition="studio.composition.value = $event"
                        @update:solid-color-mode="
                            studio.solidColorMode.value = $event
                        "
                        @update:custom-solid-hex="
                            studio.customSolidHex.value = $event
                        "
                        @upload-custom-bg="studio.handleCustomBgUpload"
                        @clear-custom-bg="studio.clearCustomBg"
                        @update:custom-bg-overlay-opacity="
                            studio.customBgOverlayOpacity.value = $event
                        "
                    />

                    <StudioTextureCard
                        :grain-intensity="studio.grainIntensity.value"
                        :blur-amount="studio.blurAmount.value"
                        @update:grain-intensity="
                            studio.grainIntensity.value = $event
                        "
                        @update:blur-amount="studio.blurAmount.value = $event"
                    />

                    <StudioLogoAppearanceCard
                        :logo-image-el="studio.logoImageEl.value"
                        :include-logo="studio.includeLogo.value"
                        :logo-scale="studio.logoScale.value"
                        :logo-elevation="studio.logoElevation.value"
                        :adaptive-backdrop="studio.adaptiveBackdrop.value"
                        @update:include-logo="studio.includeLogo.value = $event"
                        @update:logo-scale="studio.logoScale.value = $event"
                        @update:logo-elevation="
                            studio.logoElevation.value = $event
                        "
                        @update:adaptive-backdrop="
                            studio.adaptiveBackdrop.value = $event
                        "
                    />

                    <StudioBrandSyncCard
                        :sync-brand-color="studio.syncBrandColor.value"
                        :current-primary-hex="
                            studio.currentTheme.value.brandSyncHex
                        "
                        @update:sync-brand-color="
                            studio.syncBrandColor.value = $event
                        "
                    />
                </div>
            </div>

            <StudioFooter
                :is-exporting="studio.isExporting.value"
                :has-logo="studio.hasLogo.value"
                @cancel="emit('update:open', false)"
                @download="studio.handleDownloadWebp"
                @apply-logo="studio.handleApplyLogo"
                @apply-banner="studio.handleApplyBanner"
                @apply-both="studio.handleApplyBoth"
            />
        </DialogContent>
    </Dialog>
</template>
