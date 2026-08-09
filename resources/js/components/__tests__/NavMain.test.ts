import type { LucideIcon } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ url: '/dashboard', props: {} }),
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
}));

vi.mock('@/components/ui/sidebar', () => ({
    SidebarGroup: { name: 'SidebarGroup', template: '<div><slot /></div>' },
    SidebarGroupLabel: {
        name: 'SidebarGroupLabel',
        template: '<div class="group-label"><slot /></div>',
    },
    SidebarMenu: { name: 'SidebarMenu', template: '<ul><slot /></ul>' },
    SidebarMenuButton: {
        name: 'SidebarMenuButton',
        template: '<button type="button"><slot /></button>',
    },
    SidebarMenuItem: { name: 'SidebarMenuItem', template: '<li><slot /></li>' },
}));

import { i18n } from '@/lib/i18n';
import NavMain from '../NavMain.vue';

const iconStub = {
    name: 'IconStub',
    template: '<span />',
} as unknown as LucideIcon;

describe('NavMain', () => {
    it('renders the navigation items without a group label', () => {
        const wrapper = mount(NavMain, {
            props: {
                items: [
                    {
                        title: 'Dashboard',
                        href: '/dashboard',
                        icon: iconStub,
                    },
                ],
            },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('.group-label').exists()).toBe(false);

        const link = wrapper.find('a');

        expect(link.attributes('href')).toBe('/dashboard');
        expect(link.text()).toContain('Dashboard');
    });
});
