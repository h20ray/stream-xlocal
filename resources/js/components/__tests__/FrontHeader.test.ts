import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

vi.mock('@inertiajs/vue3', () => ({
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    usePage: () => ({
        url: '/',
        props: {
            siteSettings: { reward_plugin_enabled: false },
        },
    }),
}));

vi.mock('@/components/ui/button', () => ({
    Button: { name: 'Button', template: '<button><slot /></button>' },
}));

vi.mock('@/components/ui/sidebar', () => ({
    SidebarTrigger: {
        name: 'SidebarTrigger',
        template: '<button data-test="sidebar-trigger" />',
    },
}));

vi.mock('@/composables/useAppearance', () => ({
    useAppearance: () => ({
        appearance: { value: 'light' },
        updateAppearance: vi.fn(),
    }),
}));

vi.mock('@/components/NavLogoDropdown.vue', () => ({
    default: { name: 'NavLogoDropdown', template: '<div />' },
}));

import { i18n } from '@/lib/i18n';
import FrontHeader from '../FrontHeader.vue';

describe('FrontHeader', () => {
    it('renders the sidebar toggle by default', () => {
        const wrapper = mount(FrontHeader, {
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('[data-test="sidebar-trigger"]').exists()).toBe(
            true,
        );
    });

    it('hides the sidebar toggle when requested', () => {
        const wrapper = mount(FrontHeader, {
            props: { hideSidebarToggle: true },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('[data-test="sidebar-trigger"]').exists()).toBe(
            false,
        );
    });
});
