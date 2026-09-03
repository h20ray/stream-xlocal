import { describe, expect, it, vi } from 'vitest';
import { effectScope } from 'vue';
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
    }),
}));

vi.mock('@/lib/andoruM3/andoruM3Scheme', () => ({
    generateAndoruM3Theme: vi.fn().mockReturnValue({
        seedHex: '#7c3aed',
        variant: 'expressive',
        light: {
            primary: { hex: '#7c3aed' },
        },
        dark: {
            primary: { hex: '#7c3aed' },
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

describe('useAndoruM3Studio', () => {
    it('initializes default state and responds to seed shuffling', () => {
        const studio = useAndoruM3Studio(
            { initialSeedColor: '#ff0000' },
            {
                applyBanner: () => {},
                applyLogo: () => {},
                applyBoth: () => {},
                syncColor: () => {},
            },
        );

        expect(studio.selectedSeedHex.value).toBe('#ff0000');
        expect(studio.variant.value).toBe('expressive');
        expect(studio.isDark.value).toBe(true);

        studio.shuffleSeed();
        expect(typeof studio.randomSeed.value).toBe('number');
    });

    it('emits a file and blob dataUrl when applying banner', async () => {
        const scope = effectScope();
        const emitted: { file?: File; dataUrl?: string } = {};

        const studio = scope.run(() =>
            useAndoruM3Studio(
                {},
                {
                    applyBanner: (data) => {
                        emitted.file = data.file;
                        emitted.dataUrl = data.dataUrl;
                    },
                    applyLogo: () => {},
                    applyBoth: () => {},
                    syncColor: () => {},
                },
            ),
        );

        await studio!.handleApplyBanner();

        expect(emitted.file).toBeInstanceOf(File);
        expect(emitted.dataUrl).toMatch(/^blob:/);

        revokeIfBlob(emitted.dataUrl);
        scope.stop();
    });

    it('resets studio settings to defaults upon handleReset', () => {
        const studio = useAndoruM3Studio(
            { initialSeedColor: '#123456' },
            {
                applyBanner: () => {},
                applyLogo: () => {},
                applyBoth: () => {},
                syncColor: () => {},
            },
        );

        studio.grainIntensity.value = 0.3;
        studio.blurAmount.value = 20;
        studio.variant.value = 'rainbow';

        studio.handleReset();

        expect(studio.grainIntensity.value).toBe(0);
        expect(studio.blurAmount.value).toBe(0);
        expect(studio.variant.value).toBe('expressive');
        expect(studio.selectedSeedHex.value).toBe('#123456');
    });

    it('triggers canvas render when previewCanvasRef is assigned', async () => {
        const { renderAndoruM3WallpaperToCanvas } =
            await import('@/lib/andoruM3/andoruM3WallpaperEngine');
        vi.mocked(renderAndoruM3WallpaperToCanvas).mockClear();

        const studio = useAndoruM3Studio(
            { open: true },
            {
                applyBanner: () => {},
                applyLogo: () => {},
                applyBoth: () => {},
                syncColor: () => {},
            },
        );

        const canvas = document.createElement('canvas');
        studio.previewCanvasRef.value = canvas;

        await new Promise((r) => setTimeout(r, 60));

        expect(renderAndoruM3WallpaperToCanvas).toHaveBeenCalledWith(
            canvas,
            expect.objectContaining({
                isDark: true,
                composition: 'fluid_blobs',
            }),
        );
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
