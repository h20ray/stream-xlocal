import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { defineAsyncComponent, defineComponent, h } from 'vue';
import type { DefineComponent } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import { initializeFlashToast } from '@/lib/flashToast';
import { i18n, restoreSavedLocale } from '@/lib/i18n';

// Layouts are loaded as async components to code-split the app shell per route
// group. Each gets a lightweight inline fallback so first paint never flashes a
// fully blank page while a layout chunk resolves (Inertia renders the layout
// before the page component inside it).
// Minimal, dependency-free fallback shown while an async layout chunk is being
// fetched so the shell is never an empty viewport during first paint. It is
// styled inline (no Tailwind dependency) and renders nothing visual after the
// layout resolves.
const LayoutFallback = defineComponent({
    name: 'LayoutFallback',
    setup() {
        return () =>
            h('div', {
                style: {
                    minHeight: '100vh',
                    width: '100%',
                    background: 'var(--color-background, #fff)',
                },
            });
    },
});

const AppLayout = defineAsyncComponent({
    loader: () => import('@/layouts/AppLayout.vue'),
    loadingComponent: LayoutFallback,
});
const AuthLayout = defineAsyncComponent({
    loader: () => import('@/layouts/AuthLayout.vue'),
    loadingComponent: LayoutFallback,
});
const FrontLayout = defineAsyncComponent({
    loader: () => import('@/layouts/FrontLayout.vue'),
    loadingComponent: LayoutFallback,
});
const PartnerLayout = defineAsyncComponent({
    loader: () => import('@/layouts/PartnerLayout.vue'),
    loadingComponent: LayoutFallback,
});
const SettingsLayout = defineAsyncComponent({
    loader: () => import('@/layouts/settings/Layout.vue'),
    loadingComponent: LayoutFallback,
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [FrontLayout, SettingsLayout];
            case name.startsWith('admin/') || name.includes('/admin/'):
                return AppLayout;
            case name.startsWith('front/'):
                return FrontLayout;
            case name.startsWith('partner/'):
                return PartnerLayout;
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
    withApp: (app, { page }) => {
        app.use(i18n);

        // Suppress known shadcn-vue SSR hydration warnings from
        // useMediaQuery (isMobile differs server vs client) and lucide
        // icon SVG rendering between Node.js vs browser.
        app.config.warnHandler = (msg) => {
            const text = typeof msg === 'string' ? msg : String(msg);

            if (
                text.includes('Hydration') &&
                (text.includes('lucide') ||
                    text.includes('sidebar') ||
                    text.includes('Sheet') ||
                    text.includes('panel-left'))
            ) {
                return;
            }

            console.warn(msg);
        };

        // Set the initial locale to the site's configured default.
        // Both SSR and client receive the same page props, so there's
        // no hydration mismatch.
        const siteLocale = (
            (page.props as Record<string, unknown>).siteSettings as {
                locale?: string;
            }
        )?.locale;

        if (siteLocale) {
            i18n.global.locale.value = siteLocale;
        }

        // Then check localStorage for a user-saved personal preference;
        // if one exists, it overrides the site default.
        restoreSavedLocale(siteLocale);

        // Remove PWA splash screen after mounting
        if (typeof document !== 'undefined') {
            const splash = document.getElementById('pwa-splash');

            if (splash) {
                setTimeout(() => {
                    splash.style.opacity = '0';
                    setTimeout(() => splash.remove(), 300);
                }, 100);
            }
        }
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();

// Register Service Worker for PWA support
if (typeof window !== 'undefined' && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((err) => {
            console.error('Service Worker registration failed:', err);
        });
    });
}
