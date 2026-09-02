import type { ComputedRef, Ref } from 'vue';
import { computed, onMounted, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    resolvedAppearance: ComputedRef<ResolvedAppearance>;
    updateAppearance: (value: Appearance, event?: MouseEvent) => void;
};

export function updateTheme(
    value: Appearance,
    event?: MouseEvent,
    withTransition = true,
): void {
    if (typeof window === 'undefined') {
        return;
    }

    const applyTheme = () => {
        if (value === 'system') {
            const mediaQueryList = window.matchMedia(
                '(prefers-color-scheme: dark)',
            );
            const systemTheme = mediaQueryList.matches ? 'dark' : 'light';

            document.documentElement.classList.toggle(
                'dark',
                systemTheme === 'dark',
            );
        } else {
            document.documentElement.classList.toggle('dark', value === 'dark');
        }
    };

    const isAppearanceTransition =
        withTransition &&
        typeof document !== 'undefined' &&
        'startViewTransition' in document &&
        !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!isAppearanceTransition) {
        applyTheme();

        return;
    }

    const x =
        event?.clientX && event.clientX > 0
            ? event.clientX
            : window.innerWidth - 32;
    const y = event?.clientY && event.clientY > 0 ? event.clientY : 32;
    const endRadius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y),
    );

    try {
        const transition = (document as any).startViewTransition(() => {
            applyTheme();
        });

        if (
            transition &&
            typeof transition.ready === 'object' &&
            typeof transition.ready.then === 'function'
        ) {
            transition.ready
                .then(() => {
                    const clipPath = [
                        `circle(0px at ${x}px ${y}px)`,
                        `circle(${endRadius}px at ${x}px ${y}px)`,
                    ];

                    document.documentElement.animate(
                        {
                            clipPath,
                        },
                        {
                            duration: 400,
                            easing: 'cubic-bezier(0.4, 0, 0.2, 1)',
                            pseudoElement: '::view-transition-new(root)',
                        },
                    );
                })
                .catch(() => {
                    // Silently ignore aborted view transitions in Chrome
                });
        }
    } catch {
        applyTheme();
    }
}

const setCookie = (name: string, value: string, days = 365) => {
    if (typeof document === 'undefined') {
        return;
    }

    const maxAge = days * 24 * 60 * 60;

    document.cookie = `${name}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

const mediaQuery = () => {
    if (typeof window === 'undefined') {
        return null;
    }

    return window.matchMedia('(prefers-color-scheme: dark)');
};

const getStoredAppearance = () => {
    if (typeof window === 'undefined') {
        return null;
    }

    return localStorage.getItem('appearance') as Appearance | null;
};

const prefersDark = (): boolean => {
    if (typeof window === 'undefined') {
        return false;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
};

const handleSystemThemeChange = () => {
    const currentAppearance = getStoredAppearance();

    updateTheme(currentAppearance || 'system', undefined, false);
};

export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    // Initialize theme from saved preference or default to system without transition...
    const savedAppearance = getStoredAppearance();
    updateTheme(savedAppearance || 'system', undefined, false);

    // Set up system theme change listener...
    mediaQuery()?.addEventListener('change', handleSystemThemeChange);
}

const appearance = ref<Appearance>('system');

export function useAppearance(): UseAppearanceReturn {
    onMounted(() => {
        const savedAppearance = localStorage.getItem(
            'appearance',
        ) as Appearance | null;

        if (savedAppearance) {
            appearance.value = savedAppearance;
        }
    });

    const resolvedAppearance = computed<ResolvedAppearance>(() => {
        if (appearance.value === 'system') {
            return prefersDark() ? 'dark' : 'light';
        }

        return appearance.value;
    });

    function updateAppearance(value: Appearance, event?: MouseEvent) {
        appearance.value = value;

        // Store in localStorage for client-side persistence...
        localStorage.setItem('appearance', value);

        // Store in cookie for SSR...
        setCookie('appearance', value);

        updateTheme(value, event);
    }

    return {
        appearance,
        resolvedAppearance,
        updateAppearance,
    };
}
