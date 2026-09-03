import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';

const { page } = vi.hoisted(() => ({
    page: {
        props: {
            siteSettings: { site_title: 'xLocal', site_icon: null },
        },
    },
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
}));

vi.mock('@/components/AppLogoIcon.vue', () => ({
    default: {
        name: 'AppLogoIcon',
        template: '<svg data-test="app-logo-icon" />',
    },
}));

import { i18n } from '@/lib/i18n';
import AppLogo from '../AppLogo.vue';

describe('AppLogo', () => {
    beforeEach(() => {
        page.props.siteSettings = { site_title: 'xLocal', site_icon: null };
    });

    it('renders site title with no badge by default', () => {
        const wrapper = mount(AppLogo, {
            global: { plugins: [i18n] },
        });

        expect(wrapper.text()).toContain('xLocal');
        expect(wrapper.text()).not.toContain('Admin Area');
    });

    it('renders localized day pill when badge is "day"', () => {
        const wrapper = mount(AppLogo, {
            props: { badge: 'day' },
            global: { plugins: [i18n] },
        });

        const expectedDay = new Intl.DateTimeFormat('en-US', {
            weekday: 'long',
        }).format(new Date());
        expect(wrapper.text()).toContain(expectedDay);
    });

    it('renders admin area pill when badge is "admin"', () => {
        const wrapper = mount(AppLogo, {
            props: { badge: 'admin' },
            global: { plugins: [i18n] },
        });

        expect(wrapper.text()).toContain('Admin Area');
    });
});
