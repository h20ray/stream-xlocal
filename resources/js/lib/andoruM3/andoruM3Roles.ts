import {
    Hct,
    hexFromArgb,
    MaterialDynamicColors,
} from '@material/material-color-utilities';
import type { DynamicScheme } from '@material/material-color-utilities';
import type { AndoruM3ColorRole, AndoruM3SchemeRoles } from './andoruM3Scheme';

export function resolveRole(
    dynamicColor: { getArgb: (s: DynamicScheme) => number },
    scheme: DynamicScheme,
): AndoruM3ColorRole {
    const argb = dynamicColor.getArgb(scheme);
    const hex = hexFromArgb(argb);
    const hct = Hct.fromInt(argb);

    return {
        hex,
        argb,
        hct: {
            hue: Math.round(hct.hue),
            chroma: Math.round(hct.chroma),
            tone: Math.round(hct.tone),
        },
    };
}

export function extractRoles(scheme: DynamicScheme): AndoruM3SchemeRoles {
    return {
        primary: resolveRole(MaterialDynamicColors.primary, scheme),
        onPrimary: resolveRole(MaterialDynamicColors.onPrimary, scheme),
        primaryContainer: resolveRole(
            MaterialDynamicColors.primaryContainer,
            scheme,
        ),
        onPrimaryContainer: resolveRole(
            MaterialDynamicColors.onPrimaryContainer,
            scheme,
        ),

        secondary: resolveRole(MaterialDynamicColors.secondary, scheme),
        onSecondary: resolveRole(MaterialDynamicColors.onSecondary, scheme),
        secondaryContainer: resolveRole(
            MaterialDynamicColors.secondaryContainer,
            scheme,
        ),
        onSecondaryContainer: resolveRole(
            MaterialDynamicColors.onSecondaryContainer,
            scheme,
        ),

        tertiary: resolveRole(MaterialDynamicColors.tertiary, scheme),
        onTertiary: resolveRole(MaterialDynamicColors.onTertiary, scheme),
        tertiaryContainer: resolveRole(
            MaterialDynamicColors.tertiaryContainer,
            scheme,
        ),
        onTertiaryContainer: resolveRole(
            MaterialDynamicColors.onTertiaryContainer,
            scheme,
        ),

        background: resolveRole(MaterialDynamicColors.background, scheme),
        onBackground: resolveRole(MaterialDynamicColors.onBackground, scheme),

        surface: resolveRole(MaterialDynamicColors.surface, scheme),
        surfaceDim: resolveRole(MaterialDynamicColors.surfaceDim, scheme),
        surfaceBright: resolveRole(MaterialDynamicColors.surfaceBright, scheme),
        surfaceContainerLowest: resolveRole(
            MaterialDynamicColors.surfaceContainerLowest,
            scheme,
        ),
        surfaceContainerLow: resolveRole(
            MaterialDynamicColors.surfaceContainerLow,
            scheme,
        ),
        surfaceContainer: resolveRole(
            MaterialDynamicColors.surfaceContainer,
            scheme,
        ),
        surfaceContainerHigh: resolveRole(
            MaterialDynamicColors.surfaceContainerHigh,
            scheme,
        ),
        surfaceContainerHighest: resolveRole(
            MaterialDynamicColors.surfaceContainerHighest,
            scheme,
        ),
        onSurface: resolveRole(MaterialDynamicColors.onSurface, scheme),
        onSurfaceVariant: resolveRole(
            MaterialDynamicColors.onSurfaceVariant,
            scheme,
        ),

        outline: resolveRole(MaterialDynamicColors.outline, scheme),
        outlineVariant: resolveRole(
            MaterialDynamicColors.outlineVariant,
            scheme,
        ),
        shadow: resolveRole(MaterialDynamicColors.shadow, scheme),
        scrim: resolveRole(MaterialDynamicColors.scrim, scheme),
    };
}
