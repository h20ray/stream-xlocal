import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { createI18n } from 'vue-i18n';
import { resolveLayout } from '@/layouts/resolver';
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
        layout: resolveLayout,
        setup({ App, props, plugin }) {
            const app = createSSRApp({
                render: () => h(App, props),
            });

            app.use(plugin);

            // Instantiate a per-request i18n instance so concurrent SSR
            // renders never mutate a shared singleton locale.
            const siteLocale = (
                (props.initialPage.props as Record<string, unknown>)
                    .siteSettings as {
                    locale?: string;
                }
            )?.locale;
            const requestLocale =
                siteLocale === 'en' || siteLocale === 'id' ? siteLocale : 'en';
            const requestI18n = createI18n({
                legacy: false,
                locale: requestLocale,
                fallbackLocale: 'en',
                messages: i18n.global.messages.value as never,
            });

            app.use(requestI18n);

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
