import { usePage } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { baseColorsData, accentColorsData } from '@/lib/themes-data';
import type { ThemeColor, BaseColor, RadiusSize } from '@/lib/themes-data';

export function useTheme() {
    const page = usePage();
    const siteSettings = computed(() => (page.props as any).siteSettings || {});

    const theme = ref<ThemeColor>(
        (siteSettings.value.theme as ThemeColor) || 'xlocal',
    );
    const baseColor = ref<BaseColor>(
        (siteSettings.value.base_color as BaseColor) || 'xlocal',
    );
    const radius = ref<RadiusSize>(
        (siteSettings.value.radius as RadiusSize) || '0.5',
    );

    // Keep state in sync with server shared siteSettings when saved
    watch(
        () => siteSettings.value,
        (newVal) => {
            if (newVal) {
                theme.value = (newVal.theme as ThemeColor) || 'xlocal';
                baseColor.value = (newVal.base_color as BaseColor) || 'xlocal';
                radius.value = (newVal.radius as RadiusSize) || '0.5';
            }
        },
        { deep: true },
    );

    const updateStyle = (t: ThemeColor, b: BaseColor, r: RadiusSize) => {
        if (typeof window === 'undefined') {
            return;
        }

        const styleEl = document.getElementById('dynamic-theme-vars');

        if (!styleEl) {
            return;
        }

        const basePalette = baseColorsData[b] ?? baseColorsData.xlocal;
        const accentPalette = accentColorsData[t] ?? accentColorsData.xlocal;

        const lightVars = {
            ...basePalette.light,
            ...accentPalette.light,
        };
        const darkVars = {
            ...basePalette.dark,
            ...accentPalette.dark,
        };

        let css = `:root {\n`;
        Object.entries(lightVars).forEach(([k, v]) => {
            const formattedVal =
                v.includes('%') && !v.includes('hsl') ? `hsl(${v})` : v;
            css += `    ${k}: ${formattedVal};\n`;
        });
        css += `    --radius: ${r}rem;\n`;
        css += `}\n\n.dark {\n`;
        Object.entries(darkVars).forEach(([k, v]) => {
            const formattedVal =
                v.includes('%') && !v.includes('hsl') ? `hsl(${v})` : v;
            css += `    ${k}: ${formattedVal};\n`;
        });
        css += `    --radius: ${r}rem;\n}`;

        styleEl.textContent = css;
    };

    // Watch settings and update DOM styles immediately for live preview
    watch([theme, baseColor, radius], ([t, b, r]) => {
        updateStyle(t, b, r);
    });

    return {
        theme,
        baseColor,
        radius,
        updateStyle,
    };
}
