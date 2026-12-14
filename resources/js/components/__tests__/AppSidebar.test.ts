import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';

const { page } = vi.hoisted(() => ({
    page: {
        url: '/dashboard',
        props: {
            auth: { user: { role: 'admin' } },
            menu: {
                radio: {
                    label: 'radio.admin.title',
                    icon: 'radio',
                    items: [
                        {
                            title: 'radio.stations.title',
                            url: '/admin/radio/stations',
                        },
                    ],
                },
                banner: {
                    label: 'banner.admin.title',
                    icon: 'image',
                    items: [
                        { title: 'banner.admin.title', url: '/admin/banners' },
                    ],
                },
                settings: {
                    label: 'menu.settings',
                    icon: 'settings',
                    items: [{ title: 'menu.users', url: '/admin/users' }],
                },
            },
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

vi.mock('@/components/NavLogoDropdown.vue', () => ({
    default: { name: 'NavLogoDropdown', template: '<div />' },
}));

vi.mock('@/components/NavMain.vue', () => ({
    default: { name: 'NavMain', template: '<div />' },
}));

vi.mock('@/components/NavUser.vue', () => ({
    default: { name: 'NavUser', template: '<div />' },
}));

vi.mock('@/components/SidebarTools.vue', () => ({
    default: { name: 'SidebarTools', template: '<div />' },
}));

vi.mock('@/components/ui/collapsible', () => ({
    Collapsible: {
        name: 'Collapsible',
        props: ['defaultOpen'],
        template: '<div :data-default-open="defaultOpen"><slot /></div>',
    },
    CollapsibleTrigger: {
        name: 'CollapsibleTrigger',
        template: '<div><slot /></div>',
    },
    CollapsibleContent: {
        name: 'CollapsibleContent',
        template: '<div><slot /></div>',
    },
}));

vi.mock('@/components/ui/sidebar', () => ({
    Sidebar: { name: 'Sidebar', template: '<div><slot /></div>' },
    SidebarContent: { name: 'SidebarContent', template: '<div><slot /></div>' },
    SidebarGroup: { name: 'SidebarGroup', template: '<div><slot /></div>' },
    SidebarGroupLabel: {
        name: 'SidebarGroupLabel',
        template: '<div><slot /></div>',
    },
    SidebarHeader: { name: 'SidebarHeader', template: '<div><slot /></div>' },
    SidebarFooter: { name: 'SidebarFooter', template: '<div><slot /></div>' },
    SidebarMenu: { name: 'SidebarMenu', template: '<ul><slot /></ul>' },
    SidebarMenuItem: { name: 'SidebarMenuItem', template: '<li><slot /></li>' },
    SidebarMenuButton: {
        name: 'SidebarMenuButton',
        template: '<button><slot /></button>',
    },
    SidebarMenuSub: { name: 'SidebarMenuSub', template: '<ul><slot /></ul>' },
    SidebarMenuSubItem: {
        name: 'SidebarMenuSubItem',
        template: '<li><slot /></li>',
    },
    SidebarMenuSubButton: {
        name: 'SidebarMenuSubButton',
        template: '<div><slot /></div>',
    },
}));

import { i18n } from '@/lib/i18n';
import AppSidebar from '../AppSidebar.vue';

describe('AppSidebar', () => {
    beforeEach(() => {
        page.url = '/dashboard';
        page.props.auth.user = { role: 'admin' };
    });

    it('expands the radio streaming menu by default on initial render', () => {
        const wrapper = mount(AppSidebar, {
            global: { plugins: [i18n] },
        });

        const collapsibles = wrapper.findAllComponents({ name: 'Collapsible' });
        const radioCollapsible = collapsibles[0];

        expect(radioCollapsible.props('defaultOpen')).toBe(true);
    });

    it('does not expand non-radio menus by default when not on active child', () => {
        const wrapper = mount(AppSidebar, {
            global: { plugins: [i18n] },
        });

        const collapsibles = wrapper.findAllComponents({ name: 'Collapsible' });
        const bannerCollapsible = collapsibles[1];
        const settingsCollapsible = collapsibles[2];

        expect(bannerCollapsible.props('defaultOpen')).toBe(false);
        expect(settingsCollapsible.props('defaultOpen')).toBe(false);
    });

    it('renders all server-driven groups for an admin, including settings', () => {
        const wrapper = mount(AppSidebar, {
            global: { plugins: [i18n] },
        });

        const collapsibles = wrapper.findAllComponents({ name: 'Collapsible' });

        expect(collapsibles).toHaveLength(3);
    });

    it('hides the admin-only settings group from non-admin staff roles', () => {
        page.props.auth.user = { role: 'editor' };

        const wrapper = mount(AppSidebar, {
            global: { plugins: [i18n] },
        });

        const collapsibles = wrapper.findAllComponents({ name: 'Collapsible' });

        // radio + banner render for editors; settings does not.
        expect(collapsibles).toHaveLength(2);
    });

    it('hides admin groups from radio_manager accounts', () => {
        page.props.auth.user = { role: 'radio_manager' };

        const wrapper = mount(AppSidebar, {
            global: { plugins: [i18n] },
        });

        const collapsibles = wrapper.findAllComponents({ name: 'Collapsible' });

        expect(collapsibles).toHaveLength(0);
    });
});
