import type { DynamicScheme, Hct } from '@material/material-color-utilities';
import {
    SchemeExpressive,
    SchemeFruitSalad,
    SchemeRainbow,
    SchemeTonalSpot,
    SchemeVibrant,
} from '@material/material-color-utilities';
import type { AndoruM3Variant } from './andoruM3Scheme';

export function createDynamicScheme(
    hct: Hct,
    variant: AndoruM3Variant,
    isDark: boolean,
    contrastLevel: number,
): DynamicScheme {
    switch (variant) {
        case 'expressive':
            return new SchemeExpressive(hct, isDark, contrastLevel);
        case 'vibrant':
            return new SchemeVibrant(hct, isDark, contrastLevel);
        case 'fruit_salad':
            return new SchemeFruitSalad(hct, isDark, contrastLevel);
        case 'rainbow':
            return new SchemeRainbow(hct, isDark, contrastLevel);
        case 'tonal_spot':
            return new SchemeTonalSpot(hct, isDark, contrastLevel);
        default:
            return new SchemeExpressive(hct, isDark, contrastLevel);
    }
}
