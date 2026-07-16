import { computed, ref, watch } from 'vue';
import { state } from './usePlayerStore';

const artworkColor = ref<string | null>(null);
const brandAccent = computed(() => state.station?.primaryColor ?? null);
const brandSecondary = computed(() => state.station?.secondaryColor ?? null);

function readCssVar(name: string): string {
    if (typeof document === 'undefined') {
        return '';
    }

    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

function extractDominantColor(url: string): Promise<string | null> {
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';

        img.onload = () => {
            try {
                const canvas = document.createElement('canvas');
                canvas.width = 1;
                canvas.height = 1;
                const ctx = canvas.getContext('2d');

                if (!ctx) {
                    resolve(null);

                    return;
                }

                ctx.drawImage(img, 0, 0, 1, 1);
                const [r, g, b] = Array.from(ctx.getImageData(0, 0, 1, 1).data);
                resolve(`#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${b.toString(16).padStart(2, '0')}`);
            } catch {
                resolve(null);
            }
        };

        img.onerror = () => resolve(null);
        img.src = url;
    });
}

// Watch artwork URL changes and extract color
watch(
    () => state.metadata.artworkUrl,
    async (url) => {
        if (!url) {
            artworkColor.value = null;

            return;
        }

        const color = await extractDominantColor(url);

        // Only update if the URL hasn't changed during extraction
        if (state.metadata.artworkUrl === url) {
            artworkColor.value = color;
        }
    },
    { immediate: true },
);

// Reset when station changes
watch(
    () => state.station?.id,
    () => {
        artworkColor.value = null;
    },
);

// Priority: album art → brand → system
const accentColor = computed(() => {
    return artworkColor.value
        || brandAccent.value
        || readCssVar('--primary')
        || '#7c3aed';
});

const secondaryColor = computed(() => {
    return artworkColor.value
        || brandSecondary.value
        || readCssVar('--secondary')
        || '#3b82f6';
});

export function usePlayerTheme() {
    return {
        accentColor,
        secondaryColor,
    };
}
