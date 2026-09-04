import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import FrontLayout from '@/layouts/FrontLayout.vue';
import PartnerLayout from '@/layouts/PartnerLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { i18n } from '@/lib/i18n';

const appName = import.meta.env.VITE_APP_NAME || 'xLocal';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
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
        setup({ App, props, plugin }) {
            const app = createSSRApp({
                render: () => h(App, props),
            });

            app.use(plugin);
            app.use(i18n);

            // Synchronize site locale from initial page props on SSR
            const siteLocale = (
                (props.initialPage.props as Record<string, unknown>)
                    .siteSettings as {
                    locale?: string;
                }
            )?.locale;

            if (siteLocale && (siteLocale === 'en' || siteLocale === 'id')) {
                i18n.global.locale.value = siteLocale;
            }

            // Suppress non-critical SSR warnings (shadcn-vue hydration differences between Node and Browser)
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

            return app;
        },
    }),
);
