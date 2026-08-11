import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import FrontLayout from '@/layouts/FrontLayout.vue';
import PartnerLayout from '@/layouts/PartnerLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { i18n, restoreSavedLocale } from '@/lib/i18n';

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
                return [AppLayout, SettingsLayout];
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
