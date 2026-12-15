import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, nextTick } from 'vue';
import { generateAndoruM3WallpaperFile } from '@/lib/andoruM3/andoruM3Export';
import type * as WallpaperEngineModule from '@/lib/andoruM3/andoruM3WallpaperEngine';
import { revokeIfBlob } from '@/lib/blobUrl';
import { useAndoruM3Studio } from '@/pages/radio/composables/useAndoruM3Studio';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

vi.mock('vue-sonner', () => ({
    toast: {
        error: vi.fn(),
    },
}));

vi.mock('@/lib/andoruM3/andoruM3ColorExtractor', () => ({
    analyzeAndoruM3Image: vi.fn().mockResolvedValue({
        colors: [{ hex: '#00c853' }],
        hasTransparency: false,
        primarySeedHex: '#00c853',
        secondarySeedHex: '#ff6d00',
        tertiarySeedHex: '#2979ff',
    }),
}));

vi.mock('@/lib/andoruM3/andoruM3Scheme', () => ({
    generateAndoruM3Theme: vi.fn().mockReturnValue({
        seedHex: '#7c3aed',
        brandSyncHex: '#5b21b6',
        variant: 'expressive',
        contrastLevel: 0.0,
        light: {
            primary: { hex: '#5b21b6' },
            surface: { hex: '#fef7ff' },
            primaryContainer: { hex: '#eaddff' },
        },
        dark: {
            primary: { hex: '#d0bcff' },
            surface: { hex: '#141218' },
            primaryContainer: { hex: '#4f378b' },
        },
        artistic: {
            light: { deep: '#3b0764' },
            dark: { deep: '#2e1065' },
        },
        palettes: {},
    }),
}));

vi.mock('@/lib/andoruM3/andoruM3WallpaperEngine', async () => {
    const actual = await vi.importActual<typeof WallpaperEngineModule>(
        '@/lib/andoruM3/andoruM3WallpaperEngine',
    );

    return {
        ...actual,
        renderAndoruM3WallpaperToCanvas: vi.fn(),
    };
});

vi.mock('@/lib/andoruM3/andoruM3Export', () => ({
    generateAndoruM3WallpaperFile: vi
        .fn()
        .mockResolvedValue(
            new File(['test'], 'station-banner.webp', { type: 'image/webp' }),
        ),
}));

function createStudio(
    options: Parameters<typeof useAndoruM3Studio>[0] = {},
    emits: Parameters<typeof useAndoruM3Studio>[1] = {
        applyBanner: () => {},
        applyLogo: () => {},
        applyBoth: () => {},
        syncColor: () => {},
    },
) {
    let studio!: ReturnType<typeof useAndoruM3Studio>;
    const Comp = defineComponent({
        setup() {
            studio = useAndoruM3Studio(options, emits);

            return () => null;
        },
    });
    const wrapper = mount(Comp);

    return { studio, wrapper };
}

describe('useAndoruM3Studio', () => {
    it('initializes default state and responds to seed shuffling', () => {
        const { studio, wrapper } = createStudio({
            initialSeedColor: '#ff0000',
        });

        expect(studio.selectedSeedHex.value).toBe('#ff0000');
        expect(studio.variant.value).toBe('expressive');
        expect(studio.composition.value).toBe('silk_aurora');
        expect(studio.grainIntensity.value).toBe(0.015);
        expect(studio.contrastLevel.value).toBe(0.0);
        expect(studio.adaptiveBackdrop.value).toBe('auto');
        expect(studio.isDark.value).toBe(true);

        studio.shuffleSeed();
        expect(typeof studio.randomSeed.value).toBe('number');
        wrapper.unmount();
    });

    it('emits file, blob dataUrl, and WCAG-safe brandSyncHex when applying banner', async () => {
        const emitted: { file?: File; dataUrl?: string; synced?: string } = {};

        const { studio, wrapper } = createStudio(
            {},
            {
                applyBanner: (data) => {
                    emitted.file = data.file;
                    emitted.dataUrl = data.dataUrl;
                },
                applyLogo: () => {},
                applyBoth: () => {},
                syncColor: (hex) => {
                    emitted.synced = hex;
                },
            },
        );

        await studio.handleApplyBanner();

        expect(emitted.file).toBeInstanceOf(File);
        expect(emitted.dataUrl).toMatch(/^blob:/);
        expect(emitted.synced).toBe('#5b21b6');

        revokeIfBlob(emitted.dataUrl);
        wrapper.unmount();
    });

    it('merges logo into banner options when logoImageEl exists and includeLogo is true', async () => {
        const mockGenerate = vi.mocked(generateAndoruM3WallpaperFile);
        mockGenerate.mockClear();

        const { studio, wrapper } = createStudio();
        await nextTick();

        const fakeImg = new Image();
        studio.logoImageEl.value = fakeImg;
        studio.includeLogo.value = true;
        studio.logoScale.value = 0.65;
        studio.logoElevation.value = 4;

        await studio.handleApplyBanner();

        expect(mockGenerate).toHaveBeenCalledTimes(1);
        const [options, filename, mime, quality] = mockGenerate.mock.calls[0];
        expect(options.aspectRatio).toBe('banner');
        expect(options.includeLogo).toBe(true);
        expect(options.logoImage).toBe(fakeImg);
        expect(options.logoScale).toBe(0.65);
        expect(options.logoElevation).toBe(4);
        expect(filename).toBe('station-banner.webp');
        expect(mime).toBe('image/webp');
        expect(quality).toBe(0.92);
        wrapper.unmount();
    });

    it('omits logo from banner options when includeLogo is toggled off', async () => {
        const mockGenerate = vi.mocked(generateAndoruM3WallpaperFile);
        mockGenerate.mockClear();

        const { studio, wrapper } = createStudio();
        await nextTick();

        const fakeImg = new Image();
        studio.logoImageEl.value = fakeImg;
        studio.includeLogo.value = false;

        await studio.handleApplyBanner();

        expect(mockGenerate).toHaveBeenCalledTimes(1);
        const [options] = mockGenerate.mock.calls[0];
        expect(options.aspectRatio).toBe('banner');
        expect(options.includeLogo).toBe(false);
        wrapper.unmount();
    });

    it('merges logo into banner when calling handleApplyBoth with includeLogo enabled', async () => {
        const mockGenerate = vi.mocked(generateAndoruM3WallpaperFile);
        mockGenerate.mockClear();

        const { studio, wrapper } = createStudio();
        await nextTick();

        const fakeImg = new Image();
        studio.logoImageEl.value = fakeImg;
        studio.includeLogo.value = true;
        studio.logoScale.value = 0.7;

        await studio.handleApplyBoth();

        expect(mockGenerate).toHaveBeenCalledTimes(2);

        const [bannerOpts, bannerFilename] = mockGenerate.mock.calls[0];
        expect(bannerOpts.aspectRatio).toBe('banner');
        expect(bannerOpts.includeLogo).toBe(true);
        expect(bannerOpts.logoImage).toBe(fakeImg);
        expect(bannerOpts.logoScale).toBe(0.7);
        expect(bannerFilename).toBe('station-banner.webp');

        const [logoOpts, logoFilename] = mockGenerate.mock.calls[1];
        expect(logoOpts.aspectRatio).toBe('logo');
        expect(logoOpts.includeLogo).toBe(true);
        expect(logoOpts.logoImage).toBe(fakeImg);
        expect(logoOpts.logoScale).toBe(0.7);
        expect(logoFilename).toBe('station-logo.webp');
        wrapper.unmount();
    });

    it('blocks export and toasts warning if canvas is tainted and includeLogo is true', async () => {
        const { toast } = await import('vue-sonner');
        const mockGenerate = vi.mocked(generateAndoruM3WallpaperFile);
        mockGenerate.mockClear();

        const { studio, wrapper } = createStudio();
        const fakeImg = new Image();
        studio.logoImageEl.value = fakeImg;
        studio.includeLogo.value = true;
        studio.isCanvasTainted.value = true;

        await studio.handleApplyBanner();

        expect(mockGenerate).not.toHaveBeenCalled();
        expect(toast.error).toHaveBeenCalledWith(
            'radio.stations.m3_cors_export_failed',
        );
        wrapper.unmount();
    });

    it('allows banner export if includeLogo is false even when canvas is marked tainted', async () => {
        const mockGenerate = vi.mocked(generateAndoruM3WallpaperFile);
        mockGenerate.mockClear();

        const { studio, wrapper } = createStudio();
        const fakeImg = new Image();
        studio.logoImageEl.value = fakeImg;
        studio.includeLogo.value = false;
        studio.isCanvasTainted.value = true;

        await studio.handleApplyBanner();

        expect(mockGenerate).toHaveBeenCalledTimes(1);
        wrapper.unmount();
    });

    it('resets studio settings to defaults upon handleReset', () => {
        const { studio, wrapper } = createStudio({
            initialSeedColor: '#123456',
        });

        studio.grainIntensity.value = 0.04;
        studio.blurAmount.value = 20;
        studio.variant.value = 'rainbow';
        studio.contrastLevel.value = 1.0;
        studio.adaptiveBackdrop.value = 'off';

        studio.handleReset();

        expect(studio.grainIntensity.value).toBe(0.015);
        expect(studio.blurAmount.value).toBe(0);
        expect(studio.variant.value).toBe('expressive');
        expect(studio.composition.value).toBe('silk_aurora');
        expect(studio.contrastLevel.value).toBe(0.0);
        expect(studio.adaptiveBackdrop.value).toBe('auto');
        expect(studio.selectedSeedHex.value).toBe('#123456');
        wrapper.unmount();
    });

    it('applies recommended dark/light mode from wcagReport', () => {
        const { studio, wrapper } = createStudio();

        studio.isDark.value = true;
        studio.wcagReport.value = {
            ratio: 1.8,
            level: 'FAIL',
            passesAA: false,
            recommendedIsDark: false,
            backdropApplied: false,
            regionStdDev: 0.05,
        };

        studio.applyRecommendedMode();
        expect(studio.isDark.value).toBe(false);
        wrapper.unmount();
    });

    it('triggers canvas render when previewCanvasRef is assigned', async () => {
        const { renderAndoruM3WallpaperToCanvas } =
            await import('@/lib/andoruM3/andoruM3WallpaperEngine');
        vi.mocked(renderAndoruM3WallpaperToCanvas).mockClear();

        const { studio, wrapper } = createStudio({ open: true });

        const canvas = document.createElement('canvas');
        studio.previewCanvasRef.value = canvas;

        await new Promise((r) => setTimeout(r, 60));

        expect(renderAndoruM3WallpaperToCanvas).toHaveBeenCalledWith(
            canvas,
            expect.objectContaining({
                isDark: true,
                composition: 'silk_aurora',
            }),
        );
        wrapper.unmount();
    });

    it('auto-generates a monogram emblem when initialImage is absent and stationName is provided', async () => {
        const { studio, wrapper } = createStudio({
            stationName: 'Gen KU',
        });

        await nextTick();
        await nextTick();

        expect(studio.logoSourceMode.value).toBe('monogram');
        expect(studio.monogramText.value).toBe('GKU');
        expect(studio.logoPreviewSrc.value).toContain('data:image/svg+xml');
        expect(studio.hasTransparency.value).toBe(true);

        studio.setMonogramText('abcd');
        expect(studio.monogramText.value).toBe('ABCD');

        await studio.setLogoSourceMode('icon');
        expect(studio.logoSourceMode.value).toBe('icon');
        expect(studio.logoPreviewSrc.value).toContain('data:image/svg+xml');

        await studio.setLogoSourceMode('upload');
        expect(studio.logoSourceMode.value).toBe('upload');
        expect(studio.logoPreviewSrc.value).toBeNull();

        wrapper.unmount();
    });
});

describe('revokeIfBlob', () => {
    it('revokes only blob URLs', () => {
        const revokeSpy = vi.spyOn(URL, 'revokeObjectURL');
        const blob = new Blob(['x']);
        const blobUrl = URL.createObjectURL(blob);
        const dataUrl = 'data:image/png;base64,abc';
        const httpUrl = 'https://example.com/img.png';

        revokeIfBlob(dataUrl);
        revokeIfBlob(httpUrl);
        revokeIfBlob(null);
        revokeIfBlob(undefined);

        expect(revokeSpy).not.toHaveBeenCalled();

        revokeIfBlob(blobUrl);
        expect(revokeSpy).toHaveBeenCalledWith(blobUrl);

        revokeSpy.mockRestore();
    });
});
