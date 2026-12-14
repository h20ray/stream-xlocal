import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';

const { page } = vi.hoisted(() => ({
    page: {
        url: '/',
        props: {
            auth: {
                user: null as Record<string, unknown> | null,
                can: undefined as Record<string, unknown> | undefined,
            },
            siteSettings: { top_chart_enabled: false } as Record<
                string,
                unknown
            >,
        },
    },
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
}));

vi.mock('@/routes', () => ({
    dashboard: () => '/dashboard',
}));

vi.mock('@/routes/partner', () => ({
    overview: () => '/partner',
}));

vi.mock('@/components/AppLogo.vue', () => ({
    default: {
        name: 'AppLogo',
        props: ['badge'],
        template: '<span data-test="app-logo" :data-badge="badge" />',
    },
}));

vi.mock('@/components/ui/dropdown-menu', () => ({
    DropdownMenu: { name: 'DropdownMenu', template: '<div><slot /></div>' },
    DropdownMenuContent: {
        name: 'DropdownMenuContent',
        template: '<div><slot /></div>',
    },
    DropdownMenuItem: {
        name: 'DropdownMenuItem',
        template: '<div><slot /></div>',
    },
    DropdownMenuSeparator: {
        name: 'DropdownMenuSeparator',
        template: '<div />',
    },
    DropdownMenuTrigger: {
        name: 'DropdownMenuTrigger',
        template: '<div><slot /></div>',
    },
}));

vi.mock('@/components/ui/sidebar', () => ({
    SidebarMenuButton: {
        name: 'SidebarMenuButton',
        template: '<button><slot /></button>',
    },
}));

import { i18n } from '@/lib/i18n';
import NavLogoDropdown from '../NavLogoDropdown.vue';

function loggedInUser(): Record<string, unknown> {
    return { id: 1, name: 'Test User', role: 'admin' };
}

function linkLabels(wrapper: ReturnType<typeof mount>): string[] {
    return wrapper.findAll('a').map((link) => link.text().trim());
}

describe('NavLogoDropdown', () => {
    beforeEach(() => {
        page.url = '/';
        page.props.auth = { user: null, can: undefined };
        page.props.siteSettings = { top_chart_enabled: false };
    });

    it('shows only the Dashboard link for staff roles on a front page', () => {
        for (const role of ['admin', 'super_admin', 'editor']) {
            page.url = '/discover';
            page.props.auth.user = { id: 1, name: 'Test User', role };

            const wrapper = mount(NavLogoDropdown, {
                global: { plugins: [i18n] },
            });

            const links = linkLabels(wrapper);

            expect(links).toEqual(['Dashboard']);
            expect(wrapper.find('a').attributes('href')).toBe('/dashboard');
        }
    });

    it('shows the Partner Dashboard link for radio_manager with an assigned station', () => {
        page.url = '/discover';
        page.props.auth = {
            user: { id: 1, name: 'Partner User', role: 'radio_manager' },
            can: { partner: true },
        };

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).toEqual(['Partner Dashboard']);
        expect(wrapper.find('a').attributes('href')).toBe('/partner');
    });

    it('renders a direct home link without a dropdown menu for standard users on front pages', () => {
        page.url = '/discover';
        page.props.auth.user = { id: 2, name: 'Standard User', role: 'user' };

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        expect(wrapper.findComponent({ name: 'DropdownMenu' }).exists()).toBe(
            false,
        );
        expect(wrapper.find('a').attributes('href')).toBe('/');
    });

    it('shows only the Visit Home link when on the dashboard', () => {
        page.url = '/dashboard';
        page.props.auth.user = loggedInUser();

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).toEqual(['Visit Home']);
        expect(wrapper.find('a').attributes('href')).toBe('/');
    });

    it('renders a direct home link without a dropdown menu for guests on front pages', () => {
        page.url = '/discover';
        page.props.auth.user = null;

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        expect(wrapper.findComponent({ name: 'DropdownMenu' }).exists()).toBe(
            false,
        );
        expect(wrapper.find('a').attributes('href')).toBe('/');
    });

    it('passes "day" badge to AppLogo on frontend and "admin" badge on dashboard', () => {
        page.url = '/';
        page.props.auth.user = null;

        const frontWrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        expect(
            frontWrapper
                .find('[data-test="app-logo"]')
                .attributes('data-badge'),
        ).toBe('day');

        page.url = '/dashboard';
        page.props.auth.user = loggedInUser();

        const dashWrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        expect(
            dashWrapper.find('[data-test="app-logo"]').attributes('data-badge'),
        ).toBe('admin');
    });
});
