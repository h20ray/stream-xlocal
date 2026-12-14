import type {
    AndoruM3WallpaperComposition,
    AndoruM3WallpaperOptions,
} from '../andoruM3WallpaperEngine';
import { renderBentoMosaic } from './renderBentoMosaic';
import { renderCustomImage } from './renderCustomImage';
import { renderEditorialGeometric } from './renderEditorialGeometric';
import { renderFluidRibbons } from './renderFluidRibbons';
import { renderMinimalistMesh } from './renderMinimalistMesh';
import { renderPrismGlass } from './renderPrismGlass';
import { renderSilkAurora } from './renderSilkAurora';
import { renderSolidColor } from './renderSolidColor';
import { renderStudioSpotlight } from './renderStudioSpotlight';
import { renderTopographicContour } from './renderTopographicContour';

export type CompositionRenderer = (
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
) => void;

export const COMPOSITION_RENDERERS: Record<
    AndoruM3WallpaperComposition,
    CompositionRenderer
> = {
    solid_color: renderSolidColor,
    custom_image: renderCustomImage,
    silk_aurora: renderSilkAurora,
    fluid_ribbons: renderFluidRibbons,
    bento_mosaic: renderBentoMosaic,
    topographic_contour: renderTopographicContour,
    studio_spotlight: renderStudioSpotlight,
    editorial_geometric: renderEditorialGeometric,
    prism_glass: renderPrismGlass,
    minimalist_mesh: renderMinimalistMesh,
};

export function renderAndoruM3Composition(
    composition: AndoruM3WallpaperComposition,
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const renderer = COMPOSITION_RENDERERS[composition] ?? renderSilkAurora;
    renderer(ctx, width, height, options, prng);
}
