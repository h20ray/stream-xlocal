import { defineAsyncComponent, defineComponent, h } from 'vue';
import type { Component } from 'vue';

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

export const AppLayout = defineAsyncComponent({
    loader: () => import('@/layouts/AppLayout.vue'),
    loadingComponent: LayoutFallback,
});
export const AuthLayout = defineAsyncComponent({
    loader: () => import('@/layouts/AuthLayout.vue'),
    loadingComponent: LayoutFallback,
});
export const FrontLayout = defineAsyncComponent({
    loader: () => import('@/layouts/FrontLayout.vue'),
    loadingComponent: LayoutFallback,
});
export const PartnerLayout = defineAsyncComponent({
    loader: () => import('@/layouts/PartnerLayout.vue'),
    loadingComponent: LayoutFallback,
});
export const SettingsLayout = defineAsyncComponent({
    loader: () => import('@/layouts/settings/Layout.vue'),
    loadingComponent: LayoutFallback,
});

/**
 * Module control panels live under `radio/` and `banner/` page names even
 * though every route they serve is an `/admin/*` URL, so the admin shell must
 * be bound by page name, not by URL prefix. This list is the single source of
 * truth for which page names are admin pages and MUST stay in sync with
 * `isAdminPage()` in `resources/js/build/audit-admin-layouts.js`.
 */
export function isAdminPageName(name: string): boolean {
    return (
        name.startsWith('admin/') ||
        name.includes('/admin/') ||
        name.startsWith('radio/') ||
        name.startsWith('banner/') ||
        name.startsWith('reward/admin/') ||
        name.startsWith('xpet/admin/')
    );
}

/**
 * Resolve the persistent layout(s) for an Inertia page name. Shared by the
 * client entry (app.ts) and the SSR entry (ssr.ts) so the two can never
 * diverge. `Dashboard.vue` and any unknown page fall through to AppLayout.
 */
export function resolveLayout(name: string): Component | Component[] | null {
    switch (true) {
        case name === 'Welcome':
        case name === 'ErrorPage':
            return null;
        case name.startsWith('auth/'):
            return AuthLayout;
        case name.startsWith('settings/'):
            return [FrontLayout, SettingsLayout];
        case isAdminPageName(name):
            return AppLayout;
        case name.startsWith('front/'):
            return FrontLayout;
        case name.startsWith('partner/'):
            return PartnerLayout;
        default:
            return AppLayout;
    }
}
