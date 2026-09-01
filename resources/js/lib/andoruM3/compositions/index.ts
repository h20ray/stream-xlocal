import type {
    AndoruM3WallpaperComposition,
    AndoruM3WallpaperOptions,
} from '../andoruM3WallpaperEngine';
import { renderAbstractCollage } from './renderAbstractCollage';
import { renderAuraGlow } from './renderAuraGlow';
import { renderBentoMosaic } from './renderBentoMosaic';
import { renderCosmicNebula } from './renderCosmicNebula';
import { renderCyberGrid } from './renderCyberGrid';
import { renderExpressiveWaves } from './renderExpressiveWaves';
import { renderFluidBlobs } from './renderFluidBlobs';
import { renderGeometricShapes } from './renderGeometricShapes';
import { renderGlassOrbs } from './renderGlassOrbs';
import { renderLiquidRipple } from './renderLiquidRipple';
import { renderMinimalistMesh } from './renderMinimalistMesh';
import { renderPrismaticCaustics } from './renderPrismaticCaustics';
import { renderRadialSunburst } from './renderRadialSunburst';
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
    fluid_blobs: renderFluidBlobs,
    aura_glow: renderAuraGlow,
    expressive_waves: renderExpressiveWaves,
    bento_mosaic: renderBentoMosaic,
    minimalist_mesh: renderMinimalistMesh,
    geometric_shapes: renderGeometricShapes,
    cosmic_nebula: renderCosmicNebula,
    prismatic_caustics: renderPrismaticCaustics,
    topographic_contour: renderTopographicContour,
    radial_sunburst: renderRadialSunburst,
    cyber_grid: renderCyberGrid,
    abstract_collage: renderAbstractCollage,
    liquid_ripple: renderLiquidRipple,
    glass_orbs: renderGlassOrbs,
};

export function renderAndoruM3Composition(
    composition: AndoruM3WallpaperComposition,
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const renderer = COMPOSITION_RENDERERS[composition] ?? renderFluidBlobs;
    renderer(ctx, width, height, options, prng);
}
