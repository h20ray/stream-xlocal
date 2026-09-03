import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';

const { page } = vi.hoisted(() => ({
    page: {
        url: '/',
        props: {
            auth: { user: null },
            siteSettings: { top_chart_enabled: true },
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

vi.mock('@/composables/usePwaInstall', () => ({
    usePwaInstall: () => ({
        showIosPrompt: { value: false },
        closeIosPrompt: vi.fn(),
    }),
    syncPwaHead: vi.fn(),
}));

vi.mock('@/components/NavLogoDropdown.vue', () => ({
    default: { name: 'NavLogoDropdown', template: '<div />' },
}));

vi.mock('@/components/NavUser.vue', () => ({
    default: { name: 'NavUser', template: '<div />' },
}));

vi.mock('@/components/SidebarTools.vue', () => ({
    default: { name: 'SidebarTools', template: '<div />' },
}));

vi.mock('@/components/ui/sidebar', () => ({
    Sidebar: { name: 'Sidebar', template: '<div><slot /></div>' },
    SidebarContent: {
        name: 'SidebarContent',
        template: '<div><slot /></div>',
    },
    SidebarGroup: { name: 'SidebarGroup', template: '<div><slot /></div>' },
    SidebarGroupLabel: {
        name: 'SidebarGroupLabel',
        template: '<div><slot /></div>',
    },
    SidebarHeader: {
        name: 'SidebarHeader',
        template: '<div><slot /></div>',
    },
    SidebarFooter: {
        name: 'SidebarFooter',
        template: '<div><slot /></div>',
    },
    SidebarMenu: { name: 'SidebarMenu', template: '<ul><slot /></ul>' },
    SidebarMenuItem: {
        name: 'SidebarMenuItem',
        template: '<li><slot /></li>',
    },
    SidebarMenuButton: {
        name: 'SidebarMenuButton',
        props: { tooltip: { type: [String, Object], default: null } },
        template:
            '<button data-test="menu-button" :data-tooltip="typeof tooltip === \'string\' ? tooltip : \'\'"><slot /></button>',
    },
}));

import { i18n } from '@/lib/i18n';
import FrontSidebar from '../FrontSidebar.vue';

describe('FrontSidebar navigation tooltips', () => {
    // The page object is module-level shared state; reset it so future tests
    // added to this file cannot observe mutations from a prior test.
    beforeEach(() => {
        page.url = '/';
        page.props.auth.user = null;
        page.props.siteSettings = { top_chart_enabled: true };
    });

    it('shows a tooltip on every navigation item', () => {
        const wrapper = mount(FrontSidebar, {
            global: { plugins: [i18n] },
        });

        const tooltips = wrapper
            .findAll('[data-test="menu-button"]')
            .map((button) => button.attributes('data-tooltip'));

        expect(tooltips).toEqual(
            expect.arrayContaining([
                'Home',
                'Discover',
                'Top Chart',
                'Log In',
                'Sign Up',
            ]),
        );
        expect(tooltips).not.toContain('Stations');
        expect(tooltips).not.toContain('Points & Quests');
        expect(tooltips).not.toContain('My Profile');
    });
});
