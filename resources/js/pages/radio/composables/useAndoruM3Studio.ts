import {
    computed,
    nextTick,
    onMounted,
    onUnmounted,
    ref,
    toValue,
    watch,
} from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { analyzeAndoruM3Image } from '@/lib/andoruM3/andoruM3ColorExtractor';
import type { AndoruM3ExtractedColor } from '@/lib/andoruM3/andoruM3ColorExtractor';
import {
    adjustSolidToneForWcag,
    measureLogoLuminance,
} from '@/lib/andoruM3/andoruM3Contrast';
import type { AndoruM3WcagReport } from '@/lib/andoruM3/andoruM3Contrast';
import {
    buildIconEmblemSvg,
    buildMonogramEmblemSvg,
    generateStationMonogram,
    resolveEmblemColors,
} from '@/lib/andoruM3/andoruM3EmblemGenerator';
import type {
    AndoruM3EmblemIconId,
    AndoruM3EmblemShape,
    AndoruM3LogoSourceMode,
} from '@/lib/andoruM3/andoruM3EmblemGenerator';
import { generateAndoruM3Theme } from '@/lib/andoruM3/andoruM3Scheme';
import type {
    AndoruM3ContrastLevel,
    AndoruM3SchemeRoles,
    AndoruM3Theme,
    AndoruM3Variant,
} from '@/lib/andoruM3/andoruM3Scheme';
import {
    normalizeSvgString,
    svgStringToDataUrl,
} from '@/lib/andoruM3/andoruM3SvgNormalizer';
import {
    generateAndoruM3WallpaperBlob,
    generateAndoruM3WallpaperFile,
    renderAndoruM3WallpaperToCanvas,
} from '@/lib/andoruM3/andoruM3WallpaperEngine';
import type {
    AndoruM3AdaptiveBackdropMode,
    AndoruM3SolidColorMode,
    AndoruM3WallpaperAspectRatio,
    AndoruM3WallpaperComposition,
    AndoruM3WallpaperOptions,
} from '@/lib/andoruM3/andoruM3WallpaperEngine';
import { resolveSolidColorHex } from '@/lib/andoruM3/compositions/renderSolidColor';
import { revokeIfBlob } from '@/lib/blobUrl';

export interface UseAndoruM3StudioOptions {
    initialImage?: MaybeRefOrGetter<string | null | undefined>;
    initialSeedColor?: MaybeRefOrGetter<string | null | undefined>;
    stationName?: MaybeRefOrGetter<string | null | undefined>;
    open?: MaybeRefOrGetter<boolean | undefined>;
}

export interface UseAndoruM3StudioEmits {
    applyBanner: (data: { file: File; dataUrl: string }) => void;
    applyLogo: (data: { file: File; dataUrl: string }) => void;
    applyBoth: (data: {
        bannerFile: File;
        bannerDataUrl: string;
        logoFile: File;
        logoDataUrl: string;
    }) => void;
    syncColor: (hex: string) => void;
}

export function useAndoruM3Studio(
    options: UseAndoruM3StudioOptions,
    emit: UseAndoruM3StudioEmits,
) {
    const { t } = useI18n();

    // Canvas & state
    const previewCanvasRef = ref<HTMLCanvasElement | null>(null);
    const isAnalyzing = ref(false);
    const isExporting = ref(false);

    // Settings
    const HEX_RE = /^#[0-9a-f]{6}$/i;
    const DEFAULT_SEED_HEX = '#7c3aed';

    const activeAspect = ref<AndoruM3WallpaperAspectRatio>('banner');
    const isDark = ref(true);
    const variant = ref<AndoruM3Variant>('expressive');
    const contrastLevel = ref<AndoruM3ContrastLevel>(0.0);
    const adaptiveBackdrop = ref<AndoruM3AdaptiveBackdropMode>('auto');
    const composition = ref<AndoruM3WallpaperComposition>('silk_aurora');
    const initialSeed = toValue(options.initialSeedColor);
    const selectedSeedHex = ref<string>(
        initialSeed && HEX_RE.test(initialSeed)
            ? initialSeed
            : DEFAULT_SEED_HEX,
    );
    const solidColorMode = ref<AndoruM3SolidColorMode>('surface');
    const customSolidHex = ref<string>(selectedSeedHex.value);
    const customBgPreviewSrc = ref<string | null>(null);
    const customBgImageEl = ref<HTMLImageElement | null>(null);
    const customBgOverlayOpacity = ref<number | null>(null);
    const randomSeed = ref<number>(Math.floor(Math.random() * 100000));
    const grainIntensity = ref<number>(0.015);
    const blurAmount = ref<number>(0);

    // Logo overlay
    const includeLogo = ref<boolean>(true);
    const logoScale = ref<number>(0.55);
    const logoElevation = ref<number>(3);
    const syncBrandColor = ref<boolean>(true);

    // Logo source mode (upload vs auto-monogram vs icon)
    const initialImg = toValue(options.initialImage);
    const logoSourceMode = ref<AndoruM3LogoSourceMode>('upload');
    const uploadedLogoSrc = ref<string | null>(initialImg || null);
    const monogramText = ref<string>(
        generateStationMonogram(toValue(options.stationName)),
    );
    const monogramEditedManually = ref<boolean>(false);
    const selectedIconId = ref<AndoruM3EmblemIconId>('radio');
    const emblemShape = ref<AndoruM3EmblemShape>('squircle');

    // Image analysis & WCAG metrics
    const logoPreviewSrc = ref<string | null>(initialImg || null);
    const logoImageEl = ref<HTMLImageElement | null>(null);
    const logoLuminance = ref<number | null>(null);
    const wcagReport = ref<AndoruM3WcagReport | null>(null);
    const extractedColors = ref<AndoruM3ExtractedColor[]>([]);
    const secondarySeedHex = ref<string | null>(null);
    const tertiarySeedHex = ref<string | null>(null);
    const hasTransparency = ref<boolean>(false);
    const isCanvasTainted = ref<boolean>(false);

    // Async lifecycle guards
    let renderRaf: number | null = null;
    let pendingReader: FileReader | null = null;
    let pendingCustomBgReader: FileReader | null = null;
    let pendingImage: HTMLImageElement | null = null;
    let pendingCustomBgImage: HTMLImageElement | null = null;
    let analysisController: AbortController | null = null;
    let disposed = false;

    // Object URLs created by this composable, revoked on unmount (M1)
    const createdBlobUrls: string[] = [];

    const currentTheme = computed<AndoruM3Theme>(() => {
        return generateAndoruM3Theme(
            selectedSeedHex.value,
            variant.value,
            contrastLevel.value,
            {
                secondarySeedHex: secondarySeedHex.value,
                tertiarySeedHex: tertiarySeedHex.value,
            },
        );
    });

    const currentRoles = computed<AndoruM3SchemeRoles>(() => {
        return isDark.value
            ? currentTheme.value.dark
            : currentTheme.value.light;
    });

    // Whether a logo is loaded and available to composite.
    const hasLogo = computed<boolean>(() => !!logoImageEl.value);

    function abortPendingReader(): void {
        if (pendingReader) {
            try {
                pendingReader.abort();
            } catch {
                // Reader may already be done.
            }

            pendingReader = null;
        }
    }

    function abortPendingCustomBgReader(): void {
        if (pendingCustomBgReader) {
            try {
                pendingCustomBgReader.abort();
            } catch {
                // Reader may already be done.
            }

            pendingCustomBgReader = null;
        }
    }

    function cancelPendingImage(): void {
        if (pendingImage) {
            pendingImage.onload = null;
            pendingImage.onerror = null;
            pendingImage.src = '';
            pendingImage = null;
        }
    }

    function cancelPendingCustomBgImage(): void {
        if (pendingCustomBgImage) {
            pendingCustomBgImage.onload = null;
            pendingCustomBgImage.onerror = null;
            pendingCustomBgImage.src = '';
            pendingCustomBgImage = null;
        }
    }

    function abortPendingAnalysis(): void {
        if (analysisController) {
            analysisController.abort();
            analysisController = null;
        }
    }

    function cancelPendingRender(): void {
        if (renderRaf !== null) {
            cancelAnimationFrame(renderRaf);
            renderRaf = null;
        }
    }

    function loadLogoElement(
        src: string | null,
    ): Promise<HTMLImageElement | null> {
        cancelPendingImage();
        logoImageEl.value = null;
        logoLuminance.value = null;
        // Only the CORS-less retry below marks the canvas tainted, per image.
        isCanvasTainted.value = false;

        if (!src) {
            wcagReport.value = null;

            return Promise.resolve(null);
        }

        return new Promise((resolve) => {
            const img = new Image();
            pendingImage = img;

            const isDataOrBlob =
                src.startsWith('data:') || src.startsWith('blob:');

            if (!isDataOrBlob) {
                img.crossOrigin = 'anonymous';
            }

            img.onload = () => {
                if (disposed) {
                    resolve(null);

                    return;
                }

                logoImageEl.value = img;
                logoLuminance.value = measureLogoLuminance(img);
                pendingImage = null;
                resolve(img);
            };

            img.onerror = () => {
                if (img.crossOrigin) {
                    img.crossOrigin = null;
                    isCanvasTainted.value = true;
                    img.src = src;

                    return;
                }

                if (!disposed) {
                    toast.error(t('radio.stations.m3_image_load_failed'));
                }

                logoImageEl.value = null;
                pendingImage = null;
                resolve(null);
            };

            img.src = src;
        });
    }

    async function runImageAnalysis(src: string): Promise<void> {
        isAnalyzing.value = true;
        abortPendingAnalysis();
        analysisController = new AbortController();
        const { signal } = analysisController;

        try {
            const result = await analyzeAndoruM3Image(src, signal);

            if (signal.aborted || disposed) {
                return;
            }

            extractedColors.value = result.colors;
            hasTransparency.value = result.hasTransparency;
            secondarySeedHex.value = result.secondarySeedHex ?? null;
            tertiarySeedHex.value = result.tertiarySeedHex ?? null;

            if (result.primarySeedHex) {
                selectedSeedHex.value = result.primarySeedHex;
            }
        } catch (err) {
            if (err instanceof DOMException && err.name === 'AbortError') {
                return;
            }

            if (!disposed) {
                toast.error(t('radio.stations.m3_image_analysis_failed'));
            }
        } finally {
            if (analysisController?.signal === signal) {
                analysisController = null;
            }

            if (!disposed) {
                isAnalyzing.value = false;
                triggerCanvasRender();
            }
        }
    }

    function handleImageUpload(event: Event): void {
        const input = event.target as HTMLInputElement;

        if (!input.files || !input.files[0]) {
            return;
        }

        const file = input.files[0];
        abortPendingReader();

        const reader = new FileReader();
        pendingReader = reader;

        const isSvg =
            file.type === 'image/svg+xml' ||
            file.name.toLowerCase().endsWith('.svg');

        reader.onload = async (e) => {
            pendingReader = null;

            if (disposed || !e.target?.result) {
                return;
            }

            try {
                let dataUrl: string;

                if (isSvg && typeof e.target.result === 'string') {
                    const normalized = normalizeSvgString(e.target.result);
                    dataUrl = svgStringToDataUrl(normalized);
                } else {
                    dataUrl = e.target.result as string;
                }

                isCanvasTainted.value = false;
                uploadedLogoSrc.value = dataUrl;
                logoSourceMode.value = 'upload';
                logoPreviewSrc.value = dataUrl;
                await loadLogoElement(dataUrl);
                await runImageAnalysis(dataUrl);
            } catch {
                if (!disposed) {
                    toast.error(t('radio.stations.m3_upload_failed'));
                }
            }
        };

        reader.onerror = () => {
            pendingReader = null;

            if (!disposed) {
                toast.error(t('radio.stations.m3_upload_failed'));
            }
        };

        if (isSvg) {
            reader.readAsText(file);
        } else {
            reader.readAsDataURL(file);
        }

        input.value = '';
    }

    function handleCustomBgUpload(event: Event): void {
        const input = event.target as HTMLInputElement;

        if (!input.files || !input.files[0]) {
            return;
        }

        const file = input.files[0];
        abortPendingCustomBgReader();

        const reader = new FileReader();
        pendingCustomBgReader = reader;

        reader.onload = (e) => {
            pendingCustomBgReader = null;

            if (disposed || typeof e.target?.result !== 'string') {
                return;
            }

            const dataUrl = e.target.result;
            customBgPreviewSrc.value = dataUrl;
            cancelPendingCustomBgImage();

            const img = new Image();
            pendingCustomBgImage = img;

            img.onload = () => {
                if (disposed) {
                    return;
                }

                customBgImageEl.value = img;
                pendingCustomBgImage = null;
                composition.value = 'custom_image';
                triggerCanvasRender();
            };

            img.onerror = () => {
                pendingCustomBgImage = null;

                if (!disposed) {
                    toast.error(t('radio.stations.m3_image_load_failed'));
                }
            };

            img.src = dataUrl;
        };

        reader.onerror = () => {
            pendingCustomBgReader = null;

            if (!disposed) {
                toast.error(t('radio.stations.m3_upload_failed'));
            }
        };

        reader.readAsDataURL(file);
        input.value = '';
    }

    async function applyGeneratedEmblem(): Promise<void> {
        if (disposed || logoSourceMode.value === 'upload') {
            return;
        }

        const colors = resolveEmblemColors(
            currentRoles.value,
            isDark.value,
            emblemShape.value,
        );
        const svg =
            logoSourceMode.value === 'monogram'
                ? buildMonogramEmblemSvg(
                      monogramText.value,
                      emblemShape.value,
                      colors,
                  )
                : buildIconEmblemSvg(
                      selectedIconId.value,
                      emblemShape.value,
                      colors,
                  );

        const dataUrl = svgStringToDataUrl(svg);
        isCanvasTainted.value = false;
        hasTransparency.value = true;
        logoPreviewSrc.value = dataUrl;
        await loadLogoElement(dataUrl);
        triggerCanvasRender();
    }

    async function setLogoSourceMode(
        mode: AndoruM3LogoSourceMode,
    ): Promise<void> {
        logoSourceMode.value = mode;

        if (mode === 'upload') {
            logoPreviewSrc.value = uploadedLogoSrc.value;

            if (uploadedLogoSrc.value) {
                await loadLogoElement(uploadedLogoSrc.value);
                await runImageAnalysis(uploadedLogoSrc.value);
            } else {
                await loadLogoElement(null);
                triggerCanvasRender();
            }

            return;
        }

        if (mode === 'monogram' && !monogramText.value.trim()) {
            monogramText.value = generateStationMonogram(
                toValue(options.stationName),
            );
        }

        await applyGeneratedEmblem();
    }

    async function autoGenerateMonogram(): Promise<void> {
        monogramEditedManually.value = false;
        monogramText.value = generateStationMonogram(
            toValue(options.stationName),
        );

        if (logoSourceMode.value !== 'monogram') {
            await setLogoSourceMode('monogram');
        } else {
            await applyGeneratedEmblem();
        }
    }

    function setMonogramText(value: string): void {
        monogramEditedManually.value = true;
        monogramText.value = value.toUpperCase().slice(0, 4);
    }

    function clearCustomBg(): void {
        abortPendingCustomBgReader();
        cancelPendingCustomBgImage();
        customBgPreviewSrc.value = null;
        customBgImageEl.value = null;
        customBgOverlayOpacity.value = null;

        if (composition.value === 'custom_image') {
            composition.value = 'silk_aurora';
        }
    }

    function buildWallpaperOptions(
        aspectRatio: AndoruM3WallpaperAspectRatio,
        withMetrics = false,
    ): AndoruM3WallpaperOptions {
        return {
            theme: currentTheme.value,
            isDark: isDark.value,
            composition: composition.value,
            aspectRatio,
            seed: randomSeed.value,
            grainIntensity: grainIntensity.value,
            blurAmount: blurAmount.value,
            solidColorMode: solidColorMode.value,
            customSolidHex: customSolidHex.value,
            customBackgroundImage: customBgImageEl.value,
            customBgOverlayOpacity: customBgOverlayOpacity.value,
            adaptiveBackdrop: adaptiveBackdrop.value,
            logoLuminance: logoLuminance.value,
            logoImage: logoImageEl.value,
            includeLogo: includeLogo.value && !!logoImageEl.value,
            logoScale: logoScale.value,
            logoElevation: logoElevation.value,
            onMetrics: withMetrics
                ? (report) => {
                      wcagReport.value = report;
                  }
                : undefined,
        };
    }

    function triggerCanvasRender(): void {
        if (disposed) {
            return;
        }

        cancelPendingRender();

        renderRaf = requestAnimationFrame(() => {
            renderRaf = null;

            if (!previewCanvasRef.value) {
                return;
            }

            renderAndoruM3WallpaperToCanvas(
                previewCanvasRef.value,
                buildWallpaperOptions(activeAspect.value, true),
            );
        });
    }

    function trackBlobUrl(url: string): void {
        createdBlobUrls.push(url);
    }

    function shuffleSeed(): void {
        randomSeed.value = Math.floor(Math.random() * 100000);
    }

    function applyRecommendedMode(): void {
        if (wcagReport.value) {
            isDark.value = wcagReport.value.recommendedIsDark;
        }
    }

    function autoAdjustSolidTone(): void {
        const currentOpts = buildWallpaperOptions(activeAspect.value);
        const currentHex = resolveSolidColorHex(currentOpts);
        const targetRatio = contrastLevel.value >= 1.0 ? 7.0 : 4.5;
        const logoLum = logoLuminance.value ?? (isDark.value ? 0.9 : 0.05);
        const adjusted = adjustSolidToneForWcag(
            currentHex,
            logoLum,
            targetRatio,
        );
        customSolidHex.value = adjusted;
        solidColorMode.value = 'custom';
    }

    function handleReset(): void {
        grainIntensity.value = 0.015;
        blurAmount.value = 0;
        composition.value = 'silk_aurora';
        variant.value = 'expressive';
        contrastLevel.value = 0.0;
        adaptiveBackdrop.value = 'auto';
        solidColorMode.value = 'surface';
        customBgOverlayOpacity.value = null;
        activeAspect.value = 'banner';
        isDark.value = true;
        includeLogo.value = true;
        logoScale.value = 0.55;
        logoElevation.value = 3;
        emblemShape.value = 'squircle';
        selectedIconId.value = 'radio';
        randomSeed.value = Math.floor(Math.random() * 100000);

        const initialSeed = toValue(options.initialSeedColor);

        if (extractedColors.value.length > 0) {
            selectedSeedHex.value = extractedColors.value[0].hex;
        } else if (initialSeed && HEX_RE.test(initialSeed)) {
            selectedSeedHex.value = initialSeed;
        } else {
            selectedSeedHex.value = DEFAULT_SEED_HEX;
        }

        customSolidHex.value = selectedSeedHex.value;
    }

    async function handleApplyBanner(): Promise<void> {
        if (includeLogo.value && logoImageEl.value && isCanvasTainted.value) {
            toast.error(t('radio.stations.m3_cors_export_failed'));

            return;
        }

        isExporting.value = true;

        try {
            const wallpaperOptions = buildWallpaperOptions('banner');

            const file = await generateAndoruM3WallpaperFile(
                wallpaperOptions,
                'station-banner.webp',
                'image/webp',
                0.92,
            );
            const dataUrl = URL.createObjectURL(file);
            trackBlobUrl(dataUrl);

            emit.applyBanner({ file, dataUrl });

            if (syncBrandColor.value) {
                emit.syncColor(currentTheme.value.brandSyncHex);
            }
        } catch (err) {
            if (!disposed) {
                if (
                    err instanceof DOMException &&
                    err.name === 'SecurityError'
                ) {
                    toast.error(t('radio.stations.m3_cors_export_failed'));
                } else {
                    toast.error(t('radio.stations.m3_export_failed'));
                }
            }
        } finally {
            if (!disposed) {
                isExporting.value = false;
            }
        }
    }

    async function handleApplyLogo(): Promise<void> {
        if (includeLogo.value && logoImageEl.value && isCanvasTainted.value) {
            toast.error(t('radio.stations.m3_cors_export_failed'));

            return;
        }

        isExporting.value = true;

        try {
            const wallpaperOptions = buildWallpaperOptions('logo');

            const file = await generateAndoruM3WallpaperFile(
                wallpaperOptions,
                'station-logo.webp',
                'image/webp',
                0.92,
            );
            const dataUrl = URL.createObjectURL(file);
            trackBlobUrl(dataUrl);

            emit.applyLogo({ file, dataUrl });

            if (syncBrandColor.value) {
                emit.syncColor(currentTheme.value.brandSyncHex);
            }
        } catch (err) {
            if (!disposed) {
                if (
                    err instanceof DOMException &&
                    err.name === 'SecurityError'
                ) {
                    toast.error(t('radio.stations.m3_cors_export_failed'));
                } else {
                    toast.error(t('radio.stations.m3_export_failed'));
                }
            }
        } finally {
            if (!disposed) {
                isExporting.value = false;
            }
        }
    }

    async function handleApplyBoth(): Promise<void> {
        if (includeLogo.value && logoImageEl.value && isCanvasTainted.value) {
            toast.error(t('radio.stations.m3_cors_export_failed'));

            return;
        }

        isExporting.value = true;

        try {
            const bannerOptions = buildWallpaperOptions('banner');
            const bannerFile = await generateAndoruM3WallpaperFile(
                bannerOptions,
                'station-banner.webp',
                'image/webp',
                0.92,
            );
            const bannerDataUrl = URL.createObjectURL(bannerFile);
            trackBlobUrl(bannerDataUrl);

            const logoOptions = buildWallpaperOptions('logo');
            const logoFile = await generateAndoruM3WallpaperFile(
                logoOptions,
                'station-logo.webp',
                'image/webp',
                0.92,
            );
            const logoDataUrl = URL.createObjectURL(logoFile);
            trackBlobUrl(logoDataUrl);

            emit.applyBoth({
                bannerFile,
                bannerDataUrl,
                logoFile,
                logoDataUrl,
            });

            if (syncBrandColor.value) {
                emit.syncColor(currentTheme.value.brandSyncHex);
            }
        } catch (err) {
            if (!disposed) {
                if (
                    err instanceof DOMException &&
                    err.name === 'SecurityError'
                ) {
                    toast.error(t('radio.stations.m3_cors_export_failed'));
                } else {
                    toast.error(t('radio.stations.m3_export_failed'));
                }
            }
        } finally {
            if (!disposed) {
                isExporting.value = false;
            }
        }
    }

    async function handleDownloadWebp(): Promise<void> {
        if (includeLogo.value && logoImageEl.value && isCanvasTainted.value) {
            toast.error(t('radio.stations.m3_cors_export_failed'));

            return;
        }

        isExporting.value = true;

        try {
            const wallpaperOptions = buildWallpaperOptions(activeAspect.value);

            const blob = await generateAndoruM3WallpaperBlob(
                wallpaperOptions,
                'image/webp',
                0.95,
            );
            const url = URL.createObjectURL(blob);
            trackBlobUrl(url);
            const a = document.createElement('a');
            a.href = url;
            a.download = `andorum3-wallpaper-${activeAspect.value}-${composition.value}.webp`;
            document.body.appendChild(a);
            a.click();
            a.remove();

            // Defer revocation so the browser has started the download.
            window.setTimeout(() => {
                URL.revokeObjectURL(url);
            }, 0);
        } catch (err) {
            if (!disposed) {
                if (
                    err instanceof DOMException &&
                    err.name === 'SecurityError'
                ) {
                    toast.error(t('radio.stations.m3_cors_export_failed'));
                } else {
                    toast.error(t('radio.stations.m3_export_failed'));
                }
            }
        } finally {
            if (!disposed) {
                isExporting.value = false;
            }
        }
    }

    // Watchers to trigger re-render on any parameter change.
    // Debounce so slider drags don't paint a full canvas every frame.
    let renderDebounce: ReturnType<typeof setTimeout> | null = null;

    function scheduleRender(): void {
        if (renderDebounce !== null) {
            clearTimeout(renderDebounce);
        }

        renderDebounce = setTimeout(() => {
            renderDebounce = null;
            triggerCanvasRender();
        }, 24);
    }

    function cancelScheduledRender(): void {
        if (renderDebounce !== null) {
            clearTimeout(renderDebounce);
            renderDebounce = null;
        }
    }

    watch(
        [
            selectedSeedHex,
            variant,
            contrastLevel,
            adaptiveBackdrop,
            composition,
            solidColorMode,
            customSolidHex,
            customBgOverlayOpacity,
            activeAspect,
            isDark,
            randomSeed,
            grainIntensity,
            blurAmount,
            includeLogo,
            logoScale,
            logoElevation,
        ],
        () => {
            scheduleRender();
        },
    );

    // Re-render whenever the dialog opens (canvas mounts lazily)
    watch(
        () => toValue(options.open),
        async (isOpen) => {
            if (isOpen) {
                await nextTick();
                triggerCanvasRender();
            }
        },
    );

    // Watch previewCanvasRef so whenever canvas element mounts, we render immediately
    watch(previewCanvasRef, (canvas) => {
        if (canvas) {
            triggerCanvasRender();
        }
    });

    // Regenerate SVG emblem when monogram/icon/shape/palette/theme changes
    watch(
        [monogramText, selectedIconId, emblemShape, currentRoles, isDark],
        () => {
            if (logoSourceMode.value !== 'upload') {
                void applyGeneratedEmblem();
            }
        },
    );

    // Keep auto-generated monogram in sync with stationName until user edits it
    watch(
        () => toValue(options.stationName),
        (nextName) => {
            if (!monogramEditedManually.value) {
                monogramText.value = generateStationMonogram(nextName);
            }
        },
    );

    // React to dialog opening and initial image changes
    watch(
        () => toValue(options.initialImage),
        async (initialSrc) => {
            if (disposed) {
                return;
            }

            await nextTick();
            uploadedLogoSrc.value = initialSrc || null;

            if (initialSrc) {
                logoSourceMode.value = 'upload';
                logoPreviewSrc.value = initialSrc;
                await loadLogoElement(initialSrc);
                await runImageAnalysis(initialSrc);
            } else if (toValue(options.stationName)?.trim()) {
                logoSourceMode.value = 'monogram';
                monogramEditedManually.value = false;
                monogramText.value = generateStationMonogram(
                    toValue(options.stationName),
                );
                await applyGeneratedEmblem();
            } else {
                logoSourceMode.value = 'upload';
                logoPreviewSrc.value = null;
                logoImageEl.value = null;
                triggerCanvasRender();
            }
        },
        { immediate: true },
    );

    onMounted(() => {
        triggerCanvasRender();
    });

    onUnmounted(() => {
        disposed = true;
        cancelPendingRender();
        cancelScheduledRender();
        abortPendingReader();
        abortPendingCustomBgReader();
        cancelPendingImage();
        cancelPendingCustomBgImage();
        abortPendingAnalysis();

        for (const url of createdBlobUrls) {
            revokeIfBlob(url);
        }

        createdBlobUrls.length = 0;
        logoImageEl.value = null;
        customBgImageEl.value = null;
    });

    return {
        previewCanvasRef,
        isAnalyzing,
        isExporting,
        isCanvasTainted,
        activeAspect,
        isDark,
        variant,
        contrastLevel,
        adaptiveBackdrop,
        composition,
        selectedSeedHex,
        solidColorMode,
        customSolidHex,
        customBgPreviewSrc,
        customBgImageEl,
        customBgOverlayOpacity,
        randomSeed,
        grainIntensity,
        blurAmount,
        includeLogo,
        logoScale,
        logoElevation,
        syncBrandColor,
        logoSourceMode,
        monogramText,
        selectedIconId,
        emblemShape,
        logoPreviewSrc,
        logoImageEl,
        logoLuminance,
        wcagReport,
        extractedColors,
        hasTransparency,
        currentTheme,
        currentRoles,
        hasLogo,
        setLogoSourceMode,
        autoGenerateMonogram,
        setMonogramText,
        loadLogoElement,
        runImageAnalysis,
        handleImageUpload,
        handleCustomBgUpload,
        clearCustomBg,
        triggerCanvasRender,
        shuffleSeed,
        applyRecommendedMode,
        autoAdjustSolidTone,
        handleReset,
        handleApplyBanner,
        handleApplyLogo,
        handleApplyBoth,
        handleDownloadWebp,
    };
}

export type UseAndoruM3StudioReturn = ReturnType<typeof useAndoruM3Studio>;
